<?php
declare(strict_types=1);

namespace App\Domain;

use InvalidArgumentException;

/**
 * Central registry of engineering claims, evidence items and publication status (N-EVD-01, PUB01).
 */
final class EvidenceRegistry
{
    /**
     * @var list<\App\Domain\EngineeringClaim>
     */
    private array $claims = [];

    /**
     * @var array<string, list<\App\Domain\EngineeringClaim>>
     */
    private array $byProject = [];

    /**
     * @param list<\App\Domain\EngineeringClaim> $claims
     */
    public function __construct(array $claims = [])
    {
        foreach ($claims as $claim) {
            $this->claims[] = $claim;
            $this->byProject[$claim->projectId][] = $claim;
        }
    }

    /**
     * Factory loading claims from an absolute or relative JSON file.
     */
    public static function fromFile(string $path): self
    {
        if (!is_file($path)) {
            throw new InvalidArgumentException('Evidence dataset is missing');
        }
        $raw = file_get_contents($path);
        if ($raw === false || $raw === '') {
            throw new InvalidArgumentException('Evidence dataset is unreadable or empty');
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || !array_is_list($decoded)) {
            throw new InvalidArgumentException('Invalid evidence JSON');
        }

        $records = [];
        foreach ($decoded as $item) {
            if (!is_array($item) || array_is_list($item)) {
                throw new InvalidArgumentException('Expected an evidence claim object');
            }
            /** @var array<string, mixed> $item */
            $records[] = $item;
        }
        PublicContentValidator::validate('evidence.json', $records);

        return new self(array_map(EngineeringClaim::fromArray(...), $records));
    }

    /**
     * Return all claims across projects.
     *
     * @return list<\App\Domain\EngineeringClaim>
     */
    public function all(bool $publishedOnly = true): array
    {
        if (!$publishedOnly) {
            return $this->claims;
        }

        return self::publishedProjections($this->claims);
    }

    /**
     * Return published claims for a specific project.
     *
     * @return list<\App\Domain\EngineeringClaim>
     */
    public function forProject(string $projectId, bool $publishedOnly = true): array
    {
        $list = $this->byProject[$projectId] ?? [];
        if (!$publishedOnly) {
            return $list;
        }

        return self::publishedProjections($list);
    }

    /**
     * @param list<\App\Domain\EngineeringClaim> $claims
     * @return list<\App\Domain\EngineeringClaim>
     */
    private static function publishedProjections(array $claims): array
    {
        return array_values(array_filter(
            array_map(
                static fn(EngineeringClaim $claim): EngineeringClaim => $claim->publicProjection(),
                array_filter($claims, static fn(EngineeringClaim $claim): bool => $claim->isPublished()),
            ),
            static fn(EngineeringClaim $claim): bool => $claim->evidence !== [],
        ));
    }

    /**
     * Find a single claim by stable claim ID.
     */
    public function find(string $id): ?EngineeringClaim
    {
        foreach ($this->claims as $claim) {
            if ($claim->id === $id) {
                return $claim;
            }
        }

        return null;
    }
}
