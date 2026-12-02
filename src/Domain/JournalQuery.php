<?php
declare(strict_types=1);

namespace App\Domain;

use InvalidArgumentException;
use Normalizer;

/** One validated public archive query, shared by the curated and SQL readers. */
final readonly class JournalQuery
{
    /** @var list<string> */
    public const array TYPES = ['note', 'feature', 'fix', 'release', 'decision', 'research'];

    public function __construct(
        public string $year = 'all',
        public string $project = 'all',
        public string $search = '',
        public string $type = 'all',
        public int $page = 1,
        public int $size = 60,
    ) {
        if (
            ($year !== 'all' && preg_match('/^[0-9]{4}$/D', $year) !== 1) ||
            ($project !== 'all' && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $project) !== 1) ||
            ($type !== 'all' && !in_array($type, self::TYPES, true)) ||
            $page < 1 || $size < 1 || $size > 100 || mb_strlen($search, 'UTF-8') > 120
        ) {
            throw new InvalidArgumentException('Invalid journal query');
        }
    }

    /** @param array<string,mixed> $record */
    public function matches(array $record): bool
    {
        if ($this->year !== 'all' && substr(self::text($record, 'published_at'), 0, 4) !== $this->year) {
            return false;
        }
        if ($this->project !== 'all' && self::text($record, 'project') !== $this->project) {
            return false;
        }
        if ($this->type !== 'all' && self::entryType($record) !== $this->type) {
            return false;
        }
        if ($this->search === '') {
            return true;
        }
        $parts = [];
        foreach (['title_cs', 'title_en', 'body_cs', 'body_en', 'category', 'project'] as $field) {
            $parts[] = self::text($record, $field);
        }

        return str_contains(self::fold(implode(' ', $parts)), self::fold($this->search));
    }

    /** @param array<string,mixed> $record */
    public static function text(array $record, string $field): string
    {
        $value = $record[$field] ?? null;

        return is_string($value) ? $value : '';
    }

    /** @param array<string,mixed> $record */
    public static function entryType(array $record): string
    {
        $type = self::text($record, 'type');

        return in_array($type, self::TYPES, true) ? $type : 'note';
    }

    /**
     * @param array<string,mixed> $a
     * @param array<string,mixed> $b
     */
    public static function newestFirst(array $a, array $b): int
    {
        $order = JournalFeed::parseUtcTimestamp(self::text($b, 'published_at'))
            <=> JournalFeed::parseUtcTimestamp(self::text($a, 'published_at'));

        return $order !== 0 ? $order : strcmp(JournalFeed::entryId($b), JournalFeed::entryId($a));
    }

    private static function fold(string $value): string
    {
        $decomposed = Normalizer::normalize($value, Normalizer::FORM_D);
        $plain = is_string($decomposed) ? preg_replace('/\p{Mn}+/u', '', $decomposed) : $value;

        return mb_strtolower(is_string($plain) ? $plain : $value, 'UTF-8');
    }
}
