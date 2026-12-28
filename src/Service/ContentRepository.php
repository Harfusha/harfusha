<?php
declare(strict_types=1);

namespace App\Service;

use App\Domain\EvidenceRegistry;
use App\Domain\GithubProvenance;
use App\Domain\GithubPublicSnapshot;
use App\Domain\GithubTimestamp;
use App\Domain\JournalPage;
use App\Domain\JournalQuery;
use App\Domain\Project;
use App\Domain\ProjectCatalog;
use App\Domain\PublicRelease;
use App\Model\Table\GithubActivityTable;
use App\Model\Table\GithubPublicReposTable;
use App\Model\Table\JournalEntriesTable;
use App\Model\Table\ProjectOverridesTable;
use App\Model\Table\SyncRunsTable;
use App\Support\Environment;
use Cake\Core\Configure;
use Cake\Database\Connection;
use Cake\Datasource\ConnectionManager;
use Cake\Datasource\EntityInterface;
use Cake\Http\Exception\ServiceUnavailableException;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\TableRegistry;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use InvalidArgumentException;
use Throwable;
use UnexpectedValueException;

/** ORM enrichment of a private, reviewed, static source of truth. */
final class ContentRepository
{
    private const string REVIEWED_SNAPSHOT_DATE = '2026-11-12';

    private readonly ProjectCatalog $catalog;
    private ?GithubPublicSnapshot $cachedSnapshot = null;

    /**
     * Initialize required services and explicitly typed dependencies.
     */
    public function __construct(?ProjectCatalog $catalog = null)
    {
        $this->catalog = $catalog ?? new ProjectCatalog(ROOT . '/data');
    }

    /**
     * Immutable display names from the curated catalogue; no ORM or release lookup.
     *
     * @return array<string,string>
     */
    public function projectNamesBySlug(): array
    {
        $names = [];
        foreach ($this->catalog->projects() as $project) {
            $names[$project->slug] = $project->name;
        }

        return $names;
    }

    /** @return list<\App\Domain\Project> */
    public function projects(bool $includeImportedReleases = true): array
    {
        $base = $this->catalog->projects();
        if (!$this->hasDatabase()) {
            return $base;
        }
        try {
            $overrides = [];
            $rows = TableRegistry::getTableLocator()->get(ProjectOverridesTable::class)->find()->all();
            foreach ($rows as $row) {
                $slug = $row->get('slug');
                if (is_string($slug)) {
                    $overrides[$slug] = $row;
                }
            }

            $projects = array_map(
                static fn(Project $project): Project => self::withEditorialOverride($project, $overrides[$project->slug] ?? null),
                $base,
            );

            // Editorial forms and revision tokens do not consume release metadata.
            return $includeImportedReleases ? $this->withImportedReleases($projects) : $projects;
        } catch (Throwable $error) {
            error_log('Project catalogue ORM fallback: ' . get_class($error));

            // The configured database is authoritative. Never re-publish an
            // older curated description after an editorial correction.
        }
        throw new ServiceUnavailableException('Editorial project catalogue temporarily unavailable');
    }

    /** Apply one authoritative override, retaining the reviewed source on revision mismatch. */
    private static function withEditorialOverride(Project $project, ?EntityInterface $override): Project
    {
        if ($override === null) {
            return $project;
        }
        $revision = self::requiredId($override->get('revision'));
        $baseRevision = self::requiredString($override->get('base_revision'), 'base_revision');
        if (!hash_equals($project->editorialContentRevision(), $baseRevision)) {
            // A curated change invalidates an older override; it can
            // only be re-applied explicitly against this source revision.
            return $project->withEditorialState($revision, true);
        }

        return $project->withEditorialState($revision, false, [
            'status' => self::requiredString($override->get('status'), 'status'),
            'summary_cs' => self::requiredString($override->get('summary_cs'), 'summary_cs'),
            'summary_en' => self::requiredString($override->get('summary_en'), 'summary_en'),
            'problem_cs' => self::requiredString($override->get('problem_cs'), 'problem_cs'),
            'problem_en' => self::requiredString($override->get('problem_en'), 'problem_en'),
            'solution_cs' => self::requiredString($override->get('solution_cs'), 'solution_cs'),
            'solution_en' => self::requiredString($override->get('solution_en'), 'solution_en'),
        ]);
    }

    /**
     * Release data is optional enrichment, never a reason to hide editorial content.
     * Read cache rows and their completed receipt in the same SQL statement.
     *
     * @param list<\App\Domain\Project> $projects
     * @return list<\App\Domain\Project>
     */
    private function withImportedReleases(array $projects): array
    {
        try {
            $approved = [];
            foreach ($projects as $project) {
                if (!$project->private && $project->repo !== '') {
                    $approved[strtolower($project->repo)] = true;
                }
            }
            // No release can enrich a collection without an approved public repository.
            if ($approved === []) {
                return $projects;
            }

            $db = ConnectionManager::get('default');
            if (!$db instanceof Connection) {
                return $projects;
            }
            $rows = $db->execute("SELECT g.repo_url, g.release_tag, g.release_published_at,
                g.release_url, g.release_checked_at, receipt.completed_at
                FROM github_public_repos g
                CROSS JOIN (SELECT completed_at FROM sync_runs WHERE source = 'github' ORDER BY id DESC LIMIT 1) receipt
                WHERE g.release_checked_at IS NOT NULL AND receipt.completed_at >= g.release_checked_at")->fetchAll('assoc');
            $releases = [];
            $now = time();
            $ttl = $this->publicGithubTtlHours() * 3600;
            foreach ($rows as $row) {
                if (!is_array($row) || !is_string($row['repo_url'] ?? null)) {
                    continue;
                }
                $url = $row['repo_url'];
                $key = strtolower($url);
                if (!isset($approved[$key])) {
                    continue;
                }
                try {
                    $checkedAt = self::releaseTimestamp($row['release_checked_at'] ?? null);
                    $completedAt = self::releaseTimestamp($row['completed_at'] ?? null);
                    $checkedAge = GithubProvenance::ageSeconds($checkedAt, $now);
                    $completedAge = GithubProvenance::ageSeconds($completedAt, $now);
                    if ($checkedAge === null || $completedAge === null || $checkedAge > $ttl || $completedAge > $ttl) {
                        continue;
                    }
                    $tag = $row['release_tag'] ?? null;
                    $date = $row['release_published_at'] ?? null;
                    $releaseUrl = $row['release_url'] ?? null;
                    $release = $tag === null && $date === null && $releaseUrl === null
                        ? null
                        : PublicRelease::fromStored($tag, $date, $releaseUrl, $url);
                    $releases[$key] = ['release' => $release, 'checked' => $checkedAt->format('Y-m-d H:i:s')];
                } catch (InvalidArgumentException $error) {
                    error_log('Invalid GitHub release cache row: ' . get_class($error));
                }
            }

            return array_map(static function (Project $project) use ($releases): Project {
                $record = $releases[strtolower($project->repo)] ?? null;

                return $project->private || $record === null
                    ? $project
                    : $project->withPublicRelease($record['release'], $record['checked']);
            }, $projects);
        } catch (Throwable $error) {
            error_log('GitHub release metadata unavailable: ' . get_class($error));

            return $projects;
        }
    }

    /** Parse a stored release timestamp as UTC. */
    private static function releaseTimestamp(mixed $value): DateTimeImmutable
    {
        if (!is_string($value)) {
            throw new InvalidArgumentException('Invalid release cache timestamp');
        }
        $canonical = GithubTimestamp::normalize(str_replace(' ', 'T', $value) . 'Z');

        return new DateTimeImmutable($canonical, new DateTimeZone('UTC'));
    }

    /** @return list<array{slug:string,name:string,type:string}> */
    public function relatedProjects(string $slug): array
    {
        $titles = [];
        foreach ($this->catalog->projects() as $project) {
            $titles[$project->slug] = $project->name;
        }
        $results = [];
        foreach ($this->catalog->connections() as $edge) {
            if ($edge['from'] !== $slug && $edge['to'] !== $slug) {
                continue;
            }
            $relatedSlug = $edge['from'] === $slug ? $edge['to'] : $edge['from'];
            $results[] = [
                'slug' => $relatedSlug,
                'name' => $titles[$relatedSlug] ?? $relatedSlug,
                'type' => $edge['type'],
            ];
        }

        return $results;
    }

    /** @return list<array{from:string,to:string,type:string}> */
    public function connections(): array
    {
        return $this->catalog->connections();
    }

    /**
     * Find a published project by its canonical slug.
     */
    public function findProject(string $slug, bool $includeImportedReleases = true): ?Project
    {
        // Only the reviewed catalogue defines which project slugs exist.
        $project = $this->catalog->find($slug);
        if ($project === null || !$this->hasDatabase()) {
            return $project;
        }
        try {
            $override = TableRegistry::getTableLocator()->get(ProjectOverridesTable::class)
                ->find()->where(['slug' => $slug])->first();
            // Database collation may match a noncanonical spelling. The full
            // catalogue matches exact PHP keys, not database aliases.
            if ($override !== null && $override->get('slug') !== $slug) {
                $override = null;
            }
            $project = self::withEditorialOverride($project, $override);

            return $includeImportedReleases ? $this->withImportedReleases([$project])[0] : $project;
        } catch (Throwable $error) {
            error_log('Project detail ORM fallback: ' . get_class($error));
        }
        throw new ServiceUnavailableException('Editorial project catalogue temporarily unavailable');
    }

    /** @return list<\App\Domain\EngineeringDecision> */
    public function decisions(): array
    {
        return $this->catalog->decisions();
    }

    /** @return list<\App\Domain\NetworkFlow> */
    public function flows(): array
    {
        return $this->catalog->flows();
    }

    /** @return list<array<string,mixed>> */
    public function maker(): array
    {
        return $this->catalog->maker();
    }

    /** @return list<array<string,mixed>> */
    public function topology(): array
    {
        return $this->catalog->topology();
    }

    /**
     * Typed registry of verified engineering evidence (N-EVD-01).
     */
    public function evidence(): EvidenceRegistry
    {
        return $this->catalog->evidence();
    }

    /**
     * Return published engineering claims for a specific project.
     *
     * @return list<\App\Domain\EngineeringClaim>
     */
    public function projectEvidence(string $slug): array
    {
        return $this->catalog->evidence()->forProject($slug);
    }

    /** @return list<array<string,mixed>> */
    public function journal(): array
    {
        return $this->journalReader()->all();
    }

    /** @return array{entries:list<array{entry_id:string,published_at:string}>,incomplete:bool} */
    public function sitemapJournalEntries(): array
    {
        return $this->journalReader()->sitemapEntries();
    }

    /** Return one bounded page from the merged public journal. */
    public function journalPage(JournalQuery $query): JournalPage
    {
        return $this->journalReader()->page($query);
    }

    /** @return list<array<string,mixed>> */
    public function recentJournal(int $limit): array
    {
        return $this->recentJournalResult($limit)['entries'];
    }

    /** @return array{entries:list<array<string,mixed>>,incomplete:bool} */
    public function recentJournalResult(int $limit): array
    {
        return $this->journalReader()->recent($limit);
    }

    /** Featured notes are intentionally selected in reviewed source data.
     *
     * @return list<array<string,mixed>>
     */
    public function featuredJournal(): array
    {
        $entries = array_values(array_filter(
            $this->catalog->journal(),
            static fn(array $entry): bool => ($entry['featured'] ?? false) === true,
        ));
        usort($entries, JournalQuery::newestFirst(...));

        return $entries;
    }

    /** @return list<array<string,mixed>> */
    public function journalCandidates(string $entryId): array
    {
        if (preg_match('/^entry-db-([1-9][0-9]{0,17})$/D', $entryId, $match) === 1) {
            $entry = $this->journalReader()->detail((int)$match[1]);

            return $entry === null ? [] : [$entry];
        }

        return $this->catalog->journal();
    }

    /** Create the journal reader using current database availability. */
    private function journalReader(): JournalReadService
    {
        return new JournalReadService($this->catalog, $this->hasDatabase());
    }

    /**
     * Read GitHub provenance, activity, and recent repository updates from
     * a single consistent generation snapshot (N-DATA-03, N-SEC-08).
     */
    public function githubSnapshot(): GithubPublicSnapshot
    {
        if ($this->cachedSnapshot !== null) {
            return $this->cachedSnapshot;
        }

        if (!$this->hasDatabase()) {
            return $this->cachedSnapshot = new GithubPublicSnapshot(
                GithubProvenance::reviewedSnapshot(self::REVIEWED_SNAPSHOT_DATE),
                $this->catalog->contributions(),
                $this->staticRepoSnapshot(),
            );
        }

        $connection = null;
        $startedTransaction = false;
        try {
            $connection = ConnectionManager::get('default');
            if (!$connection instanceof Connection) {
                throw new UnexpectedValueException('Unsupported snapshot database');
            }
            if (!$connection->inTransaction()) {
                $connection->execute('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
                $connection->begin();
                $startedTransaction = true;
            }
            $run = TableRegistry::getTableLocator()->get(SyncRunsTable::class)
                ->find()
                ->where(['source' => 'github'])
                // The importer atomically replaces the whole cache. Its advancing ID,
                // not wall-clock order, identifies the receipt for these rows.
                ->orderByDesc('id')
                ->first();

            if ($run === null) {
                return $this->cachedSnapshot = new GithubPublicSnapshot(
                    GithubProvenance::reviewedSnapshot(self::REVIEWED_SNAPSHOT_DATE),
                    $this->catalog->contributions(),
                    $this->staticRepoSnapshot(),
                );
            }

            $time = $run->get('completed_at');
            if (!$time instanceof DateTimeInterface) {
                throw new UnexpectedValueException('Invalid GitHub import timestamp');
            }
            $ageSeconds = GithubProvenance::ageSeconds($time, time());
            if ($ageSeconds === null) {
                throw new UnexpectedValueException('GitHub import timestamp is in the future');
            }
            $lastSync = $time->format('Y-m-d H:i:s') . ' UTC';
            $ageHours = intdiv($ageSeconds, 3600);
            $isStale = $ageSeconds > GithubProvenance::STALE_AFTER_HOURS * 3600;
            $isExpired = $ageSeconds > $this->publicGithubTtlHours() * 3600;
            $runId = $run->get('id');
            $syncRunId = is_int($runId) ? $runId : (is_string($runId) && ctype_digit($runId) ? (int)$runId : null);

            $provenance = new GithubProvenance(
                'github-public-api',
                $lastSync,
                $ageHours,
                $isStale,
                null,
                $isExpired,
                $syncRunId,
                null,
            );

            // Enforce public TTL on unrefreshed dynamic imports (N-SEC-08):
            // if a remote repo became private since an ancient import, stop serving stale dynamic records.
            if ($isExpired) {
                return $this->cachedSnapshot = new GithubPublicSnapshot($provenance, [], []);
            }

            $activity = $this->readDatabaseActivity();
            $repos = $this->readDatabaseRepos();

            return $this->cachedSnapshot = new GithubPublicSnapshot($provenance, $activity, $repos);
        } catch (Throwable $error) {
            error_log('GitHub public snapshot unavailable: ' . get_class($error));

            return $this->cachedSnapshot = new GithubPublicSnapshot(
                GithubProvenance::unavailable(get_class($error)),
                [],
                [],
            );
        } finally {
            if ($startedTransaction && $connection instanceof Connection && $connection->inTransaction()) {
                try {
                    $connection->commit();
                } catch (Throwable) {
                    // Read-only consistent snapshot transaction closure.
                }
            }
        }
    }

    /** @return list<array<string,mixed>> */
    public function activity(): array
    {
        return $this->githubSnapshot()->activity;
    }

    /**
     * Typed provenance DTO for callers that prefer strongly typed objects.
     */
    public function githubProvenanceDto(): GithubProvenance
    {
        return $this->githubSnapshot()->provenance;
    }

    /**
     * Publication provenance, not an invented real-time server status.
     *
     * @return array{
     *     source:string,
     *     last_sync:?string,
     *     age_hours:?int,
     *     is_stale:bool,
     *     snapshot_date:?string,
     *     is_expired:bool,
     *     sync_run_id:?int,
     *     error_reason:?string
     * }
     */
    public function githubProvenance(): array
    {
        return $this->githubSnapshot()->provenance->toArray();
    }

    /** @return list<array{repository:string,description:string,repo_url:string,pushed_at:string}> */
    public function publicRepoUpdates(): array
    {
        return $this->githubSnapshot()->recentRepos;
    }

    /** @return list<array<string,mixed>> */
    private function readDatabaseActivity(): array
    {
        $entities = TableRegistry::getTableLocator()->get(GithubActivityTable::class)
            ->find()->orderByDesc('published_at')->orderByAsc('source_url')->all();
        $rows = [];
        foreach ($entities as $record) {
            $created = $record->get('published_at');
            $rows[] = [
                'source_url' => $record->get('source_url'),
                'title' => $record->get('title'),
                'repository' => $record->get('repository'),
                'kind' => $record->get('kind'),
                'state' => $record->get('state'),
                'published_at' => $created instanceof DateTimeInterface ? $created->format('Y-m-d H:i:s') : '',
                'merged_at' => $record->get('merged_at') instanceof DateTimeInterface
                    ? $record->get('merged_at')->format('Y-m-d H:i:s') : null,
                'closed_at' => $record->get('closed_at') instanceof DateTimeInterface
                    ? $record->get('closed_at')->format('Y-m-d H:i:s') : null,
            ];
        }

        return $rows;
    }

    /** @return list<array{repository:string,description:string,repo_url:string,pushed_at:string}> */
    private function readDatabaseRepos(): array
    {
        $entities = TableRegistry::getTableLocator()->get(GithubPublicReposTable::class)
            ->find()->orderByDesc('pushed_at')->limit(9)->all();
        $rows = [];
        foreach ($entities as $record) {
            $date = $record->get('pushed_at');
            $rows[] = [
                'repository' => self::requiredString($record->get('repository'), 'repository'),
                'description' => self::requiredString($record->get('description'), 'description'),
                'repo_url' => self::requiredString($record->get('repo_url'), 'repo_url'),
                'pushed_at' => $date instanceof DateTimeInterface ? $date->format('Y-m-d H:i:s') : '',
            ];
        }

        return $rows;
    }

    /** @return list<array{repository:string,description:string,repo_url:string,pushed_at:string}> */
    private function staticRepoSnapshot(): array
    {
        return [
            [
                'repository' => 'Harfusha/MutaUI',
                'description' => 'Reviewed static snapshot (2026-11-12)',
                'repo_url' => 'https://github.com/Harfusha/MutaUI',
                'pushed_at' => '2026-11-12 18:53:55',
            ],
            [
                'repository' => 'Harfusha/local-ai-hub',
                'description' => 'Reviewed static snapshot (2026-11-12)',
                'repo_url' => 'https://github.com/Harfusha/local-ai-hub',
                'pushed_at' => '2026-11-12 11:45:05',
            ],
        ];
    }

    /**
     * Resolve maximum allowed public TTL in hours for unrefreshed dynamic GitHub imports.
     */
    private function publicGithubTtlHours(): int
    {
        $raw = Environment::get('PUBLIC_GITHUB_TTL_HOURS');
        if (is_string($raw) && ctype_digit($raw) && (int)$raw >= 48 && (int)$raw <= 168) {
            return (int)$raw;
        }

        return GithubProvenance::DEFAULT_MAX_PUBLIC_TTL_HOURS;
    }

    /**
     * @return list<array{
     *     id:int,category:string,title_cs:string,title_en:string,
     *     body_cs:string,body_en:string,is_public:bool,project_slug:string,entry_type:string,source_url:string,revision:int
     * }>|null
     */
    public function editorialJournal(int $page = 1, string $search = ''): ?array
    {
        if (!$this->hasDatabase()) {
            return null;
        }
        try {
            $query = TableRegistry::getTableLocator()->get(JournalEntriesTable::class)->find();
            self::applyEditorialJournalSearch($query, $search);
            $entries = $query->orderByDesc('id')->limit(30)->offset((max(1, $page) - 1) * 30)->all();
            $result = [];
            foreach ($entries as $entry) {
                $result[] = [
                    'id' => self::requiredId($entry->get('id')),
                    'category' => self::requiredString($entry->get('category'), 'category'),
                    'title_cs' => self::requiredString($entry->get('title_cs'), 'title_cs'),
                    'title_en' => self::requiredString($entry->get('title_en'), 'title_en'),
                    'body_cs' => self::requiredString($entry->get('body_cs'), 'body_cs'),
                    'body_en' => self::requiredString($entry->get('body_en'), 'body_en'),
                    'is_public' => in_array($entry->get('is_public'), [true, 1, '1'], true),
                    'project_slug' => self::requiredString($entry->get('project_slug'), 'project_slug'),
                    'entry_type' => self::requiredString($entry->get('entry_type'), 'entry_type'),
                    'source_url' => self::requiredString($entry->get('source_url'), 'source_url'),
                    'revision' => self::requiredId($entry->get('revision')),
                ];
            }

            return $result;
        } catch (Throwable $error) {
            error_log('Editorial journal could not be listed: ' . get_class($error));

            return null;
        }
    }

    /**
     * Return a previous override for private review, never through public DTOs.
     *
     * @return array<string,string>
     */
    public function editorialOverride(string $slug): array
    {
        if (!$this->hasDatabase()) {
            return [];
        }
        try {
            $entry = TableRegistry::getTableLocator()->get(ProjectOverridesTable::class)
                ->find()->where(['slug' => $slug])->first();
            if ($entry === null) {
                return [];
            }
            $result = [];
            foreach (['status', 'summary_cs', 'summary_en', 'problem_cs', 'problem_en', 'solution_cs', 'solution_en'] as $field) {
                $value = $entry->get($field);
                $result[$field] = is_string($value) ? $value : '';
            }

            return $result;
        } catch (Throwable $error) {
            error_log('Editorial override unavailable: ' . get_class($error));

            return [];
        }
    }

    /** Count all editorial notes so older entries remain manageable. */
    public function editorialJournalCount(string $search = ''): ?int
    {
        if (!$this->hasDatabase()) {
            return null;
        }
        try {
            $query = TableRegistry::getTableLocator()->get(JournalEntriesTable::class)->find();
            self::applyEditorialJournalSearch($query, $search);

            return $query->count();
        } catch (Throwable $error) {
            error_log('Editorial journal count unavailable: ' . get_class($error));

            return null;
        }
    }

    /** @param \Cake\ORM\Query\SelectQuery<\Cake\Datasource\EntityInterface|array<string, mixed>> $query */
    private static function applyEditorialJournalSearch(SelectQuery $query, string $search): void
    {
        if ($search === '') {
            return;
        }
        $pattern = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $conditions = [];
        foreach (['title_cs', 'title_en', 'body_cs', 'body_en', 'category', 'project_slug', 'entry_type', 'source_url'] as $index => $field) {
            $parameter = ':journalSearch' . $index;
            $conditions[] = $field . " LIKE $parameter ESCAPE '!'";
            $query->bind($parameter, $pattern, 'string');
        }
        $query->where(implode(' OR ', $conditions));
    }

    /**
     * Redacted, append-only editorial change receipts; content is never duplicated.
     *
     * @return list<array{type:string,key:string,action:string,date:string,digest:string}>|null
     */
    public function editorialAudit(): ?array
    {
        if (!$this->hasDatabase()) {
            return null;
        }
        try {
            $db = ConnectionManager::get('default');
            if (!$db instanceof Connection) {
                throw new UnexpectedValueException('Unsupported database connection');
            }
            $query = $db->execute('SELECT entity_type,entity_key,action,content_digest,occurred_at
                FROM editorial_audit ORDER BY id DESC LIMIT 30');
            $output = [];
            foreach ($query->fetchAll('assoc') as $row) {
                if (!is_array($row)) {
                    throw new UnexpectedValueException('Malformed editorial audit record');
                }
                $output[] = [
                    'type' => self::requiredString($row['entity_type'] ?? null, 'entity_type'),
                    'key' => self::requiredString($row['entity_key'] ?? null, 'entity_key'),
                    'action' => self::requiredString($row['action'] ?? null, 'action'),
                    'date' => self::requiredString($row['occurred_at'] ?? null, 'occurred_at'),
                    'digest' => self::requiredString($row['content_digest'] ?? null, 'content_digest'),
                ];
            }

            return $output;
        } catch (Throwable $error) {
            error_log('Editorial audit history unavailable: ' . get_class($error));

            return null;
        }
    }

    /**
     * Extract a required string from a validated record.
     */
    private static function requiredString(mixed $value, string $column): string
    {
        if (!is_string($value)) {
            throw new UnexpectedValueException('Invalid persisted string: ' . $column);
        }

        return $value;
    }

    /**
     * Extract a required persistent positive integer identifier.
     */
    private static function requiredId(mixed $value): int
    {
        if (is_int($value) && $value > 0) {
            return $value;
        }
        if (is_string($value) && ctype_digit($value) && (int)$value > 0) {
            return (int)$value;
        }
        throw new UnexpectedValueException('Invalid persisted editorial id');
    }

    /**
     * Check if the persistent database is configured and available.
     */
    public function hasDatabase(): bool
    {
        return (bool)Configure::read('Lab.databaseEnabled', false);
    }
}
