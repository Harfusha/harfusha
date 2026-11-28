<?php
declare(strict_types=1);

namespace App\Test\Unit;

use App\Domain\RequestLifecycleLab;
use PHPUnit\Framework\TestCase;

final class RequestLifecycleLabTest extends TestCase
{
    public function testScenariosContractAndCompleteness(): void
    {
        $scenarios = RequestLifecycleLab::scenarios();
        self::assertCount(4, $scenarios);

        $expectedIds = [
            'public-project-get',
            'invalid-lang-slug-404',
            'admin-csrf-violation-403',
            'database-fallback-resilience',
        ];
        $actualIds = array_column($scenarios, 'id');
        self::assertSame($expectedIds, $actualIds);

        foreach ($scenarios as $scenario) {
            self::assertTrue($scenario['is_illustrative']);
            self::assertNotEmpty($scenario['method']);
            self::assertNotEmpty($scenario['url']);
            self::assertGreaterThanOrEqual(200, $scenario['status']);
            self::assertLessThan(600, $scenario['status']);
            self::assertArrayNotHasKey('code_ref', $scenario);
            self::assertNotSame($scenario['title']['cs'], $scenario['title']['en']);
            self::assertNotSame($scenario['description']['cs'], $scenario['description']['en']);
            self::assertNotEmpty($scenario['pipeline']);

            foreach ($scenario['pipeline'] as $step) {
                self::assertNotSame($step['title']['cs'], $step['title']['en']);
                self::assertNotSame($step['detail']['cs'], $step['detail']['en']);
                self::assertNotSame($step['outcome']['cs'], $step['outcome']['en']);
                self::assertDoesNotMatchRegularExpression('/HostGuard|TrustedProxy|EvidenceRegistry|ContentRepository|App\\\\|src\\//', implode(' ', array_merge(array_values($step['title']), array_values($step['detail']), array_values($step['layer']), array_values($step['outcome']))));
            }
        }
    }
}
