<?php
declare(strict_types=1);

namespace App\Service;

use App\Domain\GithubImportSummary;
use App\Domain\GithubRepositoryPageCollector;
use App\Domain\GithubSearchPageCollector;
use App\Domain\GithubSnapshot;
use App\Domain\ProjectCatalog;
use App\Domain\PublicRelease;
use App\Domain\PublicRepository;
use App\Support\Environment;
use Cake\Database\Connection;
use Cake\Datasource\ConnectionManager;
use Cake\Http\Client;
use Cake\Http\Client\Exception\NetworkException;
use RuntimeException;

/**
 * Read-only remote importer. The only network host is GitHub's public API.
 * The server never reads private repositories and the browser never calls GitHub.
 */
final class GithubSyncService
{
    private const MAX_RESPONSE_BYTES = 8 * 1024 * 1024;

    private readonly Client $http;
    private readonly string $author;
    private int $deadline = 0;
    private int $requests = 0;

    /**
     * Initialize required services and explicitly typed dependencies.
     */
    public function __construct(?Client $http = null)
    {
        $this->http = $http ?? new Client();
        $configuredAuthor = Environment::get('GITHUB_LOGIN');
        $author = is_string($configuredAuthor) && $configuredAuthor !== '' ? $configuredAuthor : 'Harfusha';
        if (preg_match('/^[A-Za-z0-9-]{1,39}$/D', $author) !== 1) {
            throw new RuntimeException('Invalid GitHub username');
        }
        $this->author = $author;
    }

    /** @return array{imported:int,merged:int,issues:int,repositories:int} */
    public function synchronize(): array
    {
        if (!(new ContentRepository())->hasDatabase()) {
            throw new RuntimeException('Database is not configured');
        }
        // A second HTTP/CLI cron must not interleave snapshots and transactions.
        $lockPath = TMP . 'github-sync.lock';
        $lock = fopen($lockPath, 'c+');
        if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
            if (is_resource($lock)) {
                fclose($lock);
            }
            throw new RuntimeException('GitHub import already running or lock unavailable');
        }
        try {
            $this->deadline = time() + 90;
            $this->requests = 0;

            return $this->performSynchronization();
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /** @return array{imported:int,merged:int,issues:int,repositories:int} */
    private function performSynchronization(): array
    {
        // Remote searches preserve event states and closure reasons (e.g. completed issues vs closed/unspecified).
        $prs = $this->search('is:pr author:' . $this->author);
        $merged = $this->search('is:pr is:merged author:' . $this->author);
        $issues = $this->search('is:issue author:' . $this->author);
        $records = GithubSnapshot::externalActivity($prs, $merged, $issues, $this->author);
        $repositoryPages = new GithubRepositoryPageCollector();
        for ($page = 1; $page <= 20; $page++) {
            $data = $this->get(
                'https://api.github.com/users/' . rawurlencode($this->author)
                    . '/repos?type=owner&per_page=100&sort=pushed&page=' . $page,
                repositoryListExpected: true,
            );
            if (!$repositoryPages->append($data, $page, 20)) {
                break;
            }
        }
        $repos = $repositoryPages->complete();
        // Validate the complete remote listing before starting a destructive refresh.
        $publicRepos = PublicRepository::fromGithub($repos, $this->author);
        // Only reviewed public catalog projects are eligible for release enrichment.
        $releases = $this->collectReleases($publicRepos);
        $db = ConnectionManager::get('default');
        if (!$db instanceof Connection) {
            throw new RuntimeException('Unexpected database driver');
        }
        // Atomic full replacement prevents stale records from surviving privacy/status changes.
        // Never start the transaction until *all* remote searches have completed.
        $db->transactional(function (Connection $connection) use ($records, $publicRepos, $releases): void {
            $connection->execute('DELETE FROM github_activity');
            $connection->execute('DELETE FROM github_public_repos');
            foreach ($records as $event) {
                $connection->execute('INSERT INTO github_activity
                    (source_url,title,repository,kind,state,published_at,merged_at,closed_at)
                    VALUES (:url,:title,:repo,:kind,:state,:published,:merged,:closed)
                    ', [
                        'url' => $event->url, 'title' => $event->title, 'repo' => $event->repository,
                        'kind' => $event->kind, 'state' => $event->state, 'published' => $event->createdAt,
                        'merged' => $event->mergedAt, 'closed' => $event->closedAt,
                    ]);
            }
            foreach ($publicRepos as $repo) {
                $release = $releases[$repo->name] ?? null;
                $connection->execute('INSERT INTO github_public_repos
                    (repository,description,repo_url,pushed_at,release_tag,release_published_at,release_url,release_checked_at)
                    VALUES (:repo,:description,:url,:pushed,:tag,:published,:release_url,
                        CASE WHEN :has_release_check = 1 THEN UTC_TIMESTAMP() END)', [
                        'repo' => $repo->name, 'description' => $repo->description,
                        'url' => $repo->url, 'pushed' => $repo->pushedAt,
                        'tag' => $release?->tag, 'published' => $release?->publishedAt,
                        'release_url' => $release?->url,
                        'has_release_check' => (int)array_key_exists($repo->name, $releases),
                    ]);
            }
            $connection->execute(
                'INSERT INTO sync_runs (source,item_count,completed_at) VALUES (:source,:count,UTC_TIMESTAMP())',
                ['source' => 'github', 'count' => count($records)],
            );
            SyncRunRetention::prune($connection, 'github');
        });

        // Raw Search totals also contain contributions to the owner's own
        // repositories, which the public activity snapshot excludes.
        return GithubImportSummary::fromRecords($records, count($publicRepos));
    }

    /**
     * Collect complete search windows. GitHub limits each individual query to
     * 1,000 results; partition oversized windows into disjoint UTC intervals.
     *
     * @return list<array<string,mixed>>
     */
    private function search(string $query, ?int $start = null, ?int $end = null): array
    {
        $scopedQuery = $query;
        if ($start !== null && $end !== null) {
            $scopedQuery .= ' created:' . gmdate('Y-m-d\\TH:i:s\\Z', $start)
                . '..' . gmdate('Y-m-d\\TH:i:s\\Z', $end);
        }
        $pages = new GithubSearchPageCollector($start, $end);
        for ($page = 1; $page <= 10; $page++) {
            $data = $this->get(
                'https://api.github.com/search/issues?q=' . rawurlencode($scopedQuery)
                    . '&per_page=100&page=' . $page . '&sort=created&order=desc',
            );
            $total = $data['total_count'] ?? null;
            if ($page === 1 && is_int($total) && $total > 1000 && ($data['incomplete_results'] ?? null) === false) {
                $lower = $start ?? 1199145600; // 2008-01-01 UTC, before GitHub issues/PRs.
                $upper = $end ?? time();
                if ($lower >= $upper) {
                    throw new RuntimeException('GitHub search window cannot be split further');
                }
                $middle = $lower + intdiv($upper - $lower, 2);
                $newer = $this->search($query, $middle + 1, $upper);
                $older = $this->search($query, $lower, $middle);
                return GithubSearchPageCollector::mergeWindows($newer, $older, $total);
            }
            if (!$pages->append($data, $page, 10)) {
                break;
            }
        }

        return $pages->complete();
    }

    /**
     * @param list<\App\Domain\PublicRepository> $repositories
     * @return array<string,\App\Domain\PublicRelease|null>
     */
    private function collectReleases(array $repositories): array
    {
        $approved = [];
        foreach ((new ProjectCatalog(ROOT . '/data'))->projects() as $project) {
            if (!$project->private && $project->repo !== '') {
                $approved[strtolower($project->repo)] = true;
            }
        }
        $releases = [];
        foreach ($repositories as $repo) {
            if (!isset($approved[strtolower($repo->url)])) {
                continue;
            }
            $data = $this->get('https://api.github.com/repos/' . $repo->name . '/releases/latest', true);
            // 404 means no stable release is currently available. All other
            // upstream failures abort before the atomic snapshot replacement.
            $releases[$repo->name] = $data === [] ? null : PublicRelease::fromGithub($data, $repo->url);
        }

        return $releases;
    }

    /** @return list<array<string,mixed>>|array<string,mixed> */
    private function get(
        string $url,
        bool $missingReleaseAllowed = false,
        bool $repositoryListExpected = false,
    ): array {
        if (!str_starts_with($url, 'https://api.github.com/')) {
            throw new RuntimeException('API origin rejected');
        }
        $headers = ['Accept' => 'application/vnd.github+json', 'User-Agent' => 'HarfushaLabPublicImporter',
            'X-GitHub-Api-Version' => '2022-11-28'];
        // Intentionally unauthenticated: an authorized search may include private
        // activity. A public-only API view is required for a public portfolio.
        // Retry transient network/server failures, never spin on a quota error.
        $response = null;
        for ($attempt = 0; $attempt < 3; $attempt++) {
            $remaining = $this->deadline - time();
            if ($remaining <= 0 || ++$this->requests > 60) {
                throw new RuntimeException('GitHub synchronization request/time budget exceeded');
            }
            try {
                $response = $this->http->get($url, [], [
                    'headers' => $headers, 'timeout' => min(15, $remaining), 'redirect' => 0,
                ]);
                if ($response->getStatusCode() < 500 || $attempt === 2) {
                    break;
                }
            } catch (NetworkException $error) {
                if ($attempt === 2) {
                    throw $error;
                }
            }
            usleep(250000 * ($attempt + 1));
        }
        if ($response === null) {
            throw new RuntimeException('GitHub request did not return a response');
        }
        $status = $response->getStatusCode();
        $isRateLimit = $status === 429 || (
            $status === 403 && (
                $response->getHeaderLine('x-ratelimit-remaining') === '0' ||
                str_contains($response->getStringBody(), 'rate limit')
            )
        );
        if ($isRateLimit) {
            $reset = $response->getHeaderLine('x-ratelimit-reset');
            throw new RuntimeException('GitHub rate limit exceeded' . ($reset !== '' ? ' until ' . $reset : ''));
        }
        if ($status === 404 && $missingReleaseAllowed) {
            return [];
        }
        if ($status !== 200) {
            throw new RuntimeException('GitHub request failed with HTTP ' . $status);
        }
        // CakePHP buffers HTTP responses. Bound JSON decoding memory even when
        // a malicious or unexpectedly oversized upstream body returns 200.
        $body = $response->getStringBody();
        if (strlen($body) > self::MAX_RESPONSE_BYTES) {
            throw new RuntimeException('GitHub API response exceeds the safe JSON size limit');
        }
        // CakePHP decodes JSON into associative arrays: {} becomes [] and
        // {"0": {...}} can become a list. A repository snapshot must be an
        // actual JSON array, not an object which merely looks like one.
        $root = $body[strspn($body, " \t\r\n")] ?? '';
        if ($root !== ($repositoryListExpected ? '[' : '{')) {
            throw new RuntimeException('Unexpected GitHub API JSON root type');
        }
        $json = $response->getJson();
        if (!is_array($json)) {
            throw new RuntimeException('Invalid API response');
        }
        if (array_is_list($json)) {
            if (!$repositoryListExpected) {
                throw new RuntimeException('Invalid GitHub API object response');
            }
            $records = [];
            foreach ($json as $record) {
                if (!is_array($record)) {
                    throw new RuntimeException('Invalid API list entry');
                }
                /** @var array<string, mixed> $record */
                $records[] = $record;
            }

            return $records;
        }
        if ($repositoryListExpected) {
            throw new RuntimeException('Invalid GitHub repository list response');
        }
        $object = [];
        foreach ($json as $key => $value) {
            if (!is_string($key)) {
                throw new RuntimeException('Invalid API object key');
            }
            $object[$key] = $value;
        }

        return $object;
    }
}
