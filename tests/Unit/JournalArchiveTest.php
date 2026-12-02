<?php
declare(strict_types=1);

namespace App\Test\Unit;

use App\Domain\JournalFeed;
use App\Domain\JournalQuery;
use App\Service\ContentRepository;
use Cake\Database\Connection;
use Cake\Datasource\ConnectionManager;
use Cake\TestSuite\TestCase;
use RuntimeException;

final class JournalArchiveTest extends TestCase
{
    public function testDatabaseAndCuratedNotesShareStablePaginationAndLiteralSearch(): void
    {
        $db = ConnectionManager::get('default');
        if (!$db instanceof Connection) {
            throw new RuntimeException('Expected disposable database');
        }
        $db->begin();
        try {
            $db->execute("DELETE FROM journal_entries");
            for ($i = 1; $i <= 65; $i++) {
                $db->execute('INSERT INTO journal_entries
                    (title_cs,title_en,body_cs,body_en,category,source_url,is_public,published_at,project_slug,entry_type)
                    VALUES (:title,:title_en,:body,:body_en,:category,:source,1,:date,:project,:type)', [
                    'title' => 'Žluťoučký test ' . $i,
                    'title_en' => 'Paging fixture ' . $i,
                    'body' => 'Literal 100% mark',
                    'body_en' => 'Literal 100% mark',
                    'category' => 'Test',
                    'source' => '',
                    'date' => '2026-12-01 12:00:00',
                    'project' => 'harfusha-lab',
                    'type' => 'fix',
                ]);
            }
            $db->execute("UPDATE journal_entries SET is_public = 0 WHERE title_en = 'Paging fixture 1'");
            $content = new ContentRepository();
            $first = $content->journalPage(new JournalQuery(project: 'harfusha-lab', search: '100%', type: 'fix', size: 20));
            $second = $content->journalPage(new JournalQuery(project: 'harfusha-lab', search: '100%', type: 'fix', page: 2, size: 20));
            $last = $content->journalPage(new JournalQuery(project: 'harfusha-lab', search: '100%', type: 'fix', page: 99, size: 20));
            self::assertFalse($first->incomplete);
            self::assertSame(64, $first->total);
            self::assertCount(20, $first->entries);
            self::assertCount(20, $second->entries);
            self::assertSame(4, $last->page);
            self::assertCount(4, $last->entries);
            self::assertSame([], array_intersect(
                array_map(JournalFeed::entryId(...), $first->entries),
                array_map(JournalFeed::entryId(...), $second->entries),
            ));
            $accent = $content->journalPage(new JournalQuery(project: 'harfusha-lab', search: 'zlutoucky', type: 'fix'));
            self::assertSame(64, $accent->total);
            self::assertSame(0, $content->journalPage(new JournalQuery(search: '100_'))->total);
            self::assertNotEmpty($last->entries);
            $id = JournalFeed::entryId($last->entries[0]);
            self::assertSame([$last->entries[0]], $content->journalCandidates($id));

            $all = $content->journalPage(new JournalQuery(size: 100));
            self::assertFalse($all->incomplete);
            self::assertGreaterThan(64, $all->total);
            self::assertContains('entry-mutaui-v960-20261130', array_map(JournalFeed::entryId(...), $all->entries));
        } finally {
            $db->rollback();
        }
    }
}
