<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * An old override has no trustworthy source revision. Keep its text intact,
 * but require explicit review before it can override the current catalogue.
 */
final class AddEditorialRevisions extends BaseMigration
{
    /** Backfill revision metadata without discarding existing editorial text. */
    public function up(): void
    {
        $overrides = $this->table('project_overrides');
        if (!$overrides->hasColumn('base_revision')) {
            $overrides->addColumn('base_revision', 'string', ['limit' => 64, 'default' => '']);
        }
        if (!$overrides->hasColumn('revision')) {
            $overrides->addColumn('revision', 'integer', ['signed' => false, 'default' => 1]);
        }
        $overrides->update();

        $journal = $this->table('journal_entries');
        foreach (
            [
            'project_slug' => ['string', ['limit' => 80, 'default' => '']],
            'entry_type' => ['string', ['limit' => 20, 'default' => 'note']],
            'revision' => ['integer', ['signed' => false, 'default' => 1]],
            'first_published_at' => ['datetime', ['null' => true]],
            'created_at' => ['datetime', ['null' => true]],
            'updated_at' => ['datetime', ['null' => true]],
            ] as $column => [$type, $options]
        ) {
            if (!$journal->hasColumn($column)) {
                $journal->addColumn($column, $type, $options);
            }
        }
        if (!$journal->hasIndex(['project_slug', 'is_public', 'published_at'])) {
            $journal->addIndex(['project_slug', 'is_public', 'published_at']);
        }
        $journal->update();

        // An unaudited publication older than published_at cannot be reconstructed.
        // Prefer an earlier publication receipt when legacy republishing moved published_at forward.
        $this->execute("UPDATE journal_entries j
            LEFT JOIN (
                SELECT CAST(entity_key AS BINARY) AS entity_key,
                    MIN(CASE WHEN action = 'publish' THEN occurred_at END) AS first_publish_at,
                    SUM(action IN ('publish', 'unpublish')) AS publication_events
                FROM editorial_audit
                WHERE entity_type = 'journal'
                GROUP BY CAST(entity_key AS BINARY)
            ) a ON a.entity_key = CAST(CAST(j.id AS CHAR) AS BINARY)
            SET j.first_published_at = COALESCE(LEAST(a.first_publish_at, j.published_at), j.published_at)
            WHERE j.first_published_at IS NULL AND (j.is_public = 1 OR a.publication_events > 0)");
    }

    /** @inheritDoc */
    public function down(): void
    {
        $this->table('journal_entries')
            ->removeIndex(['project_slug', 'is_public', 'published_at'])
            ->removeColumn('project_slug')
            ->removeColumn('entry_type')
            ->removeColumn('revision')
            ->removeColumn('first_published_at')
            ->removeColumn('created_at')
            ->removeColumn('updated_at')
            ->update();
        $this->table('project_overrides')
            ->removeColumn('base_revision')
            ->removeColumn('revision')
            ->update();
    }
}
