<?php
declare(strict_types=1);

use App\Domain\Project;
use App\Support\Html;
use App\Support\Language;

/** @var Project $project */
/** @var Language $lang */
?>
<article class="showcase-card">
    <?php if ($project->slug === 'local-ai-hub'): ?>
    <figure class="showcase-visual showcase-context">
        <span class="eyebrow"><?= $lang->value('DOTAZ', 'QUERY') ?></span>
        <code>LoginLimiter</code>
        <pre><code>code_index → src/Auth/LoginLimiter.php:6-12</code></pre>
        <figcaption><?= $lang->value('Deterministická ukázka z fixture repozitáře', 'Deterministic fixture repository example') ?></figcaption>
    </figure>
    <?php elseif ($project->slug === 'mutaui'): ?>
    <figure class="showcase-visual showcase-desktop">
        <picture>
            <source type="image/webp" srcset="<?= $lang->value('/assets/img/mutaui-overview-cs-light.webp', '/assets/img/mutaui-sync-en-light.webp') ?>">
            <img src="<?= $lang->value('/assets/img/mutaui-overview-cs-light.png', '/assets/img/mutaui-sync-en-light.png') ?>"
                width="1380" height="900" loading="lazy"
                alt="<?= $lang->value('Přehled synchronizačních relací a systémových prostředků v rozhraní MutaUI', 'Sync session overview and system resources in the MutaUI interface') ?>">
        </picture>
        <figcaption><?= $lang->value('Desktopové rozhraní · profily synchronizace Mutagen', 'Desktop interface · Mutagen sync profiles') ?></figcaption>
    </figure>
    <?php elseif ($project->slug === 'home-infrastructure'): ?>
    <figure class="showcase-visual showcase-topology">
        <img src="/assets/img/home-network-model.png" width="1280" height="831" loading="lazy" alt="<?= $lang->value('Topologický model domácí sítě s rolemi uzlů a závislostmi služeb', 'Home network topology model with node roles and service dependencies') ?>">
        <figcaption><?= $lang->value('Topologický model · závislosti služeb a uzlů', 'Topology model · service and node dependencies') ?></figcaption>
    </figure>
    <?php endif; ?>
    <div class="showcase-copy">
        <span class="category"><?= Html::escape(Project::categoryLabel($project->category, $lang)) ?></span>
        <h3><a href="<?= $lang->path('/projects/' . $project->slug) ?>"><?= Html::escape($project->name) ?>&nbsp;<span aria-hidden="true">↗</span></a></h3>
        <p class="showcase-summary"><?= Html::escape($project->summary($lang)) ?></p>
    </div>
</article>
