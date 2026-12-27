<?php
declare(strict_types=1);

namespace App\Test\Unit;

use App\Domain\JournalFeed;
use App\Domain\JournalQuery;
use App\Domain\JournalSearchTextV1;
use App\Domain\ProjectCatalog;
use App\Service\ContentRepository;
use App\Service\JournalReadService;
use Cake\Database\Connection;
use Cake\Datasource\ConnectionManager;
use Cake\TestSuite\TestCase;
use RuntimeException;

final class JournalArchiveTest extends TestCase
{
    public function testRecentCuratedOnlyMatchesFirstArchivePageWithoutClaimingMissingDatabase(): void
    {
        $reader = new JournalReadService(new ProjectCatalog(ROOT . '/data'), false);
        foreach ([1, 30, 60, 100] as $limit) {
            $archive = $reader->page(new JournalQuery(size: $limit));
            self::assertSame(
                ['entries' => $archive->entries, 'incomplete' => false],
                $reader->recent($limit),
            );
        }
    }

    public function testDatabaseAndCuratedNotesShareStablePaginationAndLiteralSearch(): void
    {
        $db = ConnectionManager::get('default');
        if (!$db instanceof Connection) {
            throw new RuntimeException('Expected disposable database');
        }
        $db->begin();
        try {
            $db->execute('DELETE FROM journal_entries');
            $content = new ContentRepository();
            $curatedTotal = $content->journalPage(new JournalQuery())->total;
            $curatedEntries = (new ProjectCatalog(ROOT . '/data'))->journal();
            if ($curatedEntries === []) {
                throw new RuntimeException('Expected curated journal entries');
            }
            $tieDate = JournalQuery::text($curatedEntries[0], 'published_at');
            for ($i = 1; $i <= 1005; $i++) {
                $db->execute('INSERT INTO journal_entries
                    (title_cs,title_en,body_cs,body_en,category,source_url,is_public,published_at,project_slug,entry_type,search_text)
                    VALUES (:title,:title_en,:body,:body_en,:category,:source,1,:date,:project,:type,:search_text)', [
                    'title' => 'Žluťoučký test ' . $i,
                    'title_en' => 'Paging fixture ' . $i,
                    'body' => 'Literal 100% mark',
                    'body_en' => 'Literal 100% mark',
                    'category' => 'Test',
                    'source' => '',
                    'date' => $tieDate,
                    'project' => 'harfusha-lab',
                    'type' => 'fix',
                    'search_text' => JournalSearchTextV1::fromRecord([
                        'title_cs' => 'Žluťoučký test ' . $i, 'title_en' => 'Paging fixture ' . $i,
                        'body_cs' => 'Literal 100% mark', 'body_en' => 'Literal 100% mark',
                        'category' => 'Test', 'project_slug' => 'harfusha-lab',
                    ]),
                ]);
            }
            $db->execute("UPDATE journal_entries SET is_public = 0 WHERE title_en = 'Paging fixture 1'");
            foreach (
                [
                    ['Invalid project', 'harfusha-private', 'fix', ''],
                    ['Case invalid project', 'Harfusha-lab', 'fix', ''],
                    ['Invalid type', 'harfusha-lab', 'private', ''],
                    ['Case invalid type', 'harfusha-lab', 'FIX', ''],
                    ['Invalid source', 'harfusha-lab', 'fix', 'javascript:alert(1)'],
                ] as [$title, $project, $type, $source]
            ) {
                $db->execute('INSERT INTO journal_entries
                    (title_cs,title_en,body_cs,body_en,category,source_url,is_public,published_at,project_slug,entry_type,search_text)
                    VALUES (:title,:title_en,:body,:body_en,:category,:source,1,:date,:project,:type,:search_text)', [
                    'title' => 'Neplatný veřejný záznam',
                    'title_en' => $title,
                    'body' => 'Invalid metadata fixture',
                    'body_en' => 'Invalid metadata fixture',
                    'category' => 'Test',
                    'source' => $source,
                    'date' => '2026-12-01 12:00:00',
                    'project' => $project,
                    'type' => $type,
                    'search_text' => JournalSearchTextV1::fromRecord([
                        'title_cs' => 'Neplatný veřejný záznam', 'title_en' => $title,
                        'body_cs' => 'Invalid metadata fixture', 'body_en' => 'Invalid metadata fixture',
                        'category' => 'Test', 'project_slug' => $project,
                    ]),
                ]);
            }
            $db->execute('INSERT INTO journal_entries
                (title_cs,title_en,body_cs,body_en,category,source_url,is_public,published_at,project_slug,entry_type,search_text)
                VALUES (:title,:title_en,:body,:body_en,:category,:source,1,:date,:project,:type,:search_text)', [
                'title' => 'Forbidden control marker',
                'title_en' => 'Forbidden control marker',
                'body' => "PublicText reject marker \x01",
                'body_en' => 'PublicText reject marker',
                'category' => 'Test',
                'source' => '',
                'date' => '2026-12-01 12:00:00',
                'project' => 'harfusha-lab',
                'type' => 'fix',
                'search_text' => JournalSearchTextV1::fromRecord([
                    'title_cs' => 'Forbidden control marker', 'title_en' => 'Forbidden control marker',
                    'body_cs' => "PublicText reject marker \x01", 'body_en' => 'PublicText reject marker',
                    'category' => 'Test', 'project_slug' => 'harfusha-lab',
                ]),
            ]);
            $db->execute('INSERT INTO journal_entries
                (title_cs,title_en,body_cs,body_en,category,source_url,is_public,published_at,project_slug,entry_type,search_text)
                VALUES (:title,:title_en,:body,:body_en,:category,:source,1,:date,:project,:type,:search_text)', [
                'title' => " \t\n\r",
                'title_en' => " \t\n\r",
                'body' => 'Whitespace-only title',
                'body_en' => 'Whitespace-only title',
                'category' => 'Test',
                'source' => '',
                'date' => '2026-12-01 12:00:00',
                'project' => 'harfusha-lab',
                'type' => 'fix',
                'search_text' => JournalSearchTextV1::fromRecord([
                    'title_cs' => " \t\n\r", 'title_en' => " \t\n\r",
                    'body_cs' => 'Whitespace-only title', 'body_en' => 'Whitespace-only title',
                    'category' => 'Test', 'project_slug' => 'harfusha-lab',
                ]),
            ]);
            $db->execute('INSERT INTO journal_entries
                (title_cs,title_en,body_cs,body_en,category,source_url,is_public,published_at,project_slug,entry_type,search_text)
                VALUES (:title,:title_en,:body,:body_en,:category,:source,1,:date,:project,:type,:search_text)', [
                'title' => 'Forbidden sentinel marker',
                'title_en' => 'Forbidden sentinel marker',
                'body' => "PublicText reject marker \u{FFFE}",
                'body_en' => 'PublicText reject marker',
                'category' => 'Test',
                'source' => '',
                'date' => '2026-12-01 12:00:00',
                'project' => 'harfusha-lab',
                'type' => 'fix',
                'search_text' => JournalSearchTextV1::fromRecord([
                    'title_cs' => 'Forbidden sentinel marker', 'title_en' => 'Forbidden sentinel marker',
                    'body_cs' => "PublicText reject marker \u{FFFE}", 'body_en' => 'PublicText reject marker',
                    'category' => 'Test', 'project_slug' => 'harfusha-lab',
                ]),
            ]);
            $db->execute('INSERT INTO journal_entries
                (title_cs,title_en,body_cs,body_en,category,source_url,is_public,published_at,project_slug,entry_type,search_text)
                VALUES (:title,:title_en,:body,:body_en,:category,:source,1,:date,:project,:type,:search_text)', [
                'title' => 'Straße equivalence marker',
                'title_en' => 'Street equivalence marker',
                'body' => 'ß folding differs from ss',
                'body_en' => 'ß folding differs from ss',
                'category' => 'Test',
                'source' => 'https://github.com/Harfusha/Harfusha',
                'date' => '2026-12-01 12:00:00',
                'project' => 'open-source',
                'type' => 'fix',
                'search_text' => JournalSearchTextV1::fromRecord([
                    'title_cs' => 'Straße equivalence marker', 'title_en' => 'Street equivalence marker',
                    'body_cs' => 'ß folding differs from ss', 'body_en' => 'ß folding differs from ss',
                    'category' => 'Test', 'project_slug' => 'open-source',
                ]),
            ]);
            $db->execute('INSERT INTO journal_entries
                (title_cs,title_en,body_cs,body_en,category,source_url,is_public,published_at,project_slug,entry_type,search_text)
                VALUES (:title,:title_en,:body,:body_en,:category,:source,1,:date,:project,:type,:search_text)', [
                'title' => 'Literal !%_ trailing ', 'title_en' => 'Literal !%_ trailing ',
                'body' => 'Wildcard fixture', 'body_en' => 'Wildcard fixture', 'category' => 'Test',
                'source' => '', 'date' => '2026-12-01 12:00:00', 'project' => 'harfusha-lab', 'type' => 'fix',
                'search_text' => JournalSearchTextV1::fromRecord([
                    'title_cs' => 'Literal !%_ trailing ', 'title_en' => 'Literal !%_ trailing ',
                    'body_cs' => 'Wildcard fixture', 'body_en' => 'Wildcard fixture',
                    'category' => 'Test', 'project_slug' => 'harfusha-lab',
                ]),
            ]);
            $first = $content->journalPage(new JournalQuery(project: 'harfusha-lab', search: '100%', type: 'fix', size: 20));
            $second = $content->journalPage(new JournalQuery(project: 'harfusha-lab', search: '100%', type: 'fix', page: 2, size: 20));
            $last = $content->journalPage(new JournalQuery(project: 'harfusha-lab', search: '100%', type: 'fix', page: 99, size: 20));
            self::assertFalse($first->incomplete);
            self::assertSame(1004, $first->total);
            self::assertCount(20, $first->entries);
            self::assertCount(20, $second->entries);
            self::assertSame(51, $last->page);
            self::assertCount(4, $last->entries);
            self::assertSame([], array_intersect(
                array_map(JournalFeed::entryId(...), $first->entries),
                array_map(JournalFeed::entryId(...), $second->entries),
            ));
            $accent = $content->journalPage(new JournalQuery(project: 'harfusha-lab', search: 'zlutoucky', type: 'fix'));
            self::assertSame(1004, $accent->total);
            self::assertSame(0, $content->journalPage(new JournalQuery(search: 'neplatny verejny zaznam'))->total);
            self::assertSame(0, $content->journalPage(new JournalQuery(search: 'forbidden control marker'))->total);
            self::assertSame(0, $content->journalPage(new JournalQuery(search: 'forbidden sentinel marker'))->total);
            self::assertSame(0, $content->journalPage(new JournalQuery(search: 'strasse equivalence marker'))->total);
            self::assertFalse((new JournalQuery(search: 'strasse equivalence marker'))->matches([
                'title_cs' => 'Straße equivalence marker', 'title_en' => '', 'body_cs' => '',
                'body_en' => '', 'category' => '', 'project' => '',
            ]));
            self::assertSame(0, $content->journalPage(new JournalQuery(search: '100_'))->total);
            self::assertSame(1, $content->journalPage(new JournalQuery(search: '!%_ trailing '))->total);
            self::assertNotEmpty($last->entries);
            $id = JournalFeed::entryId($last->entries[0]);
            self::assertSame([$last->entries[0]], $content->journalCandidates($id));

            foreach ([1, 30, 60, 100] as $limit) {
                $archive = $content->journalPage(new JournalQuery(size: $limit));
                $recent = $content->recentJournalResult($limit);
                self::assertSame($archive->entries, $recent['entries']);
                self::assertSame($archive->incomplete, $recent['incomplete']);
                self::assertSame($archive->entries, $content->recentJournal($limit));
                self::assertTrue($db->inTransaction(), 'The caller still owns its transaction');
            }

            foreach ([20, 100] as $pageSize) {
                $all = $content->journalPage(new JournalQuery(size: $pageSize));
                self::assertFalse($all->incomplete);
                self::assertSame($curatedTotal + 1006, $all->total);
                self::assertSame($curatedTotal + 1006, $all->allCount);
                $allIds = [];
                $allEntries = [];
                for ($page = 1; $page <= $all->pages; $page++) {
                    $pageEntries = $content->journalPage(new JournalQuery(page: $page, size: $pageSize))->entries;
                    self::assertLessThanOrEqual($pageSize, count($pageEntries));
                    $allIds = array_merge($allIds, array_map(JournalFeed::entryId(...), $pageEntries));
                    $allEntries = array_merge($allEntries, $pageEntries);
                }
                self::assertCount($all->total, array_unique($allIds));
                $orderedEntries = $allEntries;
                usort($orderedEntries, JournalQuery::newestFirst(...));
                self::assertSame(
                    array_map(JournalFeed::entryId(...), $orderedEntries),
                    $allIds,
                    'Mixed SQL/JSON ties keep the public entry ID order across pages',
                );
                self::assertContains('entry-mutaui-v960-20261130', $allIds);
            }
        } finally {
            $db->rollback();
        }
    }
}
