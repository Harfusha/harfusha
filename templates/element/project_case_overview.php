<?php
use App\Support\Html;
?>
<section class="section shell project-case" id="project-overview" aria-label="<?= $project->status === 'record' ? $lang->value('Přehled záznamu', 'Record overview') : $lang->value('Přehled studie', 'Case study overview') ?>"><div class="case-main"><?php if ($project->problem($lang) !== ''): ?><div class="case-block"><h2><?= Html::escape($caseProblem) ?></h2><p><?= Html::escape($project->problem($lang)) ?></p></div><?php endif; ?><?php if ($project->solution($lang) !== ''): ?><div class="case-block"><h2><?= Html::escape($caseApproach) ?></h2><p><?= Html::escape($project->solution($lang)) ?></p></div><?php endif; ?><?php if ($showFeatureList): ?><div class="case-block"><h2><?= Html::escape($featureHeading) ?></h2><ul class="feature-list"><?php foreach ($project->localizedFeatures($lang) as $feature): ?><li><?= Html::escape($feature) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
</div><div class="case-sidebar"><div class="sidebar-panel"><span class="eyebrow"><?= Html::escape($stackHeading) ?></span><div class="stack-list stack-large"><?php foreach ($project->stack as $tech): ?><span><?= Html::escape($tech) ?></span><?php endforeach; ?></div></div><?php if ($related !== []): ?><div class="sidebar-panel"><span class="eyebrow"><?= $lang->value('PROPOJENÉ PROJEKTY','RELATED PROJECTS') ?></span><ul class="service-list"><?php foreach ($related as $item): ?><li><a class="inline-link" href="<?= $lang->path('/projects/'.$item['slug']) ?>"><?= Html::escape($item['name']) ?></a><small> · <?= Html::escape(App\Domain\ProjectConnections::label($item['type'], $lang)) ?></small></li><?php endforeach; ?></ul><a class="inline-link" href="<?= $lang->path('/connections') ?>"><?= $lang->value('Prohlédnout skupiny projektů','Browse project groups') ?>&nbsp;↗</a></div><?php endif; ?><?php if ($showDecisionSummary): ?><div class="sidebar-panel"><span class="eyebrow"><?= $lang->value('ARCHITEKTURA A KOMPROMISY','ARCHITECTURE & TRADE-OFFS') ?></span>
<?php foreach ($decisions as $decision): ?><div class="decision-summary"><h3><?= Html::escape($decision->title($lang)) ?></h3><p><?= Html::escape($decision->choice($lang)) ?></p><p><strong><?= $lang->value("Kompromis: ", "Trade-off: ") ?></strong><?= Html::escape($decision->tradeoff($lang)) ?></p><small><?= Html::escape($decision->evidence($lang)) ?></small></div><?php endforeach; ?>
<a class="inline-link" href="<?= $lang->path('/decisions') ?>"><?= $lang->value('Všechna technická rozhodnutí','All engineering decisions') ?>&nbsp;↗</a></div><?php endif; ?>
<?php if (in_array($project->slug, ['scan2cad', 'tiskov'], true)): ?>
<div class="sidebar-panel">
    <span class="eyebrow"><?= $lang->value('KONTEXT PROJEKTU', 'PROJECT CONTEXT') ?></span>
    <p><?= $lang->value('Projekt je součástí tematického okruhu digitálního modelování a přípravy 3D tisku.', 'This project is part of the digital modeling and 3D printing preparation theme.') ?></p>
    <a class="inline-link" href="<?= $lang->path('/maker') ?>"><?= $lang->value('Přehled 3D projektů', '3D projects overview') ?>&nbsp;↗</a>
    <br>
    <a class="inline-link" href="<?= $lang->path('/decisions#' . ($project->slug === 'scan2cad' ? 'scan-to-cad-boundary' : 'slicing-worker')) ?>"><?= $lang->value('Technické rozhodnutí', 'Engineering decision') ?>&nbsp;↗</a>
</div>
<?php endif; ?>
<?php if ($project->slug === 'discord-bot'): ?>
<div class="sidebar-panel">
    <span class="eyebrow"><?= $lang->value('HOSTITELSKÁ INFRASTRUKTURA', 'HOST INFRASTRUCTURE') ?></span>
    <p><?= $lang->value('Provozní konfigurace definuje samostatnou systemd jednotku pod vyhrazeným systémovým účtem. Dostupné veřejné podklady nepotvrzují její aktuální běh.', 'The deployment configuration defines a separate systemd unit under a dedicated system account. Available public evidence does not confirm its current runtime state.') ?></p>
    <a class="inline-link" href="<?= $lang->path('/projects/home-infrastructure') ?>"><?= $lang->value('Projekt Home Infrastructure', 'Home Infrastructure project') ?>&nbsp;↗</a>
    <br>
    <a class="inline-link" href="<?= $lang->path('/homelab#node-pi') ?>"><?= $lang->value('Zobrazit Raspberry Pi v mapě sítě', 'View Raspberry Pi on network map') ?>&nbsp;↗</a>
</div>
<?php endif; ?>
</div></section>
