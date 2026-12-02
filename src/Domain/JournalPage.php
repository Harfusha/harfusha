<?php
declare(strict_types=1);

namespace App\Domain;

/** Only the visible page has note bodies; facet totals have no editorial prose. */
final readonly class JournalPage
{
    /**
     * @param list<array<string,mixed>> $entries
     * @param array<int,int> $years
     * @param array<string,int> $projects
     * @param array<string,int> $types
     */
    public function __construct(
        public array $entries,
        public int $page,
        public int $pages,
        public int $total,
        public int $allCount,
        public array $years,
        public array $projects,
        public array $types,
        public bool $incomplete = false,
    ) {
    }
}
