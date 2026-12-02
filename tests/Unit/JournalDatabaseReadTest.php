<?php
declare(strict_types=1);

namespace App\Test\Unit;

use App\Domain\ProjectCatalog;
use App\Service\ContentRepository;
use Cake\Database\Connection;
use Cake\Datasource\ConnectionManager;
use Cake\TestSuite\TestCase;
use RuntimeException;

/**
 * Test that malformed database notes are omitted without hiding valid public notes.
 */
final class JournalDatabaseReadTest extends TestCase
{
    public function testInvalidPersistedJournalRowDoesNotHideValidNotes(): void
    {
        $connection = ConnectionManager::get('default');
        if (!$connection instanceof Connection) {
            throw new RuntimeException('Test requires the disposable MySQL database');
        }
        // A temporary table isolates this corruption scenario from the
        // real, already migrated journal and every editorial HTTP test.
        $connection->execute('CREATE TEMPORARY TABLE journal_entries (
            id INT NOT NULL,
            title_cs VARCHAR(240) NOT NULL, title_en VARCHAR(240) NOT NULL,
            body_cs TEXT NOT NULL, body_en TEXT NOT NULL,
            category VARCHAR(40) NOT NULL, source_url VARCHAR(255) NOT NULL,
            is_public TINYINT(1) NOT NULL, published_at DATETIME NOT NULL,
            project_slug VARCHAR(80) NOT NULL DEFAULT \'\', entry_type VARCHAR(20) NOT NULL DEFAULT \'note\',
            revision INT UNSIGNED NOT NULL DEFAULT 1
        )');
        try {
            $connection->execute("INSERT INTO journal_entries
                (id,title_cs,title_en,body_cs,body_en,category,source_url,is_public,published_at)
                VALUES
                (42,'First','Partial good row','Text','Text','Testing','',1,'2026-11-15 16:00:00'),
                (0,'Second','Invalid database row','Text','Text','Testing','',1,'2026-11-15 15:00:00')");

            $notes = (new ContentRepository())->journal();
            $curated = (new ProjectCatalog(ROOT . '/data'))->journal();
            self::assertCount(count($curated) + 1, $notes);
            self::assertContains('Partial good row', array_column($notes, 'title_en'));
            self::assertNotContains('Invalid database row', array_column($notes, 'title_en'));
        } finally {
            $connection->execute('DROP TEMPORARY TABLE IF EXISTS journal_entries');
        }
    }
}
