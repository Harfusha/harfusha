<?php
declare(strict_types=1);

namespace App\Test\Unit;

use App\Test\Support\TemporaryTableAdapter;
use Cake\Console\ConsoleInput;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOutput;
use Cake\Database\Connection;
use Cake\Datasource\ConnectionManager;
use Cake\TestSuite\TestCase;
use Migrations\Migration\ManagerFactory;
use Migrations\MigrationInterface;
use RuntimeException;

final class AddEditorialRevisionsMigrationTest extends TestCase
{
    public function testUpgradeFromPreviousSchemaPreservesOverridesDraftsAndRetractedEntries(): void
    {
        $db = ConnectionManager::get('test');
        if (!$db instanceof Connection) {
            throw new RuntimeException('Expected disposable MySQL test connection');
        }

        $tables = ['editorial_audit', 'journal_entries', 'project_overrides'];
        try {
            $db->execute("CREATE TEMPORARY TABLE project_overrides (
                slug VARCHAR(80) PRIMARY KEY, summary_cs TEXT NOT NULL, summary_en TEXT NOT NULL,
                status VARCHAR(20) NOT NULL, updated_at DATETIME NULL,
                problem_cs TEXT NULL, problem_en TEXT NULL, solution_cs TEXT NULL, solution_en TEXT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $db->execute("CREATE TEMPORARY TABLE journal_entries (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                title_cs VARCHAR(240) NOT NULL, title_en VARCHAR(240) NOT NULL,
                body_cs TEXT NOT NULL, body_en TEXT NOT NULL, category VARCHAR(40) NOT NULL,
                source_url VARCHAR(255) NOT NULL DEFAULT '', is_public TINYINT(1) NOT NULL DEFAULT 1,
                published_at DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $db->execute("CREATE TEMPORARY TABLE editorial_audit (
                entity_type VARCHAR(32) COLLATE utf8mb4_general_ci NOT NULL,
                entity_key VARCHAR(100) COLLATE utf8mb4_bin NOT NULL,
                action VARCHAR(32) COLLATE utf8mb4_unicode_ci NOT NULL,
                content_digest VARCHAR(64) NOT NULL, occurred_at DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $db->execute("INSERT INTO project_overrides
                (slug, summary_cs, summary_en, status, updated_at, problem_cs, problem_en, solution_cs, solution_en)
                VALUES ('legacy-project', 'Původní přehled', 'Original summary', 'published',
                    '2026-01-02 03:04:05', 'Původní problém', 'Original problem',
                    'Původní řešení', 'Original solution')");
            $db->execute("INSERT INTO journal_entries
                (id, title_cs, title_en, body_cs, body_en, category, source_url, is_public, published_at)
                VALUES
                    (1, 'Veřejný', 'Public', 'Původní text', 'Original body', 'news', '', 1, '2026-01-03 04:05:06'),
                    (2, 'Koncept', 'Draft', 'Koncept textu', 'Draft body', 'news', '', 0, '2026-02-04 05:06:07'),
                    (3, 'Stažený', 'Retracted', 'Stažený text', 'Retracted body', 'news', '', 0, '2026-03-05 06:07:08'),
                    (4, 'Znovu stažený', 'Republished then retracted', 'Text', 'Republished body', 'news', '', 0,
                        '2026-04-05 06:07:08'),
                    (5, 'Importovaný', 'Imported publication', 'Text', 'Imported body', 'news', '', 1,
                        '2026-01-01 01:02:03')");
            $db->execute("INSERT INTO editorial_audit
                (entity_type, entity_key, action, content_digest, occurred_at)
                VALUES ('journal', '3', 'publish', 'first-digest', '2026-03-05 06:07:08'),
                    ('journal', '3', 'unpublish', 'second-digest', '2026-03-06 07:08:09'),
                    ('journal', '4', 'publish', 'first-publish', '2026-02-01 01:02:03'),
                    ('journal', '4', 'unpublish', 'first-unpublish', '2026-02-02 01:02:03'),
                    ('journal', '4', 'publish', 'republish', '2026-04-05 06:07:08'),
                    ('journal', '4', 'unpublish', 'retract-again', '2026-04-06 07:08:09'),
                    ('journal', '5', 'publish', 'imported-publish-audit', '2026-01-03 01:02:03')");

            $manager = (new ManagerFactory(['source' => 'Migrations', 'connection' => 'test']))
                ->createManager(new ConsoleIo(new ConsoleOutput(), new ConsoleOutput(), new ConsoleInput()));
            $migration = $manager->getMigrations()[20261202000100] ?? null;
            if (!$migration instanceof MigrationInterface) {
                throw new RuntimeException('Editorial revisions migration was not found');
            }
            $adapter = new TemporaryTableAdapter($manager->getEnvironment()->getAdapter());
            $manager->getEnvironment()->setAdapter($adapter);
            $manager->executeMigration($migration);
            $versionsAfterUpgrade = $adapter->getVersions();
            $db->execute("UPDATE journal_entries SET published_at = '2027-04-06 07:08:09' WHERE id = 3");
            $manager->executeMigration($migration);
            self::assertSame($versionsAfterUpgrade, $adapter->getVersions());

            $override = $db->execute("SELECT summary_cs, summary_en, problem_cs, problem_en, solution_cs, solution_en,
                    base_revision, CAST(revision AS CHAR) AS revision
                FROM project_overrides WHERE slug = 'legacy-project'")->fetch('assoc');
            self::assertSame([
                'summary_cs' => 'Původní přehled', 'summary_en' => 'Original summary',
                'problem_cs' => 'Původní problém', 'problem_en' => 'Original problem',
                'solution_cs' => 'Původní řešení', 'solution_en' => 'Original solution',
                'base_revision' => '', 'revision' => '1',
            ], $override);
            $entries = $db->execute("SELECT title_en, body_en, CAST(is_public AS CHAR) AS is_public,
                    published_at, project_slug, entry_type, CAST(revision AS CHAR) AS revision, first_published_at
                FROM journal_entries ORDER BY id")->fetchAll('assoc');
            self::assertSame([
                ['title_en' => 'Public', 'body_en' => 'Original body', 'is_public' => '1',
                    'published_at' => '2026-01-03 04:05:06', 'project_slug' => '', 'entry_type' => 'note',
                    'revision' => '1', 'first_published_at' => '2026-01-03 04:05:06'],
                ['title_en' => 'Draft', 'body_en' => 'Draft body', 'is_public' => '0',
                    'published_at' => '2026-02-04 05:06:07', 'project_slug' => '', 'entry_type' => 'note',
                    'revision' => '1', 'first_published_at' => null],
                ['title_en' => 'Retracted', 'body_en' => 'Retracted body', 'is_public' => '0',
                    'published_at' => '2027-04-06 07:08:09', 'project_slug' => '', 'entry_type' => 'note',
                    'revision' => '1', 'first_published_at' => '2026-03-05 06:07:08'],
                ['title_en' => 'Republished then retracted', 'body_en' => 'Republished body', 'is_public' => '0',
                    'published_at' => '2026-04-05 06:07:08', 'project_slug' => '', 'entry_type' => 'note',
                    'revision' => '1', 'first_published_at' => '2026-02-01 01:02:03'],
                ['title_en' => 'Imported publication', 'body_en' => 'Imported body', 'is_public' => '1',
                    'published_at' => '2026-01-01 01:02:03', 'project_slug' => '', 'entry_type' => 'note',
                    'revision' => '1', 'first_published_at' => '2026-01-01 01:02:03'],
            ], $entries);

            $manager->executeMigration($migration, MigrationInterface::DOWN);
            self::assertFalse($adapter->hasIndex('journal_entries', ['project_slug', 'is_public', 'published_at']));
            self::assertSame([], $db->execute("SHOW COLUMNS FROM journal_entries LIKE 'project_slug'")->fetchAll());
            self::assertSame([], $db->execute("SHOW COLUMNS FROM project_overrides LIKE 'revision'")->fetchAll());
            self::assertSame(['summary_en' => 'Original summary'], $db->execute(
                "SELECT summary_en FROM project_overrides WHERE slug = 'legacy-project'",
            )->fetch('assoc'));
            self::assertSame(['body_en' => 'Original body'], $db->execute(
                'SELECT body_en FROM journal_entries WHERE id = 1',
            )->fetch('assoc'));

            $manager->executeMigration($migration);
            $recoveredDates = $db->execute(
                'SELECT title_en, first_published_at FROM journal_entries ORDER BY id',
            )->fetchAll('assoc');
            self::assertSame([
                ['title_en' => 'Public', 'first_published_at' => '2026-01-03 04:05:06'],
                ['title_en' => 'Draft', 'first_published_at' => null],
                ['title_en' => 'Retracted', 'first_published_at' => '2026-03-05 06:07:08'],
                ['title_en' => 'Republished then retracted', 'first_published_at' => '2026-02-01 01:02:03'],
                ['title_en' => 'Imported publication', 'first_published_at' => '2026-01-01 01:02:03'],
            ], $recoveredDates);
        } finally {
            foreach ($tables as $table) {
                $db->execute('DROP TEMPORARY TABLE IF EXISTS `' . $table . '`');
            }
        }
    }

    public function testRerunAfterPartialDdlPreservesTextAndPublicationDatesAcrossCollations(): void
    {
        $db = ConnectionManager::get('test');
        if (!$db instanceof Connection) {
            throw new RuntimeException('Expected disposable MySQL test connection');
        }

        $tables = ['editorial_audit', 'journal_entries', 'project_overrides'];
        try {
            $db->execute("CREATE TEMPORARY TABLE project_overrides (
                slug VARCHAR(80) PRIMARY KEY, summary_cs TEXT NOT NULL, summary_en TEXT NOT NULL,
                status VARCHAR(20) NOT NULL, updated_at DATETIME NULL,
                base_revision VARCHAR(64) NOT NULL DEFAULT ''
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $db->execute("CREATE TEMPORARY TABLE journal_entries (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                title_cs VARCHAR(240) NOT NULL, title_en VARCHAR(240) NOT NULL,
                body_cs TEXT NOT NULL, body_en TEXT NOT NULL, category VARCHAR(40) NOT NULL,
                source_url VARCHAR(255) NOT NULL DEFAULT '', is_public TINYINT(1) NOT NULL DEFAULT 1,
                published_at DATETIME NOT NULL, project_slug VARCHAR(80) NOT NULL DEFAULT '',
                first_published_at DATETIME NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $db->execute("CREATE TEMPORARY TABLE editorial_audit (
                entity_type VARCHAR(32) COLLATE utf8mb4_general_ci NOT NULL,
                entity_key VARCHAR(100) COLLATE utf8mb4_bin NOT NULL,
                action VARCHAR(32) COLLATE utf8mb4_unicode_ci NOT NULL,
                content_digest VARCHAR(64) NOT NULL, occurred_at DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $db->execute("INSERT INTO project_overrides (slug, summary_cs, summary_en, status)
                VALUES ('keep-me', 'Český text', 'English text', 'published')");
            $db->execute("INSERT INTO journal_entries
                (title_cs, title_en, body_cs, body_en, category, source_url, is_public, published_at)
                VALUES ('Veřejná', 'Public', 'Text', 'Text', 'news', '', 1, '2026-01-03 04:05:06'),
                    ('Skrytá', 'Hidden', 'Text', 'Text', 'news', '', 0, '2026-02-04 05:06:07')");
            $hidden = $db->execute("SELECT id FROM journal_entries WHERE title_en = 'Hidden'")->fetch('assoc');
            if (!is_array($hidden) || !isset($hidden['id']) || !is_numeric($hidden['id'])) {
                throw new RuntimeException('Could not read the journal fixture ID');
            }
            $db->execute("INSERT INTO editorial_audit
                (entity_type, entity_key, action, content_digest, occurred_at)
                VALUES ('journal', :id, 'unpublish', 'digest', '2026-02-04 06:00:00')", [
                'id' => (string)$hidden['id'],
            ]);
            $db->execute("UPDATE journal_entries SET first_published_at = '2025-12-01 01:02:03'
                WHERE title_en = 'Public'");

            $manager = (new ManagerFactory(['source' => 'Migrations', 'connection' => 'test']))
                ->createManager(new ConsoleIo(new ConsoleOutput(), new ConsoleOutput(), new ConsoleInput()));
            $migration = $manager->getMigrations()[20261202000100] ?? null;
            if (!$migration instanceof MigrationInterface) {
                throw new RuntimeException('Editorial revisions migration was not found');
            }
            $adapter = new TemporaryTableAdapter($manager->getEnvironment()->getAdapter());
            $manager->getEnvironment()->setAdapter($adapter);
            $dbSession = $db->execute('SELECT CONNECTION_ID() AS id')->fetch('assoc');
            $migrationSession = $adapter->fetchRow('SELECT CONNECTION_ID() AS id');
            if (
                !is_array($dbSession) || !is_numeric($dbSession['id'] ?? null)
                || !is_array($migrationSession) || !is_numeric($migrationSession['id'] ?? null)
            ) {
                throw new RuntimeException('Could not verify the migration connection session');
            }
            self::assertSame((string)$dbSession['id'], (string)$migrationSession['id']);
            $versionsBefore = $adapter->getVersions();
            $manager->executeMigration($migration);
            $manager->executeMigration($migration);
            self::assertSame($versionsBefore, $adapter->getVersions());

            $override = $db->execute("SELECT summary_cs, summary_en FROM project_overrides WHERE slug = 'keep-me'")
                ->fetch('assoc');
            self::assertSame(['summary_cs' => 'Český text', 'summary_en' => 'English text'], $override);
            $dates = $db->execute('SELECT title_en, first_published_at FROM journal_entries ORDER BY id')
                ->fetchAll('assoc');
            self::assertSame([
                ['title_en' => 'Public', 'first_published_at' => '2025-12-01 01:02:03'],
                ['title_en' => 'Hidden', 'first_published_at' => '2026-02-04 05:06:07'],
            ], $dates);
            $indexExists = $adapter->hasIndex('journal_entries', ['project_slug', 'is_public', 'published_at']);
            self::assertTrue($indexExists);
        } finally {
            foreach ($tables as $table) {
                $db->execute('DROP TEMPORARY TABLE IF EXISTS `' . $table . '`');
            }
        }
    }
}
