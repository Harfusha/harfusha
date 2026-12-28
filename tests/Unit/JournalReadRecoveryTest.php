<?php
declare(strict_types=1);

namespace App\Test\Unit;

use App\Domain\JournalQuery;
use App\Domain\ProjectCatalog;
use App\Service\JournalReadService;
use Cake\Database\Connection;
use Cake\Database\StatementInterface;
use Cake\Datasource\ConnectionManager;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** Connection fault injection only; this fixture never connects to a database. */
final class JournalReadRecoveryTest extends TestCase
{
    public function testArchiveAndRecentKeepCuratedFallbackWhenOwnedCleanupFails(): void
    {
        $catalog = new ProjectCatalog(dirname(__DIR__, 2) . '/data');
        $curated = new JournalReadService($catalog, false);
        $query = new JournalQuery(size: 12);
        $curatedPage = $curated->page($query);
        $curatedRecent = $curated->recent(12);
        foreach (['page', 'recent'] as $view) {
            foreach (['rollback-failure', 'rollback-success', 'already-retired', 'external'] as $mode) {
                $db = $this->createMock(Connection::class);
                $statement = $this->createMock(StatementInterface::class);
                $owned = $mode !== 'external';
                $activeAtCleanup = $owned && $mode !== 'already-retired';
                if ($owned) {
                    $db->expects($this->exactly(2))->method('inTransaction')
                        ->willReturnOnConsecutiveCalls(false, $activeAtCleanup);
                    $db->expects($this->once())->method('begin');
                } else {
                    $db->expects($this->once())->method('inTransaction')->willReturn(true);
                    $db->expects($this->never())->method('begin');
                }
                $db->expects($this->exactly($owned ? 2 : 1))->method('execute')
                    ->willReturnCallback(static function (string $sql) use ($statement): StatementInterface {
                        if ($sql === 'SET TRANSACTION ISOLATION LEVEL REPEATABLE READ') {
                            return $statement;
                        }
                        throw new RuntimeException('synthetic read failure');
                    });
                $db->expects($this->never())->method('commit');
                if ($activeAtCleanup) {
                    $rollback = $db->expects($this->once())->method('rollback');
                    if ($mode === 'rollback-failure') {
                        $rollback->willThrowException(new RuntimeException('synthetic cleanup failure'));
                    } else {
                        $rollback->willReturn(true);
                    }
                } else {
                    $db->expects($this->never())->method('rollback');
                }

                // Preserve the configured default (including the test-suite alias)
                // and restore it even if the public reader unexpectedly throws.
                $name = 'journal-read-fault-' . bin2hex(random_bytes(6));
                $previous = ConnectionManager::aliases()['default'] ?? null;
                ConnectionManager::setConfig($name, $db);
                ConnectionManager::alias($name, 'default');
                try {
                    $reader = new JournalReadService($catalog, true);
                    if ($view === 'page') {
                        $page = $reader->page($query);
                        self::assertSame($curatedPage->entries, $page->entries);
                        self::assertSame($curatedPage->total, $page->total);
                        self::assertSame($curatedPage->page, $page->page);
                        self::assertSame($curatedPage->pages, $page->pages);
                        self::assertSame($curatedPage->allCount, $page->allCount);
                        self::assertSame($curatedPage->years, $page->years);
                        self::assertSame($curatedPage->projects, $page->projects);
                        self::assertSame($curatedPage->types, $page->types);
                        self::assertTrue($page->incomplete);
                    } else {
                        $recent = $reader->recent(12);
                        self::assertSame($curatedRecent['entries'], $recent['entries']);
                        self::assertTrue($recent['incomplete']);
                    }
                } finally {
                    if ($previous === null) {
                        ConnectionManager::dropAlias('default');
                    } else {
                        ConnectionManager::alias($previous, 'default');
                    }
                    ConnectionManager::drop($name);
                }
            }
        }
    }
}
