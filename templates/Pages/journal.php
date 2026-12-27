<?php
declare(strict_types=1);

use App\Domain\JournalFeed;
use App\Domain\JournalQuery;
use App\Support\Html;
use App\Support\Language;

/** @var Language $lang */
/** @var list<array<string,mixed>> $journal */
/** @var list<array<string,mixed>>|null $allJournal */
/** @var int|null $journalPage */
/** @var int|null $journalTotalPages */
/** @var int|null $journalTotalCount */
/** @var string|null $selectedYear */
/** @var string|null $selectedProject */
/** @var string|null $searchQuery */
/** @var App\Domain\JournalPage|null $journalArchive */
/** @var string|null $selectedType */
/** @var array<string,string>|null $projectNameBySlug */

$projectNameBySlug = $projectNameBySlug ?? [];
$journalPage = $journalPage ?? 1;
$journalTotalPages = $journalTotalPages ?? 1;
$journalTotalCount = $journalTotalCount ?? count($journal);
$selectedYear = $selectedYear ?? 'all';
$selectedProject = $selectedProject ?? 'all';
$searchQuery = $searchQuery ?? '';
$selectedType = $selectedType ?? 'all';
$journalArchive = $journalArchive ?? null;
$incompleteArchive = $journalArchive?->incomplete === true;
$hasActiveFilters = $selectedYear !== 'all' || $selectedProject !== 'all' || $selectedType !== 'all' || $searchQuery !== '';
// Facets count the entire available archive, not the current query.
// Avoid misleading counts on active filters without another database read.
$showArchiveFacetCounts = !$hasActiveFilters;

if ($journalArchive !== null) {
    $journalYears = $journalArchive->years;
    $journalProjects = $journalArchive->projects;
    $journalTypes = $journalArchive->types;
    $allCount = $journalArchive->allCount;
} else {
    $sourceForCounts = $allJournal ?? $journal;
    $journalYears = [];
    $journalProjects = [];
    $journalTypes = [];
    foreach ($sourceForCounts as $entry) {
        $year = substr((string)($entry['published_at'] ?? ''), 0, 4);
        if (preg_match('/^\d{4}$/D', $year) === 1) {
            $journalYears[$year] = ($journalYears[$year] ?? 0) + 1;
        }
        $type = JournalQuery::entryType($entry);
        $journalTypes[$type] = ($journalTypes[$type] ?? 0) + 1;
        $proj = (string)($entry['project'] ?? '');
        if ($proj !== '') {
            $journalProjects[$proj] = ($journalProjects[$proj] ?? 0) + 1;
        }
    }
    krsort($journalYears, SORT_NUMERIC);
    ksort($journalProjects);
    $allCount = count($sourceForCounts);
}
?>
<section class="page-hero shell">
    <h1><?= $lang->value('Vývojový deník', 'Development journal') ?></h1>
    <p><?= $lang->value('Změny, výsledky a otevřené otázky.', 'Changes, results and open questions.') ?></p>
    <div class="page-hero-links">
        <a class="inline-link" href="<?= $lang->path('/now') ?>"><?= $lang->value('Poslední změny', 'Recent changes') ?>&nbsp;<span aria-hidden="true">↗</span></a>
    </div>
</section>

<section class="section shell journal-layout" data-journal-filter aria-labelledby="journal-archive-title">
    <div class="journal-controls">
        <h2 id="journal-archive-title"><?= $lang->value('Archiv zápisků', 'Journal archive') ?></h2>
        <?php if ($incompleteArchive): ?>
        <p class="notice" role="status"><?= $lang->value('Některé uložené zápisky teď nejsou dostupné. Zobrazené výsledky mohou být neúplné.', 'Some stored notes are temporarily unavailable. The displayed results may be incomplete.') ?></p>
        <?php endif; ?>
        <form class="journal-server-filter" method="get" action="<?= $lang->path('/journal') ?>">
            <label class="journal-search" data-journal-search-control>
                <span><?= $lang->value('Hledat v zápiscích', 'Search entries') ?></span>
                <input type="search" name="q" value="<?= Html::escape($searchQuery) ?>" data-journal-search aria-describedby="journal-search-help" placeholder="<?= $lang->value('Projekt, změna nebo téma…', 'Project, change or topic…') ?>">
            </label>
            <p class="journal-filter-help" id="journal-search-help"><?= $lang->value('Hledá česky i anglicky.', 'Searches Czech and English.') ?></p>
            <div class="journal-project-filter" data-journal-project-control>
                <label>
                    <span><?= $lang->value('Projekt', 'Project') ?></span>
                    <select name="project" data-journal-project aria-label="<?= $lang->value('Filtrovat podle projektu', 'Filter by project') ?>">
                    <option value="all"<?= $selectedProject === 'all' ? ' selected' : '' ?>><?= $lang->value('Všechny projekty', 'All projects') ?><?php if ($showArchiveFacetCounts): ?> (<?= $allCount ?>)<?php endif; ?></option>
                    <?php foreach ($journalProjects as $pSlug => $pCount): ?>
                    <option value="<?= Html::escape($pSlug) ?>"<?= $selectedProject === $pSlug ? ' selected' : '' ?>><?= Html::escape(JournalFeed::projectLabel($pSlug, $projectNameBySlug, $lang)) ?><?php if ($showArchiveFacetCounts): ?> (<?= $pCount ?>)<?php endif; ?></option>
                    <?php endforeach; ?>
                    <?php if ($selectedProject !== 'all' && !array_key_exists($selectedProject, $journalProjects)): ?>
                    <option value="<?= Html::escape($selectedProject) ?>" selected><?= Html::escape(JournalFeed::projectLabel($selectedProject, $projectNameBySlug, $lang)) ?></option>
                    <?php endif; ?>
                    </select>
                </label>
            </div>
            <label class="journal-type-filter">
                <span><?= $lang->value('Typ změny', 'Change type') ?></span>
                <select name="type">
                    <option value="all"<?= $selectedType === 'all' ? ' selected' : '' ?>><?= $lang->value('Všechny typy', 'All types') ?></option>
                    <?php foreach (JournalQuery::TYPES as $kind): ?>
                    <?php if (($journalTypes[$kind] ?? 0) === 0 && $selectedType !== $kind) { continue; } ?>
                    <option value="<?= Html::escape($kind) ?>"<?= $selectedType === $kind ? ' selected' : '' ?>><?= Html::escape(JournalFeed::typeLabel($kind, $lang)) ?><?php if ($showArchiveFacetCounts): ?> (<?= Html::escape((string)($journalTypes[$kind] ?? 0)) ?>)<?php endif; ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <?php if ($selectedYear !== 'all'): ?>
            <input type="hidden" name="year" value="<?= Html::escape($selectedYear) ?>">
            <?php endif; ?>
            <button class="btn btn-ghost btn-sm" type="submit"><?= $lang->value('Použít filtry', 'Apply filters') ?></button>
            <?php if ($hasActiveFilters): ?>
            <a class="journal-reset" href="<?= Html::escape(JournalFeed::filteredUrl($lang, 'all', 'all', '', 1, 'all')) ?>"><?= $lang->value('Zrušit všechny filtry', 'Clear all filters') ?></a>
            <?php endif; ?>
        </form>
        <?php
        $journalYearUrl = static fn(string $year): string => JournalFeed::filteredUrl(
            $lang, $year, $selectedProject, $searchQuery, 1, $selectedType,
        );
        ?>
        <div class="lab-tabs journal-year-filter" role="group" aria-label="<?= $lang->value('Filtrovat deník podle roku', 'Filter journal by year') ?>">
            <a class="tab<?= $selectedYear === 'all' ? ' active' : '' ?>" href="<?= Html::escape($journalYearUrl('all')) ?>" data-journal-year="all"<?= $selectedYear === 'all' ? ' aria-current="page"' : '' ?>><?= $lang->value('Všechny roky', 'All years') ?><?php if ($showArchiveFacetCounts): ?> <span><?= $allCount ?></span><?php endif; ?></a>
            <?php foreach ($journalYears as $year => $count): ?>
            <a class="tab<?= $selectedYear === (string)$year ? ' active' : '' ?>" href="<?= Html::escape($journalYearUrl((string)$year)) ?>" data-journal-year="<?= Html::escape($year) ?>"<?= $selectedYear === (string)$year ? ' aria-current="page"' : '' ?>><?= Html::escape($year) ?><?php if ($showArchiveFacetCounts): ?> <span><?= $count ?></span><?php endif; ?></a>
            <?php endforeach; ?>
            <?php if ($selectedYear !== 'all' && !array_key_exists($selectedYear, $journalYears)): ?>
            <a class="tab active" href="<?= Html::escape($journalYearUrl($selectedYear)) ?>" data-journal-year="<?= Html::escape($selectedYear) ?>" aria-current="page"><?= Html::escape($selectedYear) ?></a>
            <?php endif; ?>
        </div>
        <p class="journal-filter-count" data-journal-count role="status" aria-live="polite" aria-atomic="true"><?= Html::escape(JournalFeed::entryCountLabel($journalTotalCount, $lang)) ?></p>
        <a class="inline-link" href="<?= $lang->path('/feed.xml') ?>"><?= $lang->value('Odebírat přes RSS', 'Follow via RSS') ?>&nbsp;<span aria-hidden="true">↗</span></a>
    </div>

    <div class="journal-timeline">
        <p class="empty-state" data-journal-empty<?= $journal !== [] ? ' hidden' : '' ?>><?= $incompleteArchive
            ? $lang->value('Žádný dostupný zápisek neodpovídá tomuto výběru.', 'No available entries match this selection.')
            : $lang->value('Pro tenhle výběr nejsou žádné zápisky.', 'No entries match this selection.') ?></p>
        <?php foreach ($journal as $entry):
            $source = Html::safeUrl((string)($entry['source_url'] ?? ''));
            $entryId = JournalFeed::entryId($entry);
            $legacyId = !isset($entry['id']) && is_string($entry['published_at'] ?? null) && is_string($entry['title_en'] ?? null)
                ? JournalFeed::legacyTitleHashId($entry)
                : null;
            $date = substr((string)($entry['published_at'] ?? ''), 0, 10);
            $category = (string)($entry['category'] ?? '');
            $projectSlug = (string)($entry['project'] ?? '');
            $category = JournalFeed::categoryLabel($category, $lang);
        ?>
        <article class="timeline-item" id="<?= Html::escape($entryId) ?>" data-journal-entry data-year="<?= Html::escape(substr($date, 0, 4)) ?>" data-project="<?= Html::escape($projectSlug) ?>"<?= $legacyId !== null && $legacyId !== $entryId ? ' data-legacy-id="' . Html::escape($legacyId) . '"' : '' ?>>
            <?php if ($legacyId !== null && $legacyId !== $entryId): ?>
            <span id="<?= Html::escape($legacyId) ?>" class="visually-hidden" aria-hidden="true"></span>
            <?php endif; ?>
            <header class="journal-entry-meta">
                <time datetime="<?= Html::escape($date) ?>"><?= Html::escape($date) ?></time>
                <?php if ($projectSlug !== '' && $projectSlug !== 'open-source'): ?>
                <?php if (isset($projectNameBySlug[$projectSlug])): ?>
                <a class="journal-project-tag" href="<?= $lang->path('/projects/' . $projectSlug) ?>"><?= Html::escape($projectNameBySlug[$projectSlug]) ?>&nbsp;<span aria-hidden="true">↗</span></a>
                <?php else: ?>
                <span class="journal-project-tag"><?= Html::escape(JournalFeed::projectLabel($projectSlug, $projectNameBySlug, $lang)) ?></span>
                <?php endif; ?>
                <?php endif; ?>
                <span class="category"><?= Html::escape($category) ?></span>
                <?php if (JournalQuery::entryType($entry) !== 'note'): ?><span class="journal-kind"><?= Html::escape(JournalFeed::typeLabel(JournalQuery::entryType($entry), $lang)) ?></span><?php endif; ?>
            </header>
            <div class="journal-title-row">
                <h3><a href="<?= $lang->path('/journal/' . $entryId) ?>"><?= Html::identifierText((string)$entry['title_' . $lang->code]) ?></a></h3>
                <button type="button" class="anchor-copy-btn" hidden data-copy-anchor="<?= Html::escape($entryId) ?>" data-copy-url="<?= Html::escape($lang->path('/journal/' . $entryId)) ?>" aria-label="<?= $lang->value('Kopírovat odkaz na zápisek', 'Copy link to entry') ?>" title="<?= $lang->value('Kopírovat odkaz', 'Copy link') ?>"><span class="anchor-icon" aria-hidden="true">#</span></button>
            </div>
            <p><?= Html::inlineCode((string)$entry['body_' . $lang->code]) ?></p>
            <?php if ($source !== '#'): ?>
                <?php if (str_starts_with($source, 'http')): ?>
                <a class="inline-link" href="<?= Html::escape($source) ?>" target="_blank" rel="noopener noreferrer"><?= $lang->value('Původní podklad', 'Original source') ?>&nbsp;<span aria-hidden="true">↗</span></a>
                <?php else: ?>
                <a class="inline-link" href="<?= $lang->path($source) ?>"><?= $lang->value('O projektu', 'About the project') ?>&nbsp;<span aria-hidden="true">↗</span></a>
                <?php endif; ?>
            <?php endif; ?>
        </article>
        <?php endforeach; ?>

        <?php if ($journalTotalPages > 1): ?>
        <?php
        $journalPageUrl = static fn(int $target): string => JournalFeed::filteredUrl(
            $lang, $selectedYear, $selectedProject, $searchQuery, $target, $selectedType,
        );
        ?>
        <nav class="journal-pagination" aria-label="<?= $lang->value('Stránkování deníku', 'Journal pagination') ?>">
            <?php if ($journalPage > 1): ?>
                <a class="btn btn-ghost btn-sm" href="<?= Html::escape($journalPageUrl($journalPage - 1)) ?>"><?= $lang->value('← Novější', '← Newer') ?></a>
            <?php endif; ?>
            <span><?= $lang->value('Strana ' . $journalPage . ' z ' . $journalTotalPages, 'Page ' . $journalPage . ' of ' . $journalTotalPages) ?></span>
            <?php if ($journalPage < $journalTotalPages): ?>
                <a class="btn btn-ghost btn-sm" href="<?= Html::escape($journalPageUrl($journalPage + 1)) ?>"><?= $lang->value('Starší →', 'Older →') ?></a>
            <?php endif; ?>
        </nav>
        <?php endif; ?>
    </div>
</section>
