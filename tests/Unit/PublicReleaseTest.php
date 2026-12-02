<?php
declare(strict_types=1);

namespace App\Test\Unit;

use App\Domain\PublicRelease;
use InvalidArgumentException;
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

    public function testRejectDraftPrereleaseWrongRepositoryAndInvalidDate(): void
    {
        foreach ([
            ['draft' => true], ['prerelease' => true],
            ['html_url' => 'https://github.com/elsewhere/project/releases/tag/v1.2.3'],
            ['tag_name' => '../private'], ['published_at' => '2026-02-31T10:00:00Z'],
        ] as $invalid) {
            try {
                PublicRelease::fromGithub(array_replace(self::release(), $invalid), 'https://github.com/Harfusha/MutaUI');
                self::fail('Unsafe release metadata accepted');
            } catch (InvalidArgumentException) {
                self::assertTrue(true);
            }
        }
    }
}
