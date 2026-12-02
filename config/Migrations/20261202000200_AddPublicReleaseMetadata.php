<?php
declare(strict_types=1);

use Migrations\BaseMigration;

final class AddPublicReleaseMetadata extends BaseMigration
{
    public function change(): void
    {
        $this->table('github_public_repos')
            ->addColumn('release_tag', 'string', ['limit' => 100, 'null' => true])
            ->addColumn('release_published_at', 'datetime', ['null' => true])
            ->addColumn('release_url', 'string', ['limit' => 512, 'null' => true])
            ->addColumn('release_checked_at', 'datetime', ['null' => true])
            ->update();
    }
}
