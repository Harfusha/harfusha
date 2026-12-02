<?php
declare(strict_types=1);

namespace App\Test\Unit;

use App\Domain\JournalSearchTextV1;
use Cake\TestSuite\TestCase;
use InvalidArgumentException;

final class JournalSearchTextV1Test extends TestCase
{
    public function testNormalizationIsStableForComposedAndDecomposedUtf8(): void
    {
        self::assertSame('zlutoucky', JournalSearchTextV1::normalize('Žluťoučký'));
        self::assertSame(
            JournalSearchTextV1::normalize("Z\u{030C}lutou\u{030C}cky"),
            JournalSearchTextV1::normalize('Žluťoučký'),
        );
        self::assertSame('  a!%_  ', JournalSearchTextV1::normalize('  A!%_  '));
    }

    public function testRecordIndexJoinsSearchableFieldsInQueryOrder(): void
    {
        self::assertSame('czech english bodycs bodyen category project', JournalSearchTextV1::fromRecord([
            'title_cs' => 'Czech', 'title_en' => 'English', 'body_cs' => 'BodyCS',
            'body_en' => 'BodyEN', 'category' => 'Category', 'project_slug' => 'Project',
        ]));
    }

    public function testMissingCuratedProjectMatchesThePreviousEmptyTextContract(): void
    {
        self::assertSame('one two three four five ', JournalSearchTextV1::fromRecord([
            'title_cs' => 'one', 'title_en' => 'two', 'body_cs' => 'three',
            'body_en' => 'four', 'category' => 'five',
        ]));
    }

    public function testInvalidUtf8IsRejectedInsteadOfSilentlyIndexed(): void
    {
        $this->expectException(InvalidArgumentException::class);
        JournalSearchTextV1::normalize("invalid\xFFtext");
    }
}
