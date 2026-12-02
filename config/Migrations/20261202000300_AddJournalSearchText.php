<?php
declare(strict_types=1);

use App\Domain\JournalSearchTextV1;
use Migrations\BaseMigration;

/** Persist normalized journal text so SQL can search and page without body hydration. */
final class AddJournalSearchText extends BaseMigration
{
    private const int BATCH_SIZE = 200;

    /** Add and backfill the versioned journal search field before new writers deploy. */
    public function up(): void
    {
        $this->acquireEditorialLock();
        try {
            $column = $this->searchColumn();
            if ($column === false) {
                $this->execute('ALTER TABLE journal_entries ADD COLUMN search_text MEDIUMTEXT
                    CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NULL');
            } else {
                if (
                    !is_string($column['Type'] ?? null) || strtolower($column['Type']) !== 'mediumtext'
                    || ($column['Collation'] ?? null) !== 'utf8mb4_bin'
                    || !in_array($column['Null'] ?? null, ['YES', 'NO'], true)
                ) {
                    throw new RuntimeException('Journal search column has an incompatible schema');
                }
            }

            $this->backfill();
            $remaining = $this->fetchRow('SELECT COUNT(*) AS remaining FROM journal_entries WHERE search_text IS NULL');
            if (!is_array($remaining) || !in_array($remaining['remaining'] ?? null, [0, '0'], true)) {
                throw new RuntimeException('Journal search backfill is incomplete');
            }
            $this->execute('ALTER TABLE journal_entries MODIFY COLUMN search_text MEDIUMTEXT
                CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL');
        } finally {
            $this->releaseEditorialLock();
        }
    }

    /** Remove the persisted search field. */
    public function down(): void
    {
        if ($this->hasSearchColumn()) {
            $this->execute('ALTER TABLE journal_entries DROP COLUMN search_text');
        }
    }

    /** Backfill null rows in bounded batches; invalid UTF-8 aborts the migration. */
    private function backfill(): void
    {
        while (true) {
            $rows = $this->fetchAll('SELECT id, title_cs, title_en, body_cs, body_en, category, project_slug
                FROM journal_entries WHERE search_text IS NULL ORDER BY id LIMIT ' . self::BATCH_SIZE);
            if ($rows === []) {
                return;
            }
            foreach ($rows as $row) {
                if (!is_array($row)) {
                    throw new RuntimeException('Journal search backfill returned an invalid row');
                }
                $id = $row['id'] ?? null;
                if (is_int($id)) {
                    $numericId = $id;
                } elseif (is_string($id) && ctype_digit($id)) {
                    $numericId = (int)$id;
                } else {
                    throw new RuntimeException('Journal search backfill returned an invalid identifier');
                }
                $sourceFields = [];
                $parameters = [];
                foreach (['title_cs', 'title_en', 'body_cs', 'body_en', 'category', 'project_slug'] as $field) {
                    if (!is_string($row[$field] ?? null)) {
                        throw new RuntimeException('Journal search backfill found invalid source text');
                    }
                    $sourceFields[$field] = $row[$field];
                    $parameters['old_' . $field] = $row[$field];
                }
                $parameters = ['search_text' => JournalSearchTextV1::fromRecord($sourceFields), 'id' => $numericId] + $parameters;
                $updated = $this->execute('UPDATE journal_entries SET search_text = :search_text
                    WHERE id = :id AND search_text IS NULL
                    AND CAST(title_cs AS BINARY) = CAST(:old_title_cs AS BINARY)
                    AND CAST(title_en AS BINARY) = CAST(:old_title_en AS BINARY)
                    AND CAST(body_cs AS BINARY) = CAST(:old_body_cs AS BINARY)
                    AND CAST(body_en AS BINARY) = CAST(:old_body_en AS BINARY)
                    AND CAST(category AS BINARY) = CAST(:old_category AS BINARY)
                    AND CAST(project_slug AS BINARY) = CAST(:old_project_slug AS BINARY)', $parameters);
                if ($updated !== 1) {
                    throw new RuntimeException('Journal row changed during search backfill; stop writers and retry');
                }
            }
        }
    }

    /** Detect a partially applied DDL step before attempting it again. */
    private function hasSearchColumn(): bool
    {
        return $this->searchColumn() !== false;
    }

    /** Return exact search-column metadata; LIKE underscores are not identifiers. */

    /** @return array<string,mixed>|false */
    private function searchColumn(): array|false
    {
        foreach ($this->fetchAll('SHOW FULL COLUMNS FROM journal_entries') as $column) {
            if (is_array($column) && ($column['Field'] ?? null) === 'search_text') {
                return [
                    'Field' => $column['Field'],
                    'Type' => $column['Type'] ?? null,
                    'Collation' => $column['Collation'] ?? null,
                    'Null' => $column['Null'] ?? null,
                ];
            }
        }

        return false;
    }

    /** Serialize migration backfill with editorial create/update operations. */
    private function acquireEditorialLock(): void
    {
        $lock = $this->fetchRow("SELECT GET_LOCK(SHA2(CONCAT(DATABASE(), ':harfusha:editorial'), 256), 5) AS acquired");
        if (!is_array($lock) || !in_array($lock['acquired'] ?? null, [1, '1'], true)) {
            throw new RuntimeException('Editorial storage is busy; stop writers and retry migration');
        }
    }

    /** Release the connection-scoped editorial lock after success or failure. */
    private function releaseEditorialLock(): void
    {
        $this->execute("SELECT RELEASE_LOCK(SHA2(CONCAT(DATABASE(), ':harfusha:editorial'), 256))");
    }
}
