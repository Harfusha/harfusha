<?php
declare(strict_types=1);

namespace App\Test\Unit;

use App\Domain\GithubRepositoryPageCollector;
use App\Domain\GithubSearchPageCollector;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class GithubPaginationTest extends TestCase
{
    /** @return array<string,mixed> */
    private static function searchItem(int $number): array
    {
        return [
            'html_url' => 'https://github.com/cakephp/cakephp/pull/' . $number,
            'created_at' => '2026-11-12T12:00:00Z',
        ];
    }

    /** @return array<string,mixed> */
    private static function repoItem(int $number): array
    {
        return ['full_name' => 'Harfusha/repo' . $number];
    }

    /** @param list<array<string,mixed>> $items
     * @return array<string,mixed>
     */
    private static function page(array $items, int $count): array
    {
        return ['items' => $items, 'total_count' => $count, 'incomplete_results' => false];
    }

    public function testSearchCollectsExactlyTwoPages(): void
    {
        $pages = new GithubSearchPageCollector();
        $first = array_map(self::searchItem(...), range(1, 100));
        self::assertTrue($pages->append(self::page($first, 101), 1, 3));
        self::assertFalse($pages->append(self::page([self::searchItem(101)], 101), 2, 3));
        self::assertCount(101, $pages->complete());
    }

    public function testSearchRejectsNewerResultFromLaterPageEvenWhenTotalsAgree(): void
    {
        $pages = new GithubSearchPageCollector();
        $first = array_map(self::searchItem(...), range(1, 100));
        self::assertTrue($pages->append(self::page($first, 101), 1, 3));
        $newer = self::searchItem(101);
        $newer['created_at'] = '2026-11-13T12:00:00Z';

        $this->expectException(InvalidArgumentException::class);
        $pages->append(self::page([$newer], 101), 2, 3);
    }

    public function testSearchAcceptsOldestResultOnLaterPage(): void
    {
        $pages = new GithubSearchPageCollector();
        $first = array_map(self::searchItem(...), range(1, 100));
        self::assertTrue($pages->append(self::page($first, 101), 1, 3));
        $older = self::searchItem(101);
        $older['created_at'] = '2026-11-11T12:00:00Z';
        self::assertFalse($pages->append(self::page([$older], 101), 2, 3));
        self::assertCount(101, $pages->complete());
    }

    public function testSearchRejectsMissingAndImpossibleCreatedAt(): void
    {
        foreach (['tomorrow', '2026-02-30T12:00:00Z', null] as $createdAt) {
            $pages = new GithubSearchPageCollector();
            $item = self::searchItem(1);
            $item['created_at'] = $createdAt;
            try {
                $pages->append(self::page([$item], 1), 1, 3);
                self::fail('Malformed GitHub Search creation date was accepted');
            } catch (InvalidArgumentException $error) {
                self::assertNotSame('', $error->getMessage());
            }
        }
    }

    public function testSearchRejectsRepeatedItemAcrossPages(): void
    {
        $pages = new GithubSearchPageCollector();
        $first = array_map(self::searchItem(...), range(1, 100));
        $pages->append(self::page($first, 101), 1, 3);
        $this->expectException(InvalidArgumentException::class);
        $pages->append(self::page([self::searchItem(100)], 101), 2, 3);
    }

    public function testSearchRejectsTruncatedAndIncompleteResponse(): void
    {
        $pages = new GithubSearchPageCollector();
        $this->expectException(InvalidArgumentException::class);
        $pages->append(self::page([self::searchItem(1)], 2), 1, 3);
    }

    public function testSearchRejectsTooManyResultsForBudget(): void
    {
        $pages = new GithubSearchPageCollector();
        $first = array_map(self::searchItem(...), range(1, 100));
        $this->expectException(InvalidArgumentException::class);
        $pages->append(self::page($first, 101), 1, 1);
    }

    public function testSearchHandlesZeroMatches(): void
    {
        $pages = new GithubSearchPageCollector();
        self::assertFalse($pages->append(self::page([], 0), 1, 3));
        self::assertSame([], $pages->complete());
    }

    public function testSearchRejectsOneThousandOneTotal(): void
    {
        $pages = new GithubSearchPageCollector();
        $this->expectException(InvalidArgumentException::class);
        $pages->append(self::page([], 1001), 1, 20);
    }

    public function testRepositoriesCollectFinalShortPage(): void
    {
        $pages = new GithubRepositoryPageCollector();
        $first = array_map(self::repoItem(...), range(1, 100));
        self::assertTrue($pages->append($first, 1, 5));
        self::assertFalse($pages->append([self::repoItem(101)], 2, 5));
        self::assertCount(101, $pages->complete());
    }

    public function testRepositoriesRejectDuplicates(): void
    {
        $pages = new GithubRepositoryPageCollector();
        $first = array_map(self::repoItem(...), range(1, 100));
        $pages->append($first, 1, 5);
        $this->expectException(InvalidArgumentException::class);
        $pages->append([self::repoItem(50)], 2, 5);
    }

    public function testRepositoriesRejectUnfinishedListing(): void
    {
        $pages = new GithubRepositoryPageCollector();
        $this->expectException(InvalidArgumentException::class);
        $pages->complete();
    }

    public function testScopedSearchAdmitsExactInclusiveUtcWindow(): void
    {
        $start = (new \DateTimeImmutable('2026-11-12T12:00:00Z'))->getTimestamp();
        $end = $start + 60;
        $first = self::searchItem(1);
        $first['created_at'] = '2026-11-12T12:01:00Z';
        $last = self::searchItem(2);
        $pages = new GithubSearchPageCollector($start, $end);
        self::assertFalse($pages->append(self::page([$first, $last], 2), 1, 10));
        self::assertSame([$first, $last], $pages->complete());
    }

    public function testScopedSearchRejectsEitherOutOfWindowBoundary(): void
    {
        $start = (new \DateTimeImmutable('2026-11-12T12:00:00Z'))->getTimestamp();
        foreach (['2026-11-12T11:59:59Z', '2026-11-12T12:01:01Z'] as $date) {
            $item = self::searchItem(1);
            $item['created_at'] = $date;
            $pages = new GithubSearchPageCollector($start, $start + 60);
            try {
                $pages->append(self::page([$item], 1), 1, 10);
                self::fail('Out-of-window GitHub result was accepted');
            } catch (InvalidArgumentException $error) {
                self::assertStringContainsString('requested creation window', $error->getMessage());
            }
        }
    }

    public function testSplitWindowsKeepExactOrderAndRejectDuplicateOwnedIdentityAtStableTotal(): void
    {
        $newer = self::searchItem(1);
        $newer['html_url'] = 'https://github.com/Harfusha/local-ai-hub/pull/42';
        $older = self::searchItem(2);
        $older['created_at'] = '2026-11-11T12:00:00Z';
        self::assertSame([$newer, $older], GithubSearchPageCollector::mergeWindows([$newer], [$older], 2));
        $older['html_url'] = 'https://github.com/harfusha/LOCAL-AI-HUB/pull/42';
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Duplicate GitHub result across split search windows');
        GithubSearchPageCollector::mergeWindows([$newer], [$older], 2);
    }

    public function testSplitWindowsRejectChangedTotalBeforeReplacingSnapshot(): void
    {
        $this->expectException(InvalidArgumentException::class);
        GithubSearchPageCollector::mergeWindows([self::searchItem(1)], [self::searchItem(2)], 3);
    }

    public function testSearchRejectsCaseVariantDuplicateWithinPage(): void
    {
        $first = self::searchItem(1);
        $second = $first;
        $second['html_url'] = 'https://github.com/CakePHP/CAKEPHP/pull/1';
        $this->expectException(InvalidArgumentException::class);
        (new GithubSearchPageCollector())->append(self::page([$first, $second], 2), 1, 10);
    }

    public function testSearchRejectsIncompleteOrReversedWindow(): void
    {
        foreach ([[1, null], [null, 1], [2, 1]] as [$start, $end]) {
            try {
                new GithubSearchPageCollector($start, $end);
                self::fail('Invalid GitHub Search window was accepted');
            } catch (InvalidArgumentException $error) {
                self::assertStringContainsString('Invalid GitHub Search window', $error->getMessage());
            }
        }
    }
}
