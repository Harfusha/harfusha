<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * An old override has no trustworthy source revision. Keep its text intact,
 * but require explicit review before it can override the current catalogue.
 */
final class AddEditorialRevisions extends BaseMigration
{
    public function change(): void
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
    }
}
