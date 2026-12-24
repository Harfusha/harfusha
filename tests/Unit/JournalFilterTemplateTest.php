<?php
declare(strict_types=1);

namespace App\Test\Unit;

use App\Domain\JournalPage;
use App\Support\Language;
use PHPUnit\Framework\TestCase;

final class JournalFilterTemplateTest extends TestCase
{
    private function render(string $locale, bool $incomplete, string $selectedProject, string $selectedYear, string $selectedType): string
    {
        $lang = new Language($locale);
        $journal = [];
        $journalArchive = new JournalPage([], 1, 1, 0, 2, [2026 => 2], ['active-project' => 2], ['note' => 2], $incomplete);
        ob_start();
        try {
            require dirname(__DIR__, 2) . '/templates/Pages/journal.php';
            return (string)ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }

    public function testMissingSelectedFacetsRemainVisibleAndNeverInventACompleteEmptyResult(): void
    {
        foreach (['en', 'cs'] as $locale) {
            $partial = $this->render($locale, true, 'retired-project', '2024', 'research');
            $complete = $this->render($locale, false, 'retired-project', '2024', 'research');
            $unknownCount = $locale === 'en' ? 'count unavailable' : 'počet nedostupný';
            foreach ([$partial, $complete] as $html) {
                self::assertStringContainsString('<option value="retired-project" selected>', $html);
                self::assertStringContainsString('data-journal-year="2024" aria-current="page"', $html);
                self::assertStringContainsString('name="year" value="2024"', $html);
                self::assertStringContainsString('project=retired-project&amp;year=2024&amp;type=research', $html);
            }
            self::assertSame(3, substr_count($partial, $unknownCount));
            self::assertStringNotContainsString($unknownCount, $complete);
            $verifiedEmpty = $locale === 'en' ? 'No entries match this selection.' : 'Pro tenhle výběr nejsou žádné zápisky.';
            $partialEmpty = $locale === 'en' ? 'No available entries match this selection.' : 'Žádný dostupný zápisek neodpovídá tomuto výběru.';
            self::assertStringContainsString($partialEmpty, $partial);
            self::assertStringNotContainsString($verifiedEmpty, $partial);
            self::assertStringContainsString($verifiedEmpty, $complete);

            $known = $this->render($locale, false, 'active-project', '2026', 'note');
            self::assertSame(1, substr_count($known, '<option value="active-project" selected>'));
            self::assertSame(1, substr_count($known, 'data-journal-year="2026" aria-current="page"'));
            self::assertStringContainsString('<option value="note" selected>', $known);
            self::assertStringNotContainsString('retired-project', $known);
        }
    }
}
