<?php
declare(strict_types=1);
use App\Support\Language;
use App\Support\Html;
/** @var list<App\Domain\Project> $projects */
/** @var Language $lang */
?>
<section class="page-hero shell maker-hero">
    <div>
        <p class="eyebrow"><?= $lang->value('3D SKENOVÁNÍ · PŘÍPRAVA TISKU', '3D SCANNING · PRINT PREPARATION') ?></p>
        <h1><?= $lang->value('Dva samostatné projekty pro práci s 3D modely.', 'Two separate projects for working with 3D models.') ?></h1>
        <p><?= $lang->value('Jeden zkoumá rekonstrukci CAD modelu ze skenu. Druhý navrhuje, jak oddělit příjem tiskové poptávky od jejího zpracování.', 'One explores CAD reconstruction from a scan. The other proposes separating print-request intake from processing.') ?></p>
    </div>
    <figure class="maker-visual">
        <img src="/assets/img/scale-studio.webp" width="1448" height="1086" loading="lazy" alt="<?= $lang->value('Ilustrace oranžového dílu a posuvného měřítka', 'Illustration of an orange part and a caliper') ?>">
        <figcaption><?= $lang->value('Ilustrace, nikoli výsledek měření nebo skenování.', 'Illustration, not a measurement or scan result.') ?></figcaption>
    </figure>
</section>
<section class="section shell maker-workflow" aria-labelledby="maker-projects-title">
    <h2 id="maker-projects-title"><?= $lang->value('Dva odlišné projekty', 'Two distinct projects') ?></h2>
    <div class="maker-project-grid">
        <?php foreach ($projects as $project): ?>
        <?php if (!in_array($project->slug, ['scan2cad', 'tiskov'], true)) { continue; } ?>
        <article>
            <div class="maker-project-meta"><strong><?= Html::escape($project->name) ?></strong><span class="status <?= Html::escape($project->status) ?>"><?= Html::escape($project->statusLabel($lang)) ?></span></div>
            <h3><?= $project->slug === 'scan2cad' ? $lang->value('Od skenu k pracovnímu CAD modelu', 'From scan to a working CAD model') : $lang->value('Přijmout poptávku, zpracovat ji později', 'Accept a request, process it later') ?></h3>
            <p><?= Html::escape($project->summary($lang)) ?></p>
            <a class="inline-link" href="<?= Html::escape($lang->path('/projects/' . $project->slug)) ?>"><?= $lang->value('Rozsah a stav projektu', 'Project scope and status') ?> <span aria-hidden="true">↗</span></a>
        </article>
        <?php endforeach; ?>
    </div>
</section>
<section class="shell section reading-footer" aria-labelledby="maker-decisions-title">
    <div>
        <h2 id="maker-decisions-title"><?= $lang->value('Technická rozhodnutí v 3D projektech', 'Engineering decisions in 3D projects') ?></h2>
        <p><?= $lang->value('Proč polygonová síť není parametrický CAD model a proč má být příprava tisku oddělena od webového serveru.', 'Why a polygon mesh is not a parametric CAD model and why print slicing belongs off the web tier.') ?></p>
    </div>
    <a class="inline-link" href="<?= $lang->path('/decisions') ?>"><?= $lang->value('Prohlédnout technická rozhodnutí', 'Browse engineering decisions') ?> <span aria-hidden="true">↗</span></a>
</section>
