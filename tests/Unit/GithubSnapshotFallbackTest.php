<?php
declare(strict_types=1);

namespace App\Test\Unit;

use App\Model\Table\GithubActivityTable;
use App\Model\Table\GithubPublicReposTable;
use App\Model\Table\SyncRunsTable;
use App\Service\ContentRepository;
use App\Service\OperationsService;
use Cake\Database\Connection;
use Cake\Database\SchemaCache;
use Cake\Datasource\ConnectionManager;
use Cake\ORM\TableRegistry;
use Cake\TestSuite\TestCase;
use RuntimeException;

/**
 * Real MySQL regression: a successful empty import must not resurrect the
 * historical public snapshot. Changes are transactionally rolled back.
 */
final class GithubSnapshotFallbackTest extends TestCase
{
    private static function clearGithubTableMetadata(Connection $connection): void
    {
        $tables = [
            GithubActivityTable::class => 'github_activity',
            GithubPublicReposTable::class => 'github_public_repos',
            SyncRunsTable::class => 'sync_runs',
        ];
        $locator = TableRegistry::getTableLocator();
        $schemaCache = new SchemaCache($connection);
        foreach ($tables as $alias => $table) {
            $locator->remove($alias);
            $schemaCache->clear($table);
        }
    }

    public function testFailedGithubCacheReadsNeverResurrectHistoricActivity(): void
    {
        $connection = ConnectionManager::get('default');
        if (!$connection instanceof Connection) {
            throw new RuntimeException('Test requires the disposable MySQL database');
        }
        self::clearGithubTableMetadata($connection);
        // Temporary tables shadow the real cache without modifying production
        // data or relying on an actual database outage during CI.
        $connection->execute('CREATE TEMPORARY TABLE github_activity (id BIGINT NOT NULL)');
        $connection->execute('CREATE TEMPORARY TABLE github_public_repos (id BIGINT NOT NULL)');
        $connection->execute('CREATE TEMPORARY TABLE sync_runs (
            id INT AUTO_INCREMENT PRIMARY KEY, source VARCHAR(40),
            item_count INT UNSIGNED, completed_at DATETIME
        )');
        $connection->execute("INSERT INTO sync_runs (source,item_count,completed_at)
            VALUES ('github',0,UTC_TIMESTAMP())");
        try {
            $content = new ContentRepository();
            self::assertSame([], $content->activity());
            self::assertSame([], $content->publicRepoUpdates());
        } finally {
            $connection->execute('DROP TEMPORARY TABLE IF EXISTS sync_runs');
            $connection->execute('DROP TEMPORARY TABLE IF EXISTS github_activity');
            $connection->execute('DROP TEMPORARY TABLE IF EXISTS github_public_repos');
            self::clearGithubTableMetadata($connection);
        }
    }

    public function testUnreadableSyncReceiptNeverResurrectsStaticSelection(): void
    {
        $connection = ConnectionManager::get('default');
        if (!$connection instanceof Connection) {
            throw new RuntimeException('Test requires the disposable MySQL database');
        }
        self::clearGithubTableMetadata($connection);
        // Both cache tables are readable but empty; the receipt is corrupted.
        // An unknown import state must not be mistaken for "not yet imported".
        $connection->execute('CREATE TEMPORARY TABLE github_activity (
            source_url VARCHAR(255), title VARCHAR(250), repository VARCHAR(180),
            kind VARCHAR(10), state VARCHAR(10), published_at DATETIME
        )');
        $connection->execute('CREATE TEMPORARY TABLE github_public_repos (
            repository VARCHAR(180), description VARCHAR(350),
            repo_url VARCHAR(255), pushed_at DATETIME
        )');
        $connection->execute('CREATE TEMPORARY TABLE sync_runs (id BIGINT NOT NULL)');
        try {
            $content = new ContentRepository();
            self::assertSame('unavailable', $content->githubProvenance()['source']);
            self::assertSame([], $content->activity());
            self::assertSame([], $content->publicRepoUpdates());
        } finally {
            $connection->execute('DROP TEMPORARY TABLE IF EXISTS sync_runs');
            $connection->execute('DROP TEMPORARY TABLE IF EXISTS github_activity');
            $connection->execute('DROP TEMPORARY TABLE IF EXISTS github_public_repos');
            self::clearGithubTableMetadata($connection);
        }
    }

    public function testUncommittedGithubCacheRowsAreNotPublished(): void
    {
        $connection = ConnectionManager::get('default');
        if (!$connection instanceof Connection) {
            throw new RuntimeException('Test requires the disposable MySQL database');
        }
        $connection->begin();
        try {
            $connection->execute('DELETE FROM github_activity');
            $connection->execute('DELETE FROM github_public_repos');
            $connection->execute('DELETE FROM sync_runs WHERE source = :source', ['source' => 'github']);
            $connection->execute("INSERT INTO github_activity
                (source_url,title,repository,kind,state,published_at)
                VALUES ('https://github.com/cakephp/cakephp/pull/111',
                    'Not an approved import', 'cakephp/cakephp', 'pr', 'merged', UTC_TIMESTAMP())");
            $connection->execute("INSERT INTO github_public_repos
                (repository,description,repo_url,pushed_at)
                VALUES ('Harfusha/test-unapproved', 'Unapproved repository cache',
                    'https://github.com/Harfusha/test-unapproved', UTC_TIMESTAMP())");

            $unverified = new ContentRepository();
            self::assertSame('reviewed-snapshot', $unverified->githubProvenance()['source']);
            self::assertNotContains('Not an approved import', array_column($unverified->activity(), 'title'));
            self::assertNotContains(
                'Harfusha/test-unapproved',
                array_column($unverified->publicRepoUpdates(), 'repository'),
            );

            // A completed import receipt makes these very same rows eligible
            // for display. No receipt means a failed or unaudited partial write.
            $connection->execute(
                'INSERT INTO sync_runs (source,item_count,completed_at)
                    VALUES (:source,:count,UTC_TIMESTAMP())',
                ['source' => 'github', 'count' => 1],
            );
            $verified = new ContentRepository();
            self::assertSame('github-public-api', $verified->githubProvenance()['source']);
            self::assertSame(['Not an approved import'], array_column($verified->activity(), 'title'));
            self::assertSame(
                ['Harfusha/test-unapproved'],
                array_column($verified->publicRepoUpdates(), 'repository'),
            );
        } finally {
            $connection->rollback();
        }
    }

    public function testCompletedEmptyGithubSyncOverridesStaticFallback(): void
    {
        $connection = ConnectionManager::get('default');
        if (!$connection instanceof Connection) {
            throw new RuntimeException('Test requires the disposable MySQL database');
        }
        $connection->begin();
        try {
            $connection->execute('DELETE FROM github_activity');
            $connection->execute('DELETE FROM github_public_repos');
            $connection->execute('DELETE FROM sync_runs WHERE source = :source', ['source' => 'github']);

            $uninitialized = new ContentRepository();
            self::assertNotEmpty($uninitialized->activity());
            self::assertNotEmpty($uninitialized->publicRepoUpdates());
            self::assertSame('reviewed-snapshot', $uninitialized->githubProvenance()['source']);

            $connection->execute(
                'INSERT INTO sync_runs (source, item_count, completed_at)
                    VALUES (:source, :count, UTC_TIMESTAMP())',
                ['source' => 'github', 'count' => 0],
            );

            $synchronized = new ContentRepository();
            self::assertSame('github-public-api', $synchronized->githubProvenance()['source']);
            self::assertSame([], $synchronized->activity());
            self::assertSame([], $synchronized->publicRepoUpdates());
        } finally {
            $connection->rollback();
        }
    }

    public function testFutureImportReceiptNeverPublishesCachedData(): void
    {
        $connection = ConnectionManager::get('default');
        if (!$connection instanceof Connection) {
            throw new RuntimeException('Expected disposable database');
        }
        $connection->begin();
        try {
            $connection->execute("DELETE FROM sync_runs WHERE source = 'github'");
            $connection->execute("INSERT INTO sync_runs (source,item_count,completed_at) VALUES ('github',1,UTC_TIMESTAMP() + INTERVAL 1 DAY)");
            $content = new ContentRepository();
            self::assertSame('unavailable', $content->githubProvenance()['source']);
            self::assertSame([], $content->activity());
            self::assertSame([], $content->publicRepoUpdates());
        } finally {
            $connection->rollback();
        }
    }

    public function testLatestReceiptIdentityOwnsCacheEvenAfterClockCorrection(): void
    {
        $connection = ConnectionManager::get('default');
        if (!$connection instanceof Connection) {
            throw new RuntimeException('Expected disposable database');
        }
        $connection->begin();
        try {
            $connection->execute('DELETE FROM github_activity');
            $connection->execute('DELETE FROM github_public_repos');
            $connection->execute("DELETE FROM sync_runs WHERE source = 'github'");
            $projects = (new ContentRepository())->projects(false);
            $publicProjects = array_values(array_filter(
                $projects,
                static fn($project): bool => !$project->private && str_starts_with($project->repo, 'https://github.com/'),
            ));
            self::assertNotEmpty($publicProjects);
            $project = $publicProjects[0];
            $repoPath = parse_url($project->repo, PHP_URL_PATH);
            self::assertIsString($repoPath);
            $connection->execute("INSERT INTO github_public_repos
                (repository,description,repo_url,pushed_at,release_checked_at)
                VALUES (:repository,'Synthetic current cache',:url,UTC_TIMESTAMP(),
                    UTC_TIMESTAMP() - INTERVAL 2 HOUR)", [
                'repository' => ltrim($repoPath, '/'),
                'url' => $project->repo,
            ]);
            $connection->execute("INSERT INTO sync_runs (source,item_count,completed_at) VALUES
                ('github',0,UTC_TIMESTAMP() - INTERVAL 1 HOUR),
                ('github',0,UTC_TIMESTAMP() - INTERVAL 10 DAY),
                ('fixture-other-source',0,UTC_TIMESTAMP() + INTERVAL 1 DAY)");
            $latestId = static function () use ($connection): int {
                $row = $connection->execute("SELECT id FROM sync_runs WHERE source = 'github'
                    ORDER BY id DESC LIMIT 1")->fetch('assoc');
                self::assertIsArray($row);

                return (int)$row['id'];
            };
            $releaseChecked = static function (ContentRepository $content) use ($project): ?string {
                foreach ($content->projects() as $candidate) {
                    if ($candidate->slug === $project->slug) {
                        return $candidate->releaseCheckedAt;
                    }
                }
                self::fail('Synthetic public project missing');
            };

            // A historical fresher clock must not authorize the newly stored cache.
            $stale = new ContentRepository();
            self::assertSame($latestId(), $stale->githubProvenance()['sync_run_id']);
            self::assertTrue($stale->githubProvenance()['is_expired']);
            self::assertSame([], $stale->publicRepoUpdates());
            self::assertSame($project->releaseCheckedAt, $releaseChecked($stale));
            self::assertSame('stale', (new OperationsService())->report()['github']);

            // An older future clock cannot mask a later successfully corrected receipt.
            $connection->execute("INSERT INTO sync_runs (source,item_count,completed_at) VALUES
                ('github',0,UTC_TIMESTAMP() + INTERVAL 1 DAY),
                ('github',0,UTC_TIMESTAMP() - INTERVAL 1 HOUR),
                ('github',0,UTC_TIMESTAMP() - INTERVAL 1 HOUR)");
            $fresh = new ContentRepository();
            self::assertSame($latestId(), $fresh->githubProvenance()['sync_run_id']);
            self::assertSame('github-public-api', $fresh->githubProvenance()['source']);
            self::assertFalse($fresh->githubProvenance()['is_stale']);
            self::assertNotSame([], $fresh->publicRepoUpdates());
            self::assertNotNull($releaseChecked($fresh));
            self::assertSame('ok', (new OperationsService())->report()['github']);

            // The actually current future receipt still fails closed.
            $connection->execute("INSERT INTO sync_runs (source,item_count,completed_at)
                VALUES ('github',0,UTC_TIMESTAMP() + INTERVAL 1 DAY)");
            $future = new ContentRepository();
            self::assertSame('unavailable', $future->githubProvenance()['source']);
            self::assertSame([], $future->publicRepoUpdates());
            self::assertSame($project->releaseCheckedAt, $releaseChecked($future));
            self::assertSame('invalid-timestamp', (new OperationsService())->report()['github']);
        } finally {
            $connection->rollback();
        }
    }
}
