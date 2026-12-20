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
    <p><?= $lang->value('Od nástrojů pro vývojáře po 3D tisk a hry. U každého projektu popisuji problém, zvolené řešení a co se zatím podařilo ověřit.', 'From developer tools to 3D printing and games. Each project explains the problem, my approach and what I’ve verified so far.') ?></p>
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
        <h2 id="catalog-next-title"><?= $lang->value('Jak číst stav projektů', 'How to read project status') ?></h2>
        <p><?= $lang->value('Návrh popisuje zamýšlený postup. Prototyp ověřuje vybranou funkci. U vydaných nástrojů rozlišuji dostupnost balíčku a ověřený běh na zařízení.', 'A proposal describes a plan. A prototype explores a specific feature. For released tools, I distinguish published packages from verified runs on a device.') ?></p>
    </div>
    <a class="inline-link" href="<?= $lang->path('/connections') ?>"><?= $lang->value('Prohlédnout tematické skupiny', 'Browse topic groups') ?>&nbsp;<span aria-hidden="true">↗</span></a>
</section>
