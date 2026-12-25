<?php
declare(strict_types=1);

use App\Domain\Project;
use App\Support\Html;
use App\Support\Language;

/** @var Language $lang */
/** @var list<Project> $projects */
$categories = array_unique(array_map(static fn (Project $project): string => $project->category, $projects));
$stages = [];
foreach ($projects as $item) {
    $stages[$item->status] = $item->statusLabel($lang);
}
?>
<section class="page-hero shell">
    <h1><?= $lang->value('Projekty', 'Projects') ?></h1>
    <p><?= $lang->value('Vývojářské nástroje, domácí infrastruktura, 3D modelování a hry.', 'Developer tools, home infrastructure, 3D modelling and games.') ?></p>
    <div class="page-hero-links">
        <a class="inline-link" href="<?= $lang->path('/connections') ?>"><?= $lang->value('Skupiny projektů', 'Project groups') ?>&nbsp;<span aria-hidden="true">↗</span></a>
        <a class="inline-link" href="<?= $lang->path('/decisions') ?>"><?= $lang->value('Technická rozhodnutí k projektům', 'Engineering decisions behind projects') ?>&nbsp;<span aria-hidden="true">↗</span></a>
    </div>
</section>

<section class="section shell portfolio-catalog-browser" data-project-browser>
    <div class="filter-bar" data-js-filter-controls hidden>
        <label class="search-field">
            <span class="visually-hidden"><?= $lang->value('Hledat projekt', 'Search projects') ?></span>
            <span aria-hidden="true">⌕</span>
            <input type="search" placeholder="<?= $lang->value('Hledat podle názvu nebo technologie…', 'Search by name or technology…') ?>" data-search autocomplete="off">
        </label>
        <select data-filter aria-label="<?= $lang->value('Kategorie', 'Category') ?>">
            <option value="all"><?= $lang->value('Všechny kategorie', 'All categories') ?></option>
            <?php foreach ($categories as $category): ?>
            <option value="<?= Html::escape(strtolower($category)) ?>"><?= Html::escape(Project::categoryLabel($category, $lang)) ?></option>
            <?php endforeach; ?>
        </select>
        <select data-stage aria-label="<?= $lang->value('Fáze projektu', 'Project stage') ?>">
            <option value="all"><?= $lang->value('Všechny fáze', 'All stages') ?></option>
            <?php foreach ($stages as $stage => $label): ?>
            <option value="<?= Html::escape($stage) ?>"><?= Html::escape($label) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-ghost btn-sm" type="button" data-filter-reset hidden><?= $lang->value('Vymazat filtry', 'Clear filters') ?></button>
        <span class="filter-count" data-count role="status" aria-live="polite" aria-atomic="true"><?= count($projects) ?> <?= $lang->value('projektů', 'projects') ?></span>
    </div>
    <div class="project-grid" data-results>
        <?php foreach ($projects as $project): ?>
            <?php require dirname(__DIR__) . '/element/portfolio_project_card.php'; ?>
        <?php endforeach; ?>
    </div>
    <p class="empty-state hidden" data-empty><?= $lang->value('Žádný projekt neodpovídá hledání.', 'No projects match your search.') ?></p>
</section>
<section class="shell section reading-footer" aria-labelledby="catalog-next-title">
    <div>
        <h2 id="catalog-next-title"><?= $lang->value('Stavy projektů', 'Project stages') ?></h2>
        <p><?= $lang->value('Návrh: plán. Prototyp: ověřování funkce. Vydání balíčku není totéž co ověřený běh na zařízení.', 'Proposal: a plan. Prototype: exploring a feature. A published package is not the same as a verified run on a device.') ?></p>
    </div>
    <a class="inline-link" href="<?= $lang->path('/connections') ?>"><?= $lang->value('Prohlédnout tematické skupiny', 'Browse topic groups') ?>&nbsp;<span aria-hidden="true">↗</span></a>
</section>
