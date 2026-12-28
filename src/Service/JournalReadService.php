<?php
declare(strict_types=1);

namespace App\Service;

use App\Domain\JournalFeed;
use App\Domain\JournalPage;
use App\Domain\JournalQuery;
use App\Domain\JournalSearchTextV1;
use App\Domain\ProjectCatalog;
use App\Domain\PublicText;
use Cake\Database\Connection;
use Cake\Database\StatementInterface;
use Cake\Datasource\ConnectionManager;
use Cake\Http\Exception\ServiceUnavailableException;
use InvalidArgumentException;
use Throwable;
use UnexpectedValueException;

/**
 * Read the merged journal without hydrating the entire database on a page view.
 * SQL ranks only identifiers/dates together with the small reviewed catalogue;
 * note bodies are fetched for the resulting page in the same read transaction.
 */
final readonly class JournalReadService
{
    private const string COLUMNS = 'id, title_cs, title_en, body_cs, body_en, category, source_url, project_slug, entry_type, published_at';
    private const string VISIBLE = "is_public = 1 AND id > 0 AND published_at >= '1000-01-01' AND REGEXP_LIKE(title_cs, :non_trim_title_cs, 'c') AND REGEXP_LIKE(title_en, :non_trim_title_en, 'c') AND REGEXP_LIKE(body_cs, :non_trim_body_cs, 'c') AND REGEXP_LIKE(body_en, :non_trim_body_en, 'c') AND REGEXP_LIKE(category, :non_trim_category, 'c') AND REGEXP_LIKE(CONCAT(title_cs, title_en, body_cs, body_en, category, source_url, project_slug, entry_type), :invalid_text_pattern, 'c') = 0 AND (CAST(source_url AS BINARY) = CAST('' AS BINARY) OR REGEXP_LIKE(source_url, :source_pattern, 'c')) AND ((CAST(project_slug AS BINARY) = CAST('' AS BINARY)) OR (CAST(project_slug AS BINARY) = CAST('open-source' AS BINARY)) OR CAST(project_slug AS BINARY) IN (%s)) AND CAST(entry_type AS BINARY) IN (CAST('note' AS BINARY), CAST('feature' AS BINARY), CAST('fix' AS BINARY), CAST('release' AS BINARY), CAST('decision' AS BINARY), CAST('research' AS BINARY))";

    /** Configure curated fallback and database availability. */
    public function __construct(private ProjectCatalog $catalog, private bool $databaseEnabled)
    {
    }

    /** Read one page and its matching counts from a consistent snapshot. */
    public function page(JournalQuery $query): JournalPage
    {
        $curated = $this->catalog->journal();
        $selected = array_values(array_filter($curated, $query->matches(...)));
        usort($selected, JournalQuery::newestFirst(...));
        $facets = self::facets($curated);
        if (!$this->databaseEnabled) {
            return self::curatedPage($selected, $query, $facets, false);
        }

        $db = null;
        $started = false;
        try {
            $db = self::connection();
            if (!$db->inTransaction()) {
                $db->execute('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
                $db->begin();
                $started = true;
            }
            // JournalQuery uses the same normalized byte substring as SQL's escaped binary LIKE.
            $databaseSelected = $selected;

            // Counts do not transfer the text of every database note.
            $databaseFacets = $facets;
            $facetParameters = $this->visibleParameters('facet');
            foreach (
                self::rows($db, 'SELECT YEAR(published_at) AS journal_year, project_slug, entry_type, COUNT(*) AS n
                FROM journal_entries WHERE ' . $this->visibleWhere('facet') . ' GROUP BY YEAR(published_at), project_slug, entry_type', $facetParameters) as $group
            ) {
                $year = self::number($group['journal_year'] ?? null);
                $count = self::number($group['n'] ?? null);
                $project = self::requiredString($group['project_slug'] ?? null);
                $type = self::requiredString($group['entry_type'] ?? null);
                self::addFacet($databaseFacets, $year, $project, $type, $count);
            }

            [$where, $parameters] = $this->filter($query);
            $counts = self::rows($db, 'SELECT COUNT(*) AS n FROM journal_entries WHERE ' . $where, $parameters);
            $total = count($databaseSelected) + self::number($counts[0]['n'] ?? null);
            $pages = max(1, (int)ceil($total / $query->size));
            $page = min($query->page, $pages);
            $offset = ($page - 1) * $query->size;
            [$entries, $incomplete] = $this->rankedEntries($db, $databaseSelected, $where, $parameters, $offset, $query->size);
            if ($started) {
                $db->commit();
                $started = false;
            }

            return self::result($entries, $page, $pages, $total, $databaseFacets, $incomplete);
        } catch (Throwable $error) {
            error_log('Journal archive unavailable: ' . get_class($error));
            self::rollbackOwnedReadTransaction($db, $started);

            return self::curatedPage($selected, $query, $facets, true);
        }
    }

    /**
     * Read only the bounded latest entries needed by RSS and the overview.
     * Full-archive counts and facets are deliberately not computed.
     *
     * @return array{entries:list<array<string,mixed>>,incomplete:bool}
     */
    public function recent(int $limit): array
    {
        $query = new JournalQuery(size: $limit);
        $selected = $this->catalog->journal();
        usort($selected, JournalQuery::newestFirst(...));
        $fallback = array_slice($selected, 0, $limit);
        if (!$this->databaseEnabled) {
            return ['entries' => $fallback, 'incomplete' => false];
        }

        $db = null;
        $started = false;
        try {
            $db = self::connection();
            if (!$db->inTransaction()) {
                $db->execute('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
                $db->begin();
                $started = true;
            }
            [$where, $parameters] = $this->filter($query);
            [$entries, $incomplete] = $this->rankedEntries($db, $selected, $where, $parameters, 0, $limit);
            if ($started) {
                $db->commit();
                $started = false;
            }

            return ['entries' => $entries, 'incomplete' => $incomplete];
        } catch (Throwable $error) {
            error_log('Journal recent entries unavailable: ' . get_class($error));
            self::rollbackOwnedReadTransaction($db, $started);

            return ['entries' => $fallback, 'incomplete' => true];
        }
    }

    /**
     * Share the exact ordered identifier and payload reads across archive and recent views.
     *
     * @param list<array<string,mixed>> $selected
     * @param array<string,int|string> $parameters
     * @return array{list<array<string,mixed>>,bool}
     */
    private function rankedEntries(
        Connection $db,
        array $selected,
        string $where,
        array $parameters,
        int $offset,
        int $size,
    ): array {
        $curatedById = [];
        foreach ($selected as $entry) {
            $key = JournalFeed::entryId($entry);
            $curatedById[$key] = $entry;
        }
        $parts = ["SELECT CONCAT('entry-db-', id) AS entry_key, published_at, id AS db_id FROM journal_entries WHERE " . $where];
        // The curated rows already use the same UTC date / binary ID order
        // as SQL. Rows beyond the page end cannot enter the merged page,
        // regardless of database rows interleaved ahead of them.
        $curatedPrefix = array_slice($selected, 0, min(count($selected), $offset + $size));
        foreach ($curatedPrefix as $index => $entry) {
            $parameters['curated_key_' . $index] = JournalFeed::entryId($entry);
            $parameters['curated_date_' . $index] = gmdate(
                'Y-m-d H:i:s',
                JournalFeed::parseUtcTimestamp(JournalQuery::text($entry, 'published_at')),
            );
            $parts[] = 'SELECT :curated_key_' . $index . ', CAST(:curated_date_' . $index . ' AS DATETIME), NULL';
        }
        $ordered = self::rows($db, 'SELECT entry_key, published_at, db_id FROM (' . implode(' UNION ALL ', $parts) . ') AS archive
            ORDER BY published_at DESC, CAST(entry_key AS BINARY) DESC LIMIT ' . $size . ' OFFSET ' . $offset, $parameters);
        $ids = [];
        foreach ($ordered as $keyRow) {
            $id = $keyRow['db_id'] ?? null;
            if ($id !== null) {
                $ids[] = self::number($id);
            }
        }
        $databaseById = [];
        $incomplete = false;
        if ($ids !== []) {
            $bindings = [];
            $placeholders = [];
            foreach ($ids as $index => $id) {
                $name = 'note_' . $index;
                $bindings[$name] = $id;
                $placeholders[] = ':' . $name;
            }
            $payload = self::rows($db, 'SELECT ' . self::COLUMNS . ' FROM journal_entries WHERE is_public = 1 AND id IN ('
                . implode(',', $placeholders) . ')', $bindings);
            foreach ($payload as $row) {
                try {
                    $entry = $this->publicRecord($row);
                    $databaseById[JournalFeed::entryId($entry)] = $entry;
                } catch (InvalidArgumentException | UnexpectedValueException $error) {
                    $incomplete = true;
                    error_log('Invalid journal row omitted: ' . get_class($error));
                }
            }
        }
        $entries = [];
        foreach ($ordered as $keyRow) {
            $key = self::requiredString($keyRow['entry_key'] ?? null);
            $entry = ($keyRow['db_id'] ?? null) !== null
                ? ($databaseById[$key] ?? null)
                : ($curatedById[$key] ?? null);
            if ($entry === null) {
                $incomplete = true;
                continue;
            }
            $entries[] = $entry;
        }

        return [$entries, $incomplete];
    }

    /** Read a single public database note by primary key, not by scanning history.
     *
     * @return array<string,mixed>|null
     */
    public function detail(int $id): ?array
    {
        if (!$this->databaseEnabled || $id < 1) {
            return null;
        }
        try {
            $rows = self::rows(self::connection(), 'SELECT ' . self::COLUMNS . ' FROM journal_entries WHERE is_public = 1 AND id = :id', ['id' => $id]);
            if ($rows === []) {
                return null;
            }

            return $this->publicRecord($rows[0]);
        } catch (InvalidArgumentException | UnexpectedValueException $error) {
            error_log('Invalid journal detail omitted: ' . get_class($error));

            return null;
        } catch (Throwable $error) {
            error_log('Journal detail unavailable: ' . get_class($error));
        }
        throw new ServiceUnavailableException('Editorial journal temporarily unavailable');
    }

    /** All validated note bodies, used by full catalogue and offline verification callers.
     *
     * @return list<array<string,mixed>>
     */
    public function all(): array
    {
        $result = $this->catalog->journal();
        if ($this->databaseEnabled) {
            try {
                foreach (self::rows(self::connection(), 'SELECT ' . self::COLUMNS . ' FROM journal_entries WHERE is_public = 1') as $row) {
                    try {
                        $result[] = $this->publicRecord($row);
                    } catch (InvalidArgumentException | UnexpectedValueException $error) {
                        error_log('Invalid journal row omitted: ' . get_class($error));
                    }
                }
            } catch (Throwable $error) {
                error_log('Journal database unavailable: ' . get_class($error));
            }
        }
        usort($result, JournalQuery::newestFirst(...));

        return $result;
    }

    /**
     * Sitemap needs only public entry identities and dates, not retained note bodies.
     * Keep the same publication validation and ordering as all().
     *
     * @return array{entries:list<array{entry_id:string,published_at:string}>,incomplete:bool}
     */
    public function sitemapEntries(): array
    {
        $result = array_map(self::sitemapMetadata(...), $this->catalog->journal());
        $incomplete = false;
        if ($this->databaseEnabled) {
            try {
                $statement = self::connection()->execute('SELECT ' . self::COLUMNS . ' FROM journal_entries WHERE is_public = 1');
                try {
                    // Do not publish a partial database stream when reading fails.
                    $database = $this->databaseSitemapMetadata(self::statementRows($statement));
                } finally {
                    $statement->closeCursor();
                }
                $result = array_merge($result, $database);
            } catch (Throwable $error) {
                error_log('Journal database unavailable: ' . get_class($error));
                $incomplete = true;
            }
        }
        usort($result, static fn(array $a, array $b): int => ($b['timestamp'] <=> $a['timestamp'])
            ?: strcmp($b['entry_id'], $a['entry_id']));

        return [
            'entries' => array_map(static fn(array $row): array => [
                'entry_id' => $row['entry_id'],
                'published_at' => $row['published_at'],
            ], $result),
            'incomplete' => $incomplete,
        ];
    }

    /** @return \Generator<int,mixed,void,void> */
    private static function statementRows(StatementInterface $statement): \Generator
    {
        while (($row = $statement->fetch('assoc')) !== false) {
            yield $row;
        }
        if ($statement->errorCode() !== '00000') {
            throw new UnexpectedValueException('Journal database stream did not complete');
        }
    }

    /**
     * @param iterable<mixed> $rows
     * @return list<array{entry_id:string,published_at:string,timestamp:int}>
     */
    private function databaseSitemapMetadata(iterable $rows): array
    {
        $result = [];
        foreach ($rows as $row) {
            if (!is_array($row) || array_is_list($row)) {
                throw new UnexpectedValueException('Invalid journal database row');
            }
            /** @var array<string,mixed> $row */
            try {
                $result[] = self::sitemapMetadata($this->publicRecord($row));
            } catch (InvalidArgumentException | UnexpectedValueException $error) {
                error_log('Invalid journal row omitted: ' . get_class($error));
            }
        }

        return $result;
    }

    /**
     * @param array<string,mixed> $entry
     * @return array{entry_id:string,published_at:string,timestamp:int}
     */
    private static function sitemapMetadata(array $entry): array
    {
        $publishedAt = JournalQuery::text($entry, 'published_at');

        return [
            'entry_id' => JournalFeed::entryId($entry),
            'published_at' => $publishedAt,
            'timestamp' => JournalFeed::parseUtcTimestamp($publishedAt),
        ];
    }

    /** @return array{string,array<string,int|string>} */
    private function filter(JournalQuery $query): array
    {
        $where = $this->visibleWhere('filter');
        $parameters = $this->visibleParameters('filter');
        if ($query->year !== 'all') {
            // The archive excludes pre-1000 dates. Use the existing
            // (is_public, published_at) index for valid calendar years.
            if ((int)$query->year < 1000) {
                $where .= ' AND 0 = 1';
            } else {
                $where .= ' AND published_at BETWEEN :year_start AND :year_end';
                $parameters['year_start'] = $query->year . '-01-01 00:00:00';
                $parameters['year_end'] = $query->year . '-12-31 23:59:59';
            }
        }
        if ($query->project !== 'all') {
            $where .= ' AND CAST(project_slug AS BINARY) = CAST(:project AS BINARY)';
            $parameters['project'] = $query->project;
        }
        if ($query->type !== 'all') {
            $where .= ' AND CAST(entry_type AS BINARY) = CAST(:entry_type AS BINARY)';
            $parameters['entry_type'] = $query->type;
        }
        if ($query->search !== '') {
            // The persisted NFD/lowercase field matches JournalQuery's exact semantics.
            $where .= " AND CAST(search_text AS BINARY) LIKE CAST(:needle AS BINARY) ESCAPE '!'";
            $parameters['needle'] = '%' . strtr(JournalSearchTextV1::normalize($query->search), ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        }

        return [$where, $parameters];
    }

    /** Build the SQL predicate equivalent of the publication metadata checks. */
    private function visibleWhere(string $prefix): string
    {
        $projectParameters = array_map(static fn(int $index): string => 'CAST(:' . $prefix . '_project_' . $index . ' AS BINARY)', array_keys($this->catalog->projects()));

        $where = sprintf(self::VISIBLE, $projectParameters === [] ? 'NULL' : implode(', ', $projectParameters));

        return str_replace(
            [':source_pattern', ':invalid_text_pattern', ':non_trim_title_cs', ':non_trim_title_en', ':non_trim_body_cs', ':non_trim_body_en', ':non_trim_category'],
            [':' . $prefix . '_source_pattern', ':' . $prefix . '_invalid_text_pattern', ':' . $prefix . '_non_trim_title_cs', ':' . $prefix . '_non_trim_title_en', ':' . $prefix . '_non_trim_body_cs', ':' . $prefix . '_non_trim_body_en', ':' . $prefix . '_non_trim_category'],
            $where,
        );
    }

    /** @return array<string,string> */
    private function visibleParameters(string $prefix): array
    {
        $parameters = [
            $prefix . '_source_pattern' => '^(https://github\\.com/[A-Za-z0-9-]+/[A-Za-z0-9_.-]+(/[A-Za-z0-9_./%-]+)?|/projects/[a-z0-9-]+)$',
            $prefix . '_invalid_text_pattern' => '[\\x{0000}-\\x{0008}\\x{000B}\\x{000C}\\x{000E}-\\x{001F}\\x{FFFE}\\x{FFFF}]',
            $prefix . '_non_trim_title_cs' => '[^ \\t\\n\\r]',
            $prefix . '_non_trim_title_en' => '[^ \\t\\n\\r]',
            $prefix . '_non_trim_body_cs' => '[^ \\t\\n\\r]',
            $prefix . '_non_trim_body_en' => '[^ \\t\\n\\r]',
            $prefix . '_non_trim_category' => '[^ \\t\\n\\r]',
        ];
        foreach ($this->catalog->projects() as $index => $project) {
            $parameters[$prefix . '_project_' . $index] = $project->slug;
        }

        return $parameters;
    }

    /** @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    private function publicRecord(array $row): array
    {
        $id = self::number($row['id'] ?? null);
        if ($id < 1) {
            throw new UnexpectedValueException('Invalid journal identifier');
        }
        $record = ['id' => $id];
        foreach (['title_cs', 'title_en', 'body_cs', 'body_en', 'category', 'published_at'] as $field) {
            $text = self::requiredString($row[$field] ?? null);
            if (trim($text) === '') {
                throw new UnexpectedValueException('Empty journal field');
            }
            $record[$field] = $text;
        }
        JournalFeed::parseUtcTimestamp(self::requiredString($row['published_at'] ?? null));
        $source = self::requiredString($row['source_url'] ?? null);
        $project = self::requiredString($row['project_slug'] ?? null);
        $type = self::requiredString($row['entry_type'] ?? null);
        if (
            ($source !== '' && !JournalFeed::isSourceUrl($source)) ||
            ($project !== '' && $project !== 'open-source' && $this->catalog->find($project) === null) ||
            !in_array($type, JournalQuery::TYPES, true)
        ) {
            throw new UnexpectedValueException('Invalid journal publication metadata');
        }

        return $record + ['source_url' => $source, 'project' => $project, 'type' => $type];
    }

    /** @param list<array<string,mixed>> $entries
     * @return array{all:int,years:array<int,int>,projects:array<string,int>,types:array<string,int>}
     */
    private static function facets(array $entries): array
    {
        $facets = ['all' => 0, 'years' => [], 'projects' => [], 'types' => []];
        foreach ($entries as $entry) {
            $year = (int)gmdate('Y', JournalFeed::parseUtcTimestamp(JournalQuery::text($entry, 'published_at')));
            self::addFacet($facets, $year, JournalQuery::text($entry, 'project'), JournalQuery::entryType($entry), 1);
        }

        return $facets;
    }

    /** @param array{all:int,years:array<int,int>,projects:array<string,int>,types:array<string,int>} $facets */
    private static function addFacet(array &$facets, int $year, string $project, string $type, int $count): void
    {
        $facets['all'] += $count;
        $facets['years'][$year] = ($facets['years'][$year] ?? 0) + $count;
        if ($project !== '') {
            $facets['projects'][$project] = ($facets['projects'][$project] ?? 0) + $count;
        }
        if (in_array($type, JournalQuery::TYPES, true)) {
            $facets['types'][$type] = ($facets['types'][$type] ?? 0) + $count;
        }
    }

    /** @param list<array<string,mixed>> $selected
     * @param array{all:int,years:array<int,int>,projects:array<string,int>,types:array<string,int>} $facets
     */
    private static function curatedPage(array $selected, JournalQuery $query, array $facets, bool $incomplete): JournalPage
    {
        $total = count($selected);
        $pages = max(1, (int)ceil($total / $query->size));
        $page = min($query->page, $pages);

        return self::result(array_slice($selected, ($page - 1) * $query->size, $query->size), $page, $pages, $total, $facets, $incomplete);
    }

    /** @param list<array<string,mixed>> $entries
     * @param array{all:int,years:array<int,int>,projects:array<string,int>,types:array<string,int>} $facets
     */
    private static function result(array $entries, int $page, int $pages, int $total, array $facets, bool $incomplete): JournalPage
    {
        krsort($facets['years'], SORT_NUMERIC);
        ksort($facets['projects']);
        ksort($facets['types']);

        return new JournalPage($entries, $page, $pages, $total, $facets['all'], $facets['years'], $facets['projects'], $facets['types'], $incomplete);
    }

    /** A failed cleanup must not hide the curated fallback or touch a caller's transaction. */
    private static function rollbackOwnedReadTransaction(?Connection $db, bool $started): void
    {
        if (!$started || !$db instanceof Connection) {
            return;
        }
        try {
            if ($db->inTransaction()) {
                $db->rollback();
            }
        } catch (Throwable $cleanupError) {
            error_log('Journal read transaction cleanup unavailable: ' . get_class($cleanupError));
        }
    }

    /** Get the configured database connection. */
    private static function connection(): Connection
    {
        $db = ConnectionManager::get('default');
        if (!$db instanceof Connection) {
            throw new ServiceUnavailableException('Unsupported editorial database');
        }

        return $db;
    }

    /** @param array<string,int|string> $parameters
     * @return list<array<string,mixed>>
     */
    private static function rows(Connection $db, string $sql, array $parameters = []): array
    {
        $rows = [];
        foreach ($db->execute($sql, $parameters)->fetchAll('assoc') as $row) {
            if (!is_array($row) || array_is_list($row)) {
                throw new UnexpectedValueException('Invalid journal database row');
            }
            /** @var array<string,mixed> $row */
            $rows[] = $row;
        }

        return $rows;
    }

    /** Parse a nonnegative integer returned by MySQL. */
    private static function number(mixed $value): int
    {
        if (is_int($value) && $value >= 0) {
            return $value;
        }
        if (is_string($value) && ctype_digit($value)) {
            return (int)$value;
        }

        throw new UnexpectedValueException('Invalid journal database integer');
    }

    /** Validate text returned by MySQL for public rendering. */
    private static function requiredString(mixed $value): string
    {
        if (!is_string($value)) {
            throw new UnexpectedValueException('Invalid journal database text');
        }
        PublicText::assertRenderable($value);

        return $value;
    }
}
