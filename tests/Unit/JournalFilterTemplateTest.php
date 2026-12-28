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
                self::assertStringContainsString('form="journal-filter-form" name="year" value="2024"', $html);
                self::assertStringContainsString('action="/' . $locale . '/journal"', $html);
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

    public function testYearSubmittersUseTheSameLiveGetFormWithoutDuplicateYearAuthority(): void
    {
        foreach (['en', 'cs'] as $locale) {
            foreach (['all', '2026', '2024'] as $year) {
                $html = $this->render($locale, false, 'active-project', $year, 'note');
                $dom = new \DOMDocument();
                $previous = libxml_use_internal_errors(true);
                try {
                    self::assertTrue($dom->loadHTML('<?xml encoding="UTF-8">' . $html));
                } finally {
                    libxml_clear_errors();
                    libxml_use_internal_errors($previous);
                }
                $xpath = new \DOMXPath($dom);
                self::assertSame(1.0, $xpath->evaluate('count(//form[@id="journal-filter-form" and @method="get" and @action="/' . $locale . '/journal"])'));
                foreach (['input[@name="q"]', 'select[@name="project"]', 'select[@name="type"]'] as $control) {
                    self::assertSame(1.0, $xpath->evaluate('count(//form[@id="journal-filter-form"]//' . $control . ')'));
                }
                self::assertSame(0.0, $xpath->evaluate('count(//form[@id="journal-filter-form"]//input[@name="year" or @name="page"])'));
                $apply = $xpath->query('//form[@id="journal-filter-form"]//button[@type="submit"]');
                self::assertNotFalse($apply);
                self::assertSame(1, $apply->length, 'Enter uses the first and only in-form submit button.');
                $default = $apply->item(0);
                self::assertInstanceOf(\DOMElement::class, $default);
                self::assertSame($year === 'all' ? '' : 'year', $default->getAttribute('name'));
                self::assertSame($year === 'all' ? '' : $year, $default->getAttribute('value'));

                $tabs = $xpath->query('//button[@data-journal-year]');
                self::assertNotFalse($tabs);
                self::assertSame($year === '2024' ? 3 : 2, $tabs->length);
                self::assertSame(1.0, $xpath->evaluate('count(//button[@data-journal-year="' . $year . '" and @aria-current="page"])'));
                foreach ($tabs as $tab) {
                    self::assertInstanceOf(\DOMElement::class, $tab);
                    $target = $tab->getAttribute('data-journal-year');
                    self::assertSame('journal-filter-form', $tab->getAttribute('form'));
                    self::assertSame('submit', $tab->getAttribute('type'));
                    self::assertFalse($tab->hasAttribute('formaction'));
                    self::assertFalse($tab->hasAttribute('formmethod'));
                    self::assertSame($target === 'all' ? '' : 'year', $tab->getAttribute('name'));
                    self::assertSame($target === 'all' ? '' : $target, $tab->getAttribute('value'));
                }
                self::assertSame(1.0, $xpath->evaluate('count(//a[@class="journal-reset" and @href="/' . $locale . '/journal"])'));
            }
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

    private function renderDecisions(string $locale): string
    {
        $lang = new Language($locale);
        $catalog = new ProjectCatalog(dirname(__DIR__, 2) . '/data');
        $decisions = $catalog->decisions();
        $projects = $catalog->projects();
        ob_start();
        try {
            require dirname(__DIR__, 2) . '/templates/Pages/decisions.php';
            return (string)ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }

    public function testCopyButtonsWaitForClientEnhancementButOrdinaryLinksRemainAvailable(): void
    {
        $entry = ['stable_id' => 'entry-copy-note', 'published_at' => '2026-12-01', 'project' => 'active-project', 'category' => 'Desktop', 'title_cs' => 'Zápisek', 'title_en' => 'Note', 'body_cs' => 'Text', 'body_en' => 'Text'];
        $names = ['active-project' => 'Active Project'];
        $earlyControls = [];
        foreach (['en', 'cs'] as $locale) {
            $entryUrl = '/' . $locale . '/journal/' . JournalFeed::entryId($entry);
            $pages = [
                'journal' => $this->render($locale, false, 'all', 'all', 'all', [$entry], $names),
                'entry' => $this->renderEntry($locale, $entry, $names),
                'decisions' => $this->renderDecisions($locale),
            ];
            foreach ($pages as $page => $html) {
                $dom = new \DOMDocument();
                $previous = libxml_use_internal_errors(true);
                try {
                    self::assertTrue($dom->loadHTML('<?xml encoding="UTF-8">' . $html));
                } finally {
                    libxml_clear_errors();
                    libxml_use_internal_errors($previous);
                }
                $xpath = new \DOMXPath($dom);
                $buttons = $xpath->query('//button[@data-copy-anchor]');
                self::assertNotFalse($buttons);
                self::assertGreaterThan(0, $buttons->length);
                foreach ($buttons as $button) {
                    self::assertInstanceOf(\DOMElement::class, $button);
                    self::assertNotSame('', $button->getAttribute('aria-label'));
                    if (!$button->hasAttribute('hidden')) {
                        $earlyControls[] = $locale . '/' . $page;
                    }
                    if ($page !== 'decisions') {
                        self::assertSame($entryUrl, $button->getAttribute('data-copy-url'));
                    }
                }
                if ($page === 'journal') {
                    self::assertSame(1, $xpath->query('//h3/a[@href="' . $entryUrl . '"]')->length);
                } elseif ($page === 'entry') {
                    self::assertSame(1, $xpath->query('//a[@class="back-link" and @href="/' . $locale . '/journal"]')->length);
                } else {
                    self::assertGreaterThan(0, $xpath->query('//details[@data-decision]/summary')->length);
                    self::assertGreaterThan(0, $xpath->query('//a[starts-with(@href,"/' . $locale . '/projects/")]')->length);
                }
            }
        }
        self::assertSame([], array_values(array_unique($earlyControls)), 'Copy controls must wait for the real JS action.');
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
