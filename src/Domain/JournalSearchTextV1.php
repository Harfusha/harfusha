<?php
declare(strict_types=1);

namespace App\Domain;

use InvalidArgumentException;
use Normalizer;

/** Immutable version 1 contract for the persisted journal search index. */
final class JournalSearchTextV1
{
    public const int VERSION = 1;

    /** Search fields, in the same order used by SQL and JSON readers. */
    private const array FIELDS = ['title_cs', 'title_en', 'body_cs', 'body_en', 'category', 'project_slug'];

    /** Prevent instantiation; normalization uses only static methods. */
    private function __construct()
    {
    }

    /** @param array<string,mixed> $record */
    public static function fromRecord(array $record): string
    {
        $parts = [];
        foreach (self::FIELDS as $field) {
            $value = $field === 'project_slug'
                ? ($record[$field] ?? $record['project'] ?? '')
                : ($record[$field] ?? null);
            if (!is_string($value)) {
                throw new InvalidArgumentException('Journal search field must be UTF-8 text');
            }
            $parts[] = $value;
        }

        return self::normalize(implode(' ', $parts));
    }

    /** Normalize query text and indexed values with NFD, mark removal, and lowercase. */
    public static function normalize(string $value): string
    {
        if (!mb_check_encoding($value, 'UTF-8')) {
            throw new InvalidArgumentException('Journal search text is not valid UTF-8');
        }
        $decomposed = Normalizer::normalize($value, Normalizer::FORM_D);
        if (!is_string($decomposed)) {
            throw new InvalidArgumentException('Journal search normalization failed');
        }
        $withoutMarks = preg_replace('/\p{Mn}+/u', '', $decomposed);
        if (!is_string($withoutMarks)) {
            throw new InvalidArgumentException('Journal search normalization failed');
        }

        return mb_strtolower($withoutMarks, 'UTF-8');
    }
}
