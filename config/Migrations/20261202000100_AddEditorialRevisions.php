<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * An old override has no trustworthy source revision. Keep its text intact,
 * but require explicit review before it can override the current catalogue.
 */
final class AddEditorialRevisions extends BaseMigration
{
    public function up(): void
    {
        $this->table('project_overrides')
            ->addColumn('base_revision', 'string', ['limit' => 64, 'default' => ''])
            ->addColumn('revision', 'integer', ['signed' => false, 'default' => 1])
            ->update();
        $this->table('journal_entries')
            ->addColumn('project_slug', 'string', ['limit' => 80, 'default' => ''])
            ->addColumn('entry_type', 'string', ['limit' => 20, 'default' => 'note'])
            ->addColumn('revision', 'integer', ['signed' => false, 'default' => 1])
            ->addColumn('first_published_at', 'datetime', ['null' => true])
            ->addColumn('created_at', 'datetime', ['null' => true])
            ->addColumn('updated_at', 'datetime', ['null' => true])
            ->addIndex(['project_slug', 'is_public', 'published_at'])
            ->update();

        // Preserve the known date of notes that have already been public.
        // Drafts that have never been published keep a null first-publication time.
        $this->execute("UPDATE journal_entries j SET first_published_at = published_at
            WHERE is_public = 1 OR EXISTS (
                SELECT 1 FROM editorial_audit a
                WHERE a.entity_type = 'journal' AND a.entity_key = CAST(j.id AS CHAR)
                    AND a.action IN ('publish', 'unpublish')
            )");
    }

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
