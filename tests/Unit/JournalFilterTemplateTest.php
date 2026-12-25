<?php
declare(strict_types=1);

namespace App\Test\Unit;

use App\Domain\JournalFeed;
use App\Domain\JournalPage;
use App\Domain\ProjectCatalog;
use App\Service\ContentRepository;
use App\Support\Language;
use PHPUnit\Framework\TestCase;

final class JournalFilterTemplateTest extends TestCase
{
    /**
     * @param list<array<string,mixed>> $journal
     * @param array<string,string> $projectNameBySlug
     */
    private function render(
        string $locale,
        bool $incomplete,
        string $selectedProject,
        string $selectedYear,
        string $selectedType,
        array $journal = [],
        array $projectNameBySlug = [],
    ): string {
        $lang = new Language($locale);
        $projects = ['active-project' => 2];
        if ($journal !== []) {
            $projects['open-source'] = 1;
            $projects['retired-project'] = 1;
        }
        $journalArchive = new JournalPage($journal, 1, 1, count($journal), array_sum($projects), [2026 => 2], $projects, ['note' => 2], $incomplete);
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

    /**
     * @param array<string,mixed> $entry
     * @param array<string,string> $projectNameBySlug
     */
    private function renderEntry(string $locale, array $entry, array $projectNameBySlug): string
    {
        $lang = new Language($locale);
        $entryId = JournalFeed::entryId($entry);
        ob_start();
        try {
            require dirname(__DIR__, 2) . '/templates/Pages/journal_entry.php';
            return (string)ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }

    public function testCuratedProjectNamesAreAvailableWithoutDatabaseOrReleaseLookup(): void
    {
        $content = new ContentRepository(new ProjectCatalog(dirname(__DIR__, 2) . '/data'));
        $names = $content->projectNamesBySlug();
        self::assertSame('Local AI Hub', $names['local-ai-hub']);
        self::assertSame('MutaUI', $names['mutaui']);
        self::assertSame('Scan2CAD Studio', $names['scan2cad']);
        self::assertSame('Software Inc. Coop Revamped', $names['softwareinc-multiplayer']);
        self::assertArrayNotHasKey('open-source', $names);
    }

    public function testJournalDisplaysCuratedProjectNamesAndNeverLinksAnUnknownCaseStudy(): void
    {
        $active = ['stable_id' => 'entry-active-project-note', 'published_at' => '2026-12-01', 'project' => 'active-project', 'category' => 'Desktop', 'title_cs' => 'Zápisek', 'title_en' => 'Note', 'body_cs' => 'Text', 'body_en' => 'Text'];
        $retired = [...$active, 'stable_id' => 'entry-retired-project-note', 'project' => 'retired-project', 'title_en' => 'Retired note'];
        $names = ['active-project' => 'Active Project & Tools'];
        foreach (['en', 'cs'] as $locale) {
            $archive = $this->render($locale, false, 'active-project', 'all', 'all', [$active, $retired], $names);
            self::assertStringContainsString('<option value="active-project" selected>Active Project &amp; Tools (2)</option>', $archive);
            self::assertStringContainsString('<option value="open-source">' . ($locale === 'en' ? 'Open source contributions' : 'Open-source příspěvky') . ' (1)</option>', $archive);
            foreach ([$archive, $this->renderEntry($locale, $active, $names)] as $html) {
                self::assertStringContainsString('/' . $locale . '/projects/active-project">Active Project &amp; Tools&nbsp;', $html);
            }
            foreach ([$archive, $this->renderEntry($locale, $retired, $names)] as $html) {
                self::assertStringNotContainsString('/' . $locale . '/projects/retired-project"', $html);
                self::assertStringContainsString($locale === 'en' ? 'Project outside the catalogue: retired-project' : 'Projekt mimo katalog: retired-project', $html);
            }
        }
    }
}
