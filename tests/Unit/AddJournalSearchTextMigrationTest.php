<?php
declare(strict_types=1);

namespace App\Test\Unit;

use App\Domain\JournalSearchTextV1;
use App\Test\Support\TemporaryTableAdapter;
use Cake\Console\ConsoleInput;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOutput;
use Cake\Database\Connection;
use Cake\Datasource\ConnectionManager;
use Cake\TestSuite\TestCase;
use InvalidArgumentException;
use Migrations\Migration\ManagerFactory;
use Migrations\MigrationInterface;
use RuntimeException;

final class AddJournalSearchTextMigrationTest extends TestCase
{
    public function testBackfillResumesAfterInvalidUtf8WithoutSkippingAnyRow(): void
    {
        $db = ConnectionManager::get('test');
        if (!$db instanceof Connection) {
            throw new RuntimeException('Expected disposable MySQL test connection');
        }
        try {
            $db->execute("CREATE TEMPORARY TABLE journal_entries (
                id INT UNSIGNED NOT NULL PRIMARY KEY,
                title_cs VARBINARY(240) NOT NULL, title_en VARCHAR(240) NOT NULL,
                body_cs TEXT NOT NULL, body_en TEXT NOT NULL, category VARCHAR(40) NOT NULL,
                project_slug VARCHAR(80) NOT NULL DEFAULT ''
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $db->execute("INSERT INTO journal_entries
                (id,title_cs,title_en,body_cs,body_en,category,project_slug)
                VALUES (1,'Žluťoučký','Composed','Tělo','Body','Research','harfusha-lab'),
                    (2,UNHEX('FF'),'Invalid UTF-8','Text','Body','Research','harfusha-lab')");

            $manager = (new ManagerFactory(['source' => 'Migrations', 'connection' => 'test']))
                ->createManager(new ConsoleIo(new ConsoleOutput(), new ConsoleOutput(), new ConsoleInput()));
            $migration = $manager->getMigrations()[20261202000300] ?? null;
            if (!$migration instanceof MigrationInterface) {
                throw new RuntimeException('Journal search migration was not found');
            }
            $adapter = new TemporaryTableAdapter($manager->getEnvironment()->getAdapter());
            $manager->getEnvironment()->setAdapter($adapter);

            try {
                $manager->executeMigration($migration);
                self::fail('Invalid UTF-8 row must stop the backfill');
            } catch (InvalidArgumentException) {
                // Earlier rows remain indexed; invalid row remains NULL for an explicit repair and retry.
            }
            $rows = $db->execute('SELECT id,search_text FROM journal_entries ORDER BY id')->fetchAll('assoc');
            $firstRow = $rows[0] ?? null;
            $secondRow = $rows[1] ?? null;
            self::assertIsArray($firstRow);
            self::assertIsArray($secondRow);
            self::assertSame(JournalSearchTextV1::fromRecord([
                'title_cs' => 'Žluťoučký', 'title_en' => 'Composed', 'body_cs' => 'Tělo',
                'body_en' => 'Body', 'category' => 'Research', 'project_slug' => 'harfusha-lab',
            ]), $firstRow['search_text'] ?? null);
            self::assertNull($secondRow['search_text'] ?? null);
            $lock = $db->execute("SELECT IS_FREE_LOCK(SHA2(CONCAT(DATABASE(), ':harfusha:editorial'), 256)) AS free")
                ->fetch('assoc');
            self::assertIsArray($lock);
            $lockFree = $lock['free'] ?? null;
            self::assertTrue($lockFree === 1 || $lockFree === '1');

            $db->execute("UPDATE journal_entries SET title_cs = 'Z\u{030C}lutou\u{030C}cky'
                WHERE id = 2");
            $manager->executeMigration($migration);
            $manager->executeMigration($migration);
            $rows = $db->execute('SELECT id,search_text FROM journal_entries ORDER BY id')->fetchAll('assoc');
            $secondRow = $rows[1] ?? null;
            self::assertIsArray($secondRow);
            self::assertSame(JournalSearchTextV1::fromRecord([
                'title_cs' => "Z\u{030C}lutou\u{030C}cky", 'title_en' => 'Invalid UTF-8',
                'body_cs' => 'Text', 'body_en' => 'Body', 'category' => 'Research',
                'project_slug' => 'harfusha-lab',
            ]), $secondRow['search_text'] ?? null);
            $column = self::searchColumn($db);
            self::assertSame('NO', $column['Null'] ?? null);

            $manager->executeMigration($migration, MigrationInterface::DOWN);
            self::assertFalse(self::hasSearchColumn($db));
            $manager->executeMigration($migration);
            $rows = $db->execute('SELECT id,search_text FROM journal_entries ORDER BY id')->fetchAll('assoc');
            $firstRow = $rows[0] ?? null;
            self::assertIsArray($firstRow);
            self::assertSame(JournalSearchTextV1::fromRecord([
                'title_cs' => 'Žluťoučký', 'title_en' => 'Composed', 'body_cs' => 'Tělo',
                'body_en' => 'Body', 'category' => 'Research', 'project_slug' => 'harfusha-lab',
            ]), $firstRow['search_text'] ?? null);
        } finally {
            $db->execute('DROP TEMPORARY TABLE IF EXISTS journal_entries');
        }
    }

    /** @return array<string,mixed> */
    private static function searchColumn(Connection $db): array
    {
        foreach ($db->execute('SHOW FULL COLUMNS FROM journal_entries')->fetchAll('assoc') as $column) {
            if (is_array($column) && ($column['Field'] ?? null) === 'search_text') {
                return [
                    'Field' => $column['Field'],
                    'Type' => $column['Type'] ?? null,
                    'Collation' => $column['Collation'] ?? null,
                    'Null' => $column['Null'] ?? null,
                ];
            }
        }

        throw new RuntimeException('Journal search column is missing');
    }

    private static function hasSearchColumn(Connection $db): bool
    {
        foreach ($db->execute('SHOW FULL COLUMNS FROM journal_entries')->fetchAll('assoc') as $column) {
            if (is_array($column) && ($column['Field'] ?? null) === 'search_text') {
                return true;
            }
        }

        return false;
    }
}
