<?php
declare(strict_types=1);

namespace App\Test\Unit;

use App\Domain\EngineeringClaim;
use App\Domain\EngineeringEvidence;
use App\Domain\EvidenceRegistry;
use App\Domain\ProjectCatalog;
use App\Domain\PublicContentValidator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class EngineeringEvidenceTest extends TestCase
{
    public function testEvidenceRetainsLocalizedMethodsAndLimitations(): void
    {
        $evidence = EngineeringEvidence::fromArray([
            'id' => 'hub.release.test', 'kind' => 'release', 'visibility' => 'public',
            'verification_status' => 'verified', 'method' => 'English method',
            'method_cs' => 'Česká metoda', 'method_en' => 'English method',
            'limitations' => ['English limitation'],
            'limitations_cs' => ['České omezení'], 'limitations_en' => ['English limitation'],
        ]);

        self::assertSame('Česká metoda', $evidence->methodCs);
        self::assertSame(['České omezení'], $evidence->limitationsCs);
        self::assertSame('English method', $evidence->methodEn);
    }

    public function testRejectsUnknownKind(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid evidence kind');
        new EngineeringEvidence(
            'id.test',
            'unsupported_kind',
            'public',
            'verified',
            null,
            null,
            null,
            null,
            'Method description',
            [],
        );
    }

    public function testRejectsUnknownVerificationStatus(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid evidence verification status');
        new EngineeringEvidence(
            'id.test',
            'unit_test',
            'public',
            'invalid_status',
            null,
            null,
            null,
            null,
            'Method description',
            [],
        );
    }

    public function testRejectsUnknownVisibility(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid evidence visibility');
        new EngineeringEvidence(
            'id.test',
            'unit_test',
            'unknown_visibility',
            'verified',
            null,
            null,
            null,
            null,
            'Method description',
            [],
        );
    }

    public function testClaimValidatesSchemaVersionAndBilingualText(): void
    {
        $evidence = new EngineeringEvidence(
            'id.ev1',
            'unit_test',
            'public',
            'verified',
            'v1.0',
            'https://example.com',
            null,
            '2026-11-24',
            'Method text',
            ['limitation 1'],
        );

        $claim = new EngineeringClaim(
            1,
            'claim.test.v1',
            'test-proj',
            ['cs' => 'České tvrzení', 'en' => 'English claim'],
            [$evidence],
            ['state' => 'published'],
        );

        self::assertSame('claim.test.v1', $claim->id);
        self::assertTrue($claim->isPublished());
        self::assertSame($evidence, $claim->primaryEvidence());
        self::assertSame('České tvrzení', $claim->claim['cs']);
    }

    public function testClaimRejectsUnsupportedSchemaVersion(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unsupported evidence schema version: 2');
        new EngineeringClaim(
            2,
            'claim.test.v2',
            'test-proj',
            ['cs' => 'České', 'en' => 'English'],
            [],
            ['state' => 'published'],
        );
    }

    public function testRegistryLoadsCanonicalEvidenceDataset(): void
    {
        $path = ROOT . '/data/evidence.json';
        self::assertFileExists($path);
        $registry = EvidenceRegistry::fromFile($path);
        $all = $registry->all();
        self::assertNotEmpty($all);
        self::assertGreaterThanOrEqual(10, count($all));
        foreach ($all as $claim) {
            foreach ($claim->evidence as $item) {
                self::assertNotEmpty($item->methodCs, $item->id . ' needs a Czech method');
                self::assertNotEmpty($item->limitationsCs, $item->id . ' needs Czech limitations');
            }
        }

        $hubClaims = $registry->forProject('local-ai-hub');
        self::assertNotEmpty($hubClaims);
        self::assertSame('hub.symbol-retrieval.v1', $hubClaims[0]->id);

        $catalog = new ProjectCatalog(ROOT . '/data');
        foreach (['local-ai-hub', 'mutaui'] as $slug) {
            $project = $catalog->find($slug);
            self::assertNotNull($project);
            self::assertMatchesRegularExpression('/^v\d+\.\d+\.\d+$/D', $project->latestPublicRelease);
            self::assertSame($project->repo . '/releases/tag/' . $project->latestPublicRelease, $project->releaseUrl);
            $claims = $registry->forProject($slug);
            self::assertNotEmpty($claims);
            $primary = $claims[0]->primaryEvidence();
            self::assertNotNull($primary);
            self::assertSame('release', $primary->kind);
            self::assertSame('verified', $primary->verificationStatus);
            self::assertSame($project->latestPublicRelease, $primary->revision);
            self::assertSame($project->releaseUrl, $primary->sourceUrl);
        }

        $harfushaClaims = $registry->forProject('harfusha-lab');
        self::assertNotEmpty($harfushaClaims);
        self::assertSame('harfusha-lab', $harfushaClaims[0]->projectId);
    }

    public function testPublicContentValidatorAcceptsEvidenceJson(): void
    {
        $raw = (string)file_get_contents(ROOT . '/data/evidence.json');
        /** @var list<array<string, mixed>> $decoded */
        $decoded = json_decode($raw, true);
        $this->expectNotToPerformAssertions();
        PublicContentValidator::validate('evidence.json', $decoded);
    }

    public function testPublicProjectionOmitsInternalEvidenceAndEmptyClaims(): void
    {
        $public = new EngineeringEvidence('public-item', 'design', 'public', 'unverified', null, null, null, null, 'Public method', []);
        $internal = new EngineeringEvidence('internal-item', 'design', 'internal', 'unverified', null, null, null, null, 'Internal method', []);
        $claim = new EngineeringClaim(1, 'mixed', 'demo', ['cs' => 'Ukázka', 'en' => 'Example'], [$public, $internal], ['state' => 'published']);
        $hidden = new EngineeringClaim(1, 'hidden', 'demo', ['cs' => 'Ukázka', 'en' => 'Example'], [$internal], ['state' => 'published']);
        $registry = new EvidenceRegistry([$claim, $hidden]);
        $all = $registry->all();
        $projectClaims = $registry->forProject('demo');
        self::assertNotEmpty($all);
        self::assertCount(1, $all);
        self::assertNotEmpty($projectClaims);
        self::assertSame([$public], $all[0]->evidence);
        self::assertSame([$public], $projectClaims[0]->evidence);
        self::assertCount(2, $registry->all(false));
    }
}
