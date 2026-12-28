<?php
declare(strict_types=1);

namespace App\Test\Unit;

use App\Domain\GithubImportSummary;
use App\Domain\GithubSnapshot;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class GithubSnapshotTest extends TestCase
{
    /** @return array<string,mixed> */
    private static function record(string $url, string $state = 'closed', string $login = 'Harfusha'): array
    {
        return ['html_url' => $url, 'title' => 'A valid patch', 'state' => $state,
            'created_at' => '2025-10-10T10:00:00Z', 'user' => ['login' => $login]];
    }

    public function testAcceptedPRAndIssuesExcludeOwnRepositories(): void
    {
        $merged = self::record('https://github.com/cakephp/cakephp/pull/18957');
        $own = self::record('https://github.com/Harfusha/local-ai-hub/pull/4');
        $issue = self::record('https://github.com/phpstan/phpstan/issues/13291', 'closed');
        $result = GithubSnapshot::externalActivity([$merged, $own], [$merged], [$issue], 'Harfusha');
        self::assertCount(2, $result);
        self::assertSame('merged', $result[0]->state);
        self::assertSame('issue', $result[1]->kind);
    }

    public function testReportedCountsExcludeTheOwnersOwnContributions(): void
    {
        $externalMerged = self::record('https://github.com/cakephp/cakephp/pull/18957');
        $ownMerged = self::record('https://github.com/Harfusha/local-ai-hub/pull/4');
        $externalIssue = self::record('https://github.com/phpstan/phpstan/issues/13291');
        $ownIssue = self::record('https://github.com/Harfusha/MutaUI/issues/9');
        $externalOpen = self::record('https://github.com/rectorphp/rector/pull/123', 'open');
        $records = GithubSnapshot::externalActivity(
            [$externalMerged, $ownMerged, $externalOpen],
            [$externalMerged, $ownMerged],
            [$externalIssue, $ownIssue],
            'Harfusha',
        );
        self::assertSame([
            'imported' => 3,
            'merged' => 1,
            'issues' => 1,
            'repositories' => 12,
        ], GithubImportSummary::fromRecords($records, 12));
        self::assertSame([
            'imported' => 0,
            'merged' => 0,
            'issues' => 0,
            'repositories' => 0,
        ], GithubImportSummary::fromRecords([], 0));
    }

    public function testConflictingMergedSearchFailsClosed(): void
    {
        $this->expectException(InvalidArgumentException::class);
        GithubSnapshot::externalActivity([], [self::record('https://github.com/cakephp/cakephp/pull/1')], [], 'Harfusha');
    }

    /** @return iterable<string,array{array<string,mixed>,list<array<string,mixed>>}> */
    public static function contradictoryMergedObservations(): iterable
    {
        $row = self::record('https://github.com/example/project/pull/42');
        $merged = $row + ['pull_request' => ['merged_at' => '2025-10-11T10:00:00Z']];
        yield 'explicit merged timestamp absent from merged search' => [$merged, []];
        yield 'merged row still open' => [$row, [array_replace($merged, ['state' => 'open'])]];
        yield 'primary row still open' => [array_replace($row, ['state' => 'open']), [$merged]];
        yield 'same PR different created timestamp' => [$row, [array_replace($merged, ['created_at' => '2025-10-09T10:00:00Z'])]];
        yield 'same PR different merge timestamp' => [$merged, [array_replace($merged, ['pull_request' => ['merged_at' => '2025-10-11T11:00:00Z']])]];
        yield 'duplicate merged observation' => [$row, [$merged, $merged]];
        yield 'different merged PR identity' => [$row, [array_replace($merged, ['html_url' => 'https://github.com/example/project/pull/43'])]];
    }

    /**
     * @param array<string,mixed> $primary
     * @param list<array<string,mixed>> $merged
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('contradictoryMergedObservations')]
    public function testContradictoryMergedObservationsFailClosed(array $primary, array $merged): void
    {
        $this->expectException(InvalidArgumentException::class);
        GithubSnapshot::externalActivity([$primary], $merged, [], 'Harfusha');
    }

    public function testExactMergedObservationRetainsKnownOptionalTimestamp(): void
    {
        $row = self::record('https://github.com/example/project/pull/42');
        $merged = $row + ['pull_request' => ['merged_at' => '2025-10-11T10:00:00Z']];
        foreach ([[$row, $merged], [$merged, $row], [$merged, $merged]] as [$primary, $secondary]) {
            $result = GithubSnapshot::externalActivity([$primary], [$secondary], [], 'Harfusha');
            self::assertCount(1, $result);
            self::assertSame('merged', $result[0]->state);
            self::assertSame('2025-10-11 10:00:00', $result[0]->mergedAt);
            self::assertSame('2025-10-10 10:00:00', $result[0]->createdAt);
        }
        $missing = GithubSnapshot::externalActivity([$row], [$row], [], 'Harfusha');
        self::assertSame('merged', $missing[0]->state);
        self::assertNull($missing[0]->mergedAt);
        $closed = GithubSnapshot::externalActivity([$row], [], [], 'Harfusha');
        self::assertSame('closed', $closed[0]->state);
        self::assertNull($closed[0]->mergedAt);
    }

    public function testUnexpectedAuthorFailsClosed(): void
    {
        $this->expectException(InvalidArgumentException::class);
        GithubSnapshot::externalActivity([self::record('https://github.com/a/b/pull/1', 'open', 'someone-else')], [], [], 'Harfusha');
    }

    public function testMalformedResultDoesNotBecomePartialSnapshot(): void
    {
        $this->expectException(InvalidArgumentException::class);
        GithubSnapshot::externalActivity([['title' => 'Without URL', 'user' => ['login' => 'Harfusha']]], [], [], 'Harfusha');
    }

    public function testIssueClosureReasonDistinguishesCompletedFromOtherClosedInSnapshot(): void
    {
        $completedIssue = self::record('https://github.com/phpstan/phpstan/issues/13291', 'closed') + ['state_reason' => 'completed'];
        $unplannedIssue = self::record('https://github.com/cakephp/cakephp/issues/18954', 'closed') + ['state_reason' => 'not_planned'];
        $unknownIssue = self::record('https://github.com/ansible/ansible/issues/84560', 'closed');

        $result = GithubSnapshot::externalActivity([], [], [$completedIssue, $unplannedIssue, $unknownIssue], 'Harfusha');
        self::assertCount(3, $result);
        self::assertSame('completed', $result[0]->state);
        self::assertSame('closed', $result[1]->state);
        self::assertSame('closed', $result[2]->state);
    }
}
