<?php
declare(strict_types=1);

namespace App\Service;

use App\Domain\JournalFeed;
use App\Domain\JournalPage;
use App\Domain\JournalQuery;
use App\Domain\ProjectCatalog;
use App\Domain\PublicText;
use Cake\Database\Connection;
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
    private const string VISIBLE = "is_public = 1 AND id > 0 AND published_at >= '1000-01-01' AND TRIM(title_cs) <> '' AND TRIM(title_en) <> '' AND TRIM(body_cs) <> '' AND TRIM(body_en) <> '' AND TRIM(category) <> ''";

    public function __construct(private ProjectCatalog $catalog, private bool $databaseEnabled)
    {
    }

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

            // Counts do not transfer the text of every database note.
            $databaseFacets = $facets;
            foreach (self::rows($db, 'SELECT YEAR(published_at) AS journal_year, project_slug, entry_type, COUNT(*) AS n
                FROM journal_entries WHERE ' . self::VISIBLE . ' GROUP BY YEAR(published_at), project_slug, entry_type') as $group) {
                $year = self::number($group['journal_year'] ?? null);
                $count = self::number($group['n'] ?? null);
                $project = self::requiredString($group['project_slug'] ?? null);
                $type = self::requiredString($group['entry_type'] ?? null);
                self::addFacet($databaseFacets, $year, $project, $type, $count);
            }

            [$where, $parameters] = self::filter($query);
            $counts = self::rows($db, 'SELECT COUNT(*) AS n FROM journal_entries WHERE ' . $where, $parameters);
            $total = count($selected) + self::number($counts[0]['n'] ?? null);
            $pages = max(1, (int)ceil($total / $query->size));
            $page = min($query->page, $pages);
            $offset = ($page - 1) * $query->size;

            $parts = ["SELECT CONCAT('entry-db-', id) AS entry_key, published_at, id AS db_id FROM journal_entries WHERE " . $where];
            $curatedById = [];
            foreach ($selected as $index => $entry) {
                $key = JournalFeed::entryId($entry);
                $curatedById[$key] = $entry;
                $parameters['curated_key_' . $index] = $key;
                $parameters['curated_date_' . $index] = gmdate(
                    'Y-m-d H:i:s',
                    JournalFeed::parseUtcTimestamp(JournalQuery::text($entry, 'published_at')),
                );
                $parts[] = 'SELECT :curated_key_' . $index . ', CAST(:curated_date_' . $index . ' AS DATETIME), NULL';
            }
            // Only trusted, computed integer limits and fixed SQL fragments
            // are interpolated. Every filter and curated value is bound.
            $ordered = self::rows(
                $db,
                'SELECT entry_key, db_id FROM (' . implode(' UNION ALL ', $parts) . ') AS archive
                    ORDER BY published_at DESC, BINARY entry_key DESC LIMIT ' . $query->size . ' OFFSET ' . $offset,
                $parameters,
            );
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
                $entry = $databaseById[$key] ?? $curatedById[$key] ?? null;
                if ($entry === null) {
                    $incomplete = true;
                    continue;
                }
                $entries[] = $entry;
            }
            if ($started) {
                $db->commit();
                $started = false;
            }

            return self::result($entries, $page, $pages, $total, $databaseFacets, $incomplete);
        } catch (Throwable $error) {
            error_log('Journal archive unavailable: ' . get_class($error));
            if ($started && $db instanceof Connection && $db->inTransaction()) {
                $db->rollback();
            }

            return self::curatedPage($selected, $query, $facets, true);
        }
    }

    /** Read a single public database note by primary key, not by scanning history.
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
            throw new ServiceUnavailableException('Editorial journal temporarily unavailable');
        }
    }

    /** All validated entries, used for sitemap generation and offline verification.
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

    /** @return array{string,array<string,int|string>} */
    private static function filter(JournalQuery $query): array
    {
        $where = self::VISIBLE;
        $parameters = [];
        if ($query->year !== 'all') {
            $where .= ' AND YEAR(published_at) = :year';
            $parameters['year'] = (int)$query->year;
        }
        if ($query->project !== 'all') {
            $where .= ' AND project_slug = :project';
            $parameters['project'] = $query->project;
        }
        if ($query->type !== 'all') {
            $where .= ' AND entry_type = :entry_type';
            $parameters['entry_type'] = $query->type;
        }
        if ($query->search !== '') {
            // LOCATE uses literal text: % and _ do not become wildcards.
            $where .= " AND LOCATE(CONVERT(:needle USING utf8mb4) COLLATE utf8mb4_unicode_ci,
                CONVERT(CONCAT_WS(' ', title_cs, title_en, body_cs, body_en, category, project_slug) USING utf8mb4) COLLATE utf8mb4_unicode_ci) > 0";
            $parameters['needle'] = $query->search;
        }

        return [$where, $parameters];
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

    private static function requiredString(mixed $value): string
    {
        if (!is_string($value)) {
            throw new UnexpectedValueException('Invalid journal database text');
        }
        PublicText::assertRenderable($value);

        return $value;
    }
}
