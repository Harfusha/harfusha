<?php
declare(strict_types=1);

namespace App\Test\Unit;

use App\Service\ContentRepository;
use App\Service\GithubSyncService;
use Cake\Database\Connection;
use Cake\Datasource\ConnectionManager;
use Cake\Http\TestSuite\HttpClientTrait;
use Cake\TestSuite\TestCase;
use InvalidArgumentException;
use ReflectionMethod;
use ReflectionProperty;
use RuntimeException;

/**
 * The actual importer, HTTP client mocks and disposable MySQL transaction.
 * No real GitHub requests or permanent changes to the test database.
 */
final class GithubSyncIntegrationTest extends TestCase
{
    use HttpClientTrait;

    private static function db(): Connection
    {
        $db = ConnectionManager::get('default');
        if (!$db instanceof Connection) {
            throw new RuntimeException('Requires disposable migrated MySQL');
        }

        return $db;
    }

    /** @return array<string,mixed> */
    private static function event(string $url): array
    {
        $event = [
            'html_url' => $url,
            'title' => 'Reviewed remote contribution',
            'state' => 'closed',
            'created_at' => '2026-11-12T12:00:00Z',
            'closed_at' => '2026-11-12T13:00:00Z',
            'user' => ['login' => 'Harfusha'],
        ];
        if (str_contains($url, '/pull/')) {
            $event['pull_request'] = ['merged_at' => '2026-11-12T12:30:00Z'];
        }

        return $event;
    }

    /** @return array<string,mixed> */
    private static function repo(): array
    {
        return [
            'full_name' => 'Harfusha/local-ai-hub',
            'html_url' => 'https://github.com/Harfusha/local-ai-hub',
            'private' => false,
            'fork' => false,
            'pushed_at' => '2026-11-12T12:00:00Z',
            'description' => 'Public project',
        ];
    }

    /**
     * @param list<array<string,mixed>> $items
     */
    private function mockSearch(string $query, array $items): void
    {
        $url = 'https://api.github.com/search/issues?q=' . rawurlencode($query)
            . '&per_page=100&page=1&sort=created&order=desc';
        $payload = ['total_count' => count($items), 'incomplete_results' => false, 'items' => $items];
        $this->mockClientGet(
            $url,
            $this->newClientResponse(200, ['Content-Type: application/json'], json_encode($payload, JSON_THROW_ON_ERROR)),
        );
    }

    /** @param list<array<string,mixed>> $repos */
    private function mockRepositories(array $repos, ?string $body = null): void
    {
        $this->mockClientGet(
            'https://api.github.com/users/Harfusha/repos?type=owner&per_page=100&sort=pushed&page=1',
            $this->newClientResponse(
                200,
                ['Content-Type: application/json'],
                $body ?? json_encode($repos, JSON_THROW_ON_ERROR),
            ),
        );
    }

    /** @param list<array<string,mixed>> $repos */
    private function mockValidSearches(array $repos, ?string $repositoryBody = null): void
    {
        $external = self::event('https://github.com/cakephp/cakephp/pull/99');
        $owned = self::event('https://github.com/Harfusha/local-ai-hub/pull/1');
        $issue = self::event('https://github.com/phpstan/phpstan/issues/42');
        $this->mockSearch('is:pr author:Harfusha', [$external, $owned]);
        $this->mockSearch('is:pr is:merged author:Harfusha', [$external, $owned]);
        $this->mockSearch('is:issue author:Harfusha', [$issue]);
        $this->mockRepositories($repos, $repositoryBody);
    }

    public function testCompleteMockedPublicImportAtomicallyReplacesBothCaches(): void
    {
        $db = self::db();
        $db->begin();
        try {
            // Both timestamps must use the SQL clock, even when it trails PHP.
            $db->execute('SET SESSION timestamp = UNIX_TIMESTAMP() - 10');

            $db->execute('DELETE FROM github_activity');
            $db->execute('DELETE FROM github_public_repos');
            $db->execute('DELETE FROM sync_runs WHERE source = :source', ['source' => 'github']);
            $db->execute("INSERT INTO github_activity
                (source_url,title,repository,kind,state,published_at)
                VALUES ('https://github.com/cakephp/cakephp/pull/1',
                    'Stale activity', 'cakephp/cakephp', 'pr', 'closed', UTC_TIMESTAMP())");
            $db->execute("INSERT INTO github_public_repos
                (repository,description,repo_url,pushed_at)
                VALUES ('Harfusha/stale', 'Stale repo',
                    'https://github.com/Harfusha/stale', UTC_TIMESTAMP())");

            $this->mockValidSearches([self::repo()]);
            $this->mockRelease(200, [
                'tag_name' => 'v10.0.0', 'published_at' => '2026-11-12T12:00:00Z',
                'html_url' => 'https://github.com/Harfusha/local-ai-hub/releases/tag/v10.0.0',
                'draft' => false, 'prerelease' => false,
                'body' => 'Unreviewed release description must not be stored',
            ]);
            self::assertSame(
                ['imported' => 2, 'merged' => 1, 'issues' => 1, 'repositories' => 1],
                (new GithubSyncService())->synchronize(),
            );

            $activity = $db->execute(
                'SELECT source_url, merged_at, closed_at FROM github_activity ORDER BY source_url',
            )->fetchAll('assoc');
            self::assertSame([
                [
                    'source_url' => 'https://github.com/cakephp/cakephp/pull/99',
                    'merged_at' => '2026-11-12 12:30:00', 'closed_at' => '2026-11-12 13:00:00',
                ],
                [
                    'source_url' => 'https://github.com/phpstan/phpstan/issues/42',
                    'merged_at' => null, 'closed_at' => '2026-11-12 13:00:00',
                ],
            ], $activity);
            $repos = $db->execute('SELECT repository FROM github_public_repos')->fetchAll('assoc');
            self::assertSame([['repository' => 'Harfusha/local-ai-hub']], $repos);
            $project = (new ContentRepository())->findProject('local-ai-hub');
            self::assertNotNull($project);
            self::assertSame('v10.0.0', $project->latestPublicRelease);
            self::assertNotNull($project->releaseCheckedAt);
            $runs = $db->execute(
                'SELECT item_count FROM sync_runs WHERE source = :source ORDER BY id DESC LIMIT 1',
                ['source' => 'github'],
            )->fetchAll('assoc');
            self::assertCount(1, $runs);
            $run = $runs[0] ?? null;
            if (!is_array($run)) {
                throw new RuntimeException('Expected a single completed sync receipt');
            }
            $count = $run['item_count'] ?? null;
            if (!is_int($count) && !(is_string($count) && ctype_digit($count))) {
                throw new RuntimeException('Expected an integer sync receipt count');
            }
            self::assertSame(2, (int)$count);
        } finally {
            try {
                $db->execute('SET SESSION timestamp = DEFAULT');
            } finally {
                $db->rollback();
            }
        }
    }

    public function testPrivateRepoResponsePreservesLastGoodCache(): void
    {
        $db = self::db();
        $db->begin();
        try {
            $db->execute('DELETE FROM github_activity');
            $db->execute("INSERT INTO github_activity
                (source_url,title,repository,kind,state,published_at)
                VALUES ('https://github.com/cakephp/cakephp/pull/1',
                    'Last known good', 'cakephp/cakephp', 'pr', 'closed', UTC_TIMESTAMP())");
            $private = self::repo();
            $private['private'] = true;
            $this->mockValidSearches([$private]);

            try {
                (new GithubSyncService())->synchronize();
                self::fail('Unexpectedly accepted a private upstream repository');
            } catch (InvalidArgumentException $error) {
                self::assertStringContainsString('Private repository', $error->getMessage());
            }
            self::assertSame(
                [['title' => 'Last known good']],
                $db->execute('SELECT title FROM github_activity')->fetchAll('assoc'),
            );
        } finally {
            $db->rollback();
        }
    }

    /** @param array<string,mixed> $payload */
    private function mockRelease(int $status, array $payload): void
    {
        $this->mockClientGet(
            'https://api.github.com/repos/Harfusha/local-ai-hub/releases/latest',
            $this->newClientResponse($status, ['Content-Type: application/json'], json_encode($payload, JSON_THROW_ON_ERROR)),
        );
    }

    public function testMissingReleaseDoesNotResurrectReviewedRelease(): void
    {
        $db = self::db();
        $db->begin();
        try {
            $this->mockValidSearches([self::repo()]);
            $this->mockRelease(404, ['message' => 'Not Found']);
            (new GithubSyncService())->synchronize();
            $project = (new ContentRepository())->findProject('local-ai-hub');
            self::assertNotNull($project);
            self::assertSame('', $project->latestPublicRelease);
            self::assertNotNull($project->releaseCheckedAt);
        } finally {
            $db->rollback();
        }
    }

    public function testOversizedResponseFailsBeforeJsonDecoding(): void
    {
        $url = 'https://api.github.com/search/issues?q=' . rawurlencode('is:pr author:Harfusha')
            . '&per_page=100&page=1&sort=created&order=desc';
        // An otherwise valid JSON document with excessive trailing whitespace.
        $this->mockClientGet(
            $url,
            $this->newClientResponse(200, ['Content-Type: application/json'], '[]' . str_repeat(' ', 8 * 1024 * 1024)),
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('safe JSON size limit');
        (new GithubSyncService())->synchronize();
    }


    public function testMalformedRepositoryObjectPreservesLastGoodSnapshot(): void
    {
        $db = self::db();
        $db->begin();
        try {
            $db->execute('DELETE FROM github_activity');
            $db->execute('DELETE FROM github_public_repos');
            $db->execute('DELETE FROM sync_runs WHERE source = :source', ['source' => 'github']);
            $db->execute("INSERT INTO github_activity
                (source_url,title,repository,kind,state,published_at)
                VALUES ('https://github.com/cakephp/cakephp/pull/1',
                    'Last known good', 'cakephp/cakephp', 'pr', 'closed', UTC_TIMESTAMP())");
            $db->execute("INSERT INTO github_public_repos
                (repository,description,repo_url,pushed_at)
                VALUES ('Harfusha/stale', 'Last known good',
                    'https://github.com/Harfusha/stale', UTC_TIMESTAMP())");
            $db->execute("INSERT INTO sync_runs (source,item_count,completed_at)
                VALUES ('github',1,UTC_TIMESTAMP())");
            $this->mockValidSearches([], '{}');

            try {
                (new GithubSyncService())->synchronize();
                self::fail('Unexpectedly accepted a repository object as an empty list');
            } catch (RuntimeException $error) {
                self::assertStringContainsString('JSON root type', $error->getMessage());
            }
            self::assertSame(
                [['title' => 'Last known good']],
                $db->execute('SELECT title FROM github_activity')->fetchAll('assoc'),
            );
            self::assertSame(
                [['repository' => 'Harfusha/stale']],
                $db->execute('SELECT repository FROM github_public_repos')->fetchAll('assoc'),
            );
            self::assertCount(1, $db->execute(
                "SELECT id FROM sync_runs WHERE source = 'github'",
            )->fetchAll('assoc'));
        } finally {
            $db->rollback();
        }
    }

    public function testRepositoryJsonShapeCannotBeInferredFromAssociativeDecode(): void
    {
        $url = 'https://api.github.com/users/Harfusha/repos?type=owner&per_page=100&sort=pushed&page=1';
        $service = new GithubSyncService();
        (new ReflectionProperty(GithubSyncService::class, 'deadline'))->setValue($service, time() + 60);
        (new ReflectionProperty(GithubSyncService::class, 'requests'))->setValue($service, 0);
        $get = new ReflectionMethod(GithubSyncService::class, 'get');

        $this->mockRepositories([], " \t\r\n[]");
        self::assertSame([], $get->invoke($service, $url, false, true));
    }

    public function testNumericKeyRepositoryObjectIsNotAList(): void
    {
        $url = 'https://api.github.com/users/Harfusha/repos?type=owner&per_page=100&sort=pushed&page=1';
        $service = new GithubSyncService();
        (new ReflectionProperty(GithubSyncService::class, 'deadline'))->setValue($service, time() + 60);
        (new ReflectionProperty(GithubSyncService::class, 'requests'))->setValue($service, 0);
        $this->mockRepositories([], json_encode((object)[self::repo()], JSON_THROW_ON_ERROR));
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('JSON root type');
        (new ReflectionMethod(GithubSyncService::class, 'get'))->invoke($service, $url, false, true);
    }

    public function testRetryAttemptsConsumeTheRequestBudget(): void
    {
        $service = new GithubSyncService();
        (new ReflectionProperty(GithubSyncService::class, 'deadline'))->setValue($service, time() + 60);
        (new ReflectionProperty(GithubSyncService::class, 'requests'))->setValue($service, 59);
        $url = 'https://api.github.com/search/issues?q=budget-check';
        $this->mockClientGet($url, $this->newClientResponse(500, [], 'upstream failure'));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('request/time budget exceeded');
        (new ReflectionMethod(GithubSyncService::class, 'get'))->invoke($service, $url);
    }
}
