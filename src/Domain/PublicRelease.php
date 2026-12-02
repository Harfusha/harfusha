<?php
declare(strict_types=1);

namespace App\Domain;

use InvalidArgumentException;

/** Only the public release identity and date; never its description or assets. */
final readonly class PublicRelease
{
    /** Store only validated public release identity and date. */
    private function __construct(
        public string $tag,
        public string $publishedAt,
        public string $url,
    ) {
    }

    /** @param array<array-key,mixed> $record */
    public static function fromGithub(array $record, string $repositoryUrl): self
    {
        if (($record['draft'] ?? null) !== false || ($record['prerelease'] ?? null) !== false) {
            throw new InvalidArgumentException('Release is not a published stable release');
        }

        return self::fromStored(
            $record['tag_name'] ?? null,
            GithubTimestamp::normalize($record['published_at'] ?? null),
            $record['html_url'] ?? null,
            $repositoryUrl,
        );
    }

    /** Rebuild a release after verifying it still belongs to the curated repository. */
    public static function fromStored(mixed $tag, mixed $publishedAt, mixed $url, string $repositoryUrl): self
    {
        if (
            !is_string($tag) || preg_match('/^[A-Za-z0-9][A-Za-z0-9_.-]{0,99}$/D', $tag) !== 1 ||
            !is_string($publishedAt) ||
            preg_match('/^20[0-9]{2}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}$/D', $publishedAt) !== 1 ||
            preg_match('~^https://github\.com/[A-Za-z0-9-]{1,39}/[A-Za-z0-9_.-]{1,100}$~D', $repositoryUrl) !== 1 ||
            !is_string($url) || $url !== $repositoryUrl . '/releases/tag/' . $tag
        ) {
            throw new InvalidArgumentException('Invalid public release identity');
        }
        GithubTimestamp::normalize(str_replace(' ', 'T', $publishedAt) . 'Z');

        return new self($tag, $publishedAt, $url);
    }
}
