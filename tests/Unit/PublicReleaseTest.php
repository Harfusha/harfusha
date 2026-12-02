<?php
declare(strict_types=1);

namespace App\Test\Unit;

use App\Domain\PublicRelease;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PublicReleaseTest extends TestCase
{
    /** @return array<string,mixed> */
    private static function release(): array
    {
        return [
            'tag_name' => 'v1.2.3', 'published_at' => '2026-12-01T10:00:00Z',
            'html_url' => 'https://github.com/Harfusha/MutaUI/releases/tag/v1.2.3',
            'draft' => false, 'prerelease' => false,
        ];
    }

    public function testPublishedReleaseIdentityIsBoundToRepository(): void
    {
        $release = PublicRelease::fromGithub(self::release(), 'https://github.com/Harfusha/MutaUI');
        self::assertSame('v1.2.3', $release->tag);
        self::assertSame('2026-12-01 10:00:00', $release->publishedAt);
    }

    /** @return iterable<string,array{array<string,mixed>}> */
    public static function invalidReleases(): iterable
    {
        yield 'draft' => [['draft' => true]];
        yield 'prerelease' => [['prerelease' => true]];
        yield 'repository' => [['html_url' => 'https://github.com/elsewhere/project/releases/tag/v1.2.3']];
        yield 'tag' => [['tag_name' => '../private']];
        yield 'date' => [['published_at' => '2026-02-31T10:00:00Z']];
    }

    /** @param array<string,mixed> $invalid */
    #[DataProvider('invalidReleases')]
    public function testRejectDraftPrereleaseWrongRepositoryAndInvalidDate(array $invalid): void
    {
        $this->expectException(InvalidArgumentException::class);
        PublicRelease::fromGithub(array_replace(self::release(), $invalid), 'https://github.com/Harfusha/MutaUI');
    }
}
