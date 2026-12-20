<?php
declare(strict_types=1);
use App\Support\Html;
use App\Support\Language;
/** @var Language $lang */
/** @var App\Domain\Project $project */
/** @var list<array{slug:string,name:string,type:string}> $related */
/** @var list<App\Domain\EngineeringDecision> $decisions */
/** @var list<App\Domain\EngineeringClaim> $evidence */
require dirname(__DIR__) . '/element/portfolio_case_reading.php';
[$caseProblem, $caseApproach, $caseEvidence, $caseEvidenceCopy] = $caseReading;
$sourceHref = !$project->private && $project->repo !== '' ? Html::safeUrl($project->repo) : null;
$networkMapHref = $project->slug === 'home-infrastructure' ? $lang->path('/homelab#network-model') : null;
$featureHeading = $project->status === 'prototype'
    ? $lang->value('Oblasti, které prototyp zkoumá', 'Areas explored by the prototype')
    : $lang->value('Hlavní funkce', 'Key features');
$showFeatureList = $project->status !== 'record' && !in_array($project->slug, ['scan2cad', 'tiskov'], true);
$showDecisionSummary = $decisions !== [] && !in_array($project->slug, ['scan2cad', 'tiskov'], true);
$stackHeading = match ($project->slug) {
    'tiskov' => $lang->value('NÁVRHOVÁ SKLADBA', 'PROPOSED STACK'),
    'discord-bot' => $lang->value('TECHNOLOGIE PROVOZU', 'OPERATIONS STACK'),
    default => $lang->value('TECHNOLOGIE', 'TECH STACK'),
};
?>
<section class="page-hero shell project-detail-hero" data-case-status="<?= Html::escape($project->status) ?>">
    <div class="case-intro">
        <a class="back-link" href="<?= $lang->path('/projects') ?>"><?= $lang->value('← Všechny projekty', '← All projects') ?></a>
        <div class="detail-kicker">
            <span class="category"><?= Html::escape($project::categoryLabel($project->category, $lang)) ?></span>
            <span class="project-status-year">
                <span class="status <?= Html::escape($project->status) ?>"><?= Html::escape($project->statusLabel($lang)) ?></span>
                <span><?= Html::escape($project->year) ?></span>
            </span>
        </div>
        <h1><?= Html::escape($project->name) ?></h1>
        <p><?= Html::escape($project->summary($lang)) ?></p>
        <?php if ($sourceHref !== null && $sourceHref !== '#'): ?>
            <?php if ($project->latestPublicRelease !== '' && Html::safeUrl($project->releaseUrl) !== '#'): ?>
                <p class="project-release-meta">
                    <strong><?= $project->releaseCheckedAt !== null ? $lang->value('Poslední stabilní vydání při importu:', 'Latest stable release at import:') : $lang->value('Doložené vydání:', 'Reviewed release:') ?></strong>
                    <a href="<?= Html::escape($project->releaseUrl) ?>" target="_blank" rel="noopener noreferrer"><?= Html::escape($project->latestPublicRelease) ?>&nbsp;↗</a>
                    · <time datetime="<?= Html::escape($project->latestPublicReleaseDate) ?>"><?= Html::escape($project->latestPublicReleaseDate) ?></time>
                    <?php if ($project->releaseCheckedAt !== null): ?>
                        · <?= $lang->value('Ověřeno', 'Checked') ?> <?= Html::escape($project->releaseCheckedAt) ?> UTC
                    <?php else: ?>
                        · <?= $lang->value('historický podklad', 'historical evidence') ?>
                    <?php endif; ?>
                </p>
            <?php elseif ($project->releaseCheckedAt !== null): ?>
                <p class="project-release-meta"><?= $lang->value('Při posledním importu nebylo dostupné stabilní vydání.', 'No stable release was available at the last import.') ?> <?= Html::escape($project->releaseCheckedAt) ?> UTC</p>
            <?php endif; ?>
        <?php endif; ?>
        <div class="detail-links">
            <?php if ($sourceHref !== null): ?>
                <a class="btn btn-primary" href="<?= Html::escape($sourceHref) ?>" target="_blank" rel="noopener noreferrer"><?= $lang->value('Otevřít zdrojový kód', 'View source code') ?>&nbsp;<span aria-hidden="true">↗</span></a>
            <?php endif; ?>
            <?php if ($networkMapHref !== null): ?>
                <a class="btn btn-primary" href="<?= Html::escape($networkMapHref) ?>"><?= $lang->value('Prozkoumat mapu závislostí', 'Explore the dependency map') ?> <span aria-hidden="true">↓</span></a>
            <?php endif; ?>
            <?php if ($project->slug === 'discord-bot'): ?>
                <a class="btn btn-primary" href="<?= $lang->path('/homelab#node-pi') ?>"><?= $lang->value('Zobrazit Raspberry Pi v mapě sítě', 'View Raspberry Pi on network map') ?> <span aria-hidden="true">→</span></a>
            <?php endif; ?>
            <?php if ($project->slug === 'scan2cad'): ?>
                <a class="btn btn-primary" href="<?= $lang->path('/decisions#scan-to-cad-boundary') ?>"><?= $lang->value('Technické rozhodnutí: Mesh vs CAD', 'Engineering decision: Mesh vs CAD') ?> <span aria-hidden="true">→</span></a>
                <a class="btn btn-ghost" href="<?= $lang->path('/maker') ?>"><?= $lang->value('Přehled 3D projektů', '3D projects overview') ?></a>
            <?php elseif ($project->slug === 'tiskov'): ?>
                <a class="btn btn-primary" href="<?= $lang->path('/decisions#slicing-worker') ?>"><?= $lang->value('Technické rozhodnutí: Asynchronní slicing', 'Engineering decision: Async slicing') ?> <span aria-hidden="true">→</span></a>
                <a class="btn btn-ghost" href="<?= $lang->path('/maker') ?>"><?= $lang->value('Přehled 3D projektů', '3D projects overview') ?></a>
            <?php endif; ?>
            <?php if (in_array($project->slug, ['woodbound', 'shpotify', 'softwareinc-multiplayer'], true)): ?>
                <a class="btn btn-primary" href="<?= $lang->path('/connections#map-project-' . $project->slug) ?>"><?= $lang->value('Zobrazit v tematické skupině', 'View in project group') ?> <span aria-hidden="true">→</span></a>
            <?php endif; ?>
            <?php if ($project->slug === 'local-ai-hub'): ?>
                <a class="inline-link" href="#hub-preview-title"><?= $lang->value('Jak nástroj funguje', 'How the tool works') ?> <span aria-hidden="true">↓</span></a>
                <a class="inline-link" href="#ai-context-playground"><?= $lang->value('Context Playground', 'Context Playground') ?> <span aria-hidden="true">↓</span></a>
            <?php endif; ?>
            <?php if ($project->slug === 'scan2cad'): ?>
                <a class="inline-link" href="#mesh-to-cad-explorer"><?= $lang->value('Mesh to CAD Explorer', 'Mesh to CAD Explorer') ?> <span aria-hidden="true">↓</span></a>
            <?php endif; ?>
            <?php if ($project->slug === 'harfusha-lab'): ?>
                <a class="inline-link" href="#request-lifecycle-lab"><?= $lang->value('Request Lifecycle Lab', 'Request Lifecycle Lab') ?> <span aria-hidden="true">↓</span></a>
                <a class="inline-link" href="#database-concurrency-lab"><?= $lang->value('Database Concurrency Lab', 'Database Concurrency Lab') ?> <span aria-hidden="true">↓</span></a>
            <?php endif; ?>
            <?php if ($project->slug === 'mutaui'): ?>
                <a class="inline-link" href="#mutaui-preview-title"><?= $lang->value('Snímky aplikace', 'Application screenshots') ?> <span aria-hidden="true">↓</span></a>
            <?php endif; ?>
            <?php if ($project->slug === 'woodbound'): ?>
                <a class="inline-link" href="#project-source-visual-title"><?= $lang->value('Vývojový záběr', 'Development capture') ?> <span aria-hidden="true">↓</span></a>
            <?php endif; ?>
        </div>
    </div>
 </section>
<?php require dirname(__DIR__) . '/element/project_case_overview.php'; ?>
<details class="case-evidence-details shell">
        <summary><?= Html::escape($caseEvidence) ?> · <?= $lang->value('Otevřít podrobné podklady a omezení', 'Open detailed evidence and limits') ?></summary>
    <section class="case-evidence" aria-labelledby="case-evidence-title">
        <h2 id="case-evidence-title"><?= Html::escape($caseEvidence) ?></h2>
        <p><?= Html::escape($caseEvidenceCopy) ?></p>
        <?php if (!empty($evidence)): ?>
        <div class="evidence-ledger" aria-label="<?= $lang->value('Strukturovaný registr ověřitelných důkazů', 'Structured verifiable evidence ledger') ?>">
            <h3 class="evidence-ledger-title"><?= $lang->value('Ověřitelná technická tvrzení a podklady', 'Verifiable technical claims and evidence') ?></h3>
            <div class="evidence-items">
                <?php foreach ($evidence as $claim): ?>
                <div class="evidence-record" data-claim-id="<?= Html::escape($claim->id) ?>">
                    <p class="evidence-claim-text"><strong><?= $lang->value('Tvrzení:', 'Claim:') ?></strong> <?= Html::escape($lang->value($claim->claim['cs'], $claim->claim['en'])) ?></p>
                    <ul class="evidence-list">
                        <?php foreach ($claim->evidence as $item): ?>
                        <?php
                        $kindLabel = match ($item->kind) {
                            'source' => $lang->value('Zdrojový kód', 'Source code'),
                            'unit_test' => $lang->value('Jednotkový test', 'Unit test'),
                            'integration_test' => $lang->value('Integrační test', 'Integration test'),
                            'benchmark' => $lang->value('Benchmark', 'Benchmark'),
                            'release' => $lang->value('Vydání', 'Release'),
                            'runtime' => $lang->value('Provozní ověření', 'Runtime check'),
                            'external_merge' => $lang->value('Přijatý příspěvek', 'Merged contribution'),
                            'simulation' => $lang->value('Simulace', 'Simulation'),
                            'design' => $lang->value('Návrh', 'Design'),
                            default => $lang->value('Neověřeno', 'Unverified'),
                        };
                        $method = $lang->value($item->methodCs ?? $item->method, $item->methodEn ?? $item->method);
                        $limitations = $lang->code === 'cs'
                            ? ($item->limitationsCs ?? $item->limitations)
                            : ($item->limitationsEn ?? $item->limitations);
                        ?>
                        <li class="evidence-item status-<?= Html::escape($item->verificationStatus) ?> kind-<?= Html::escape($item->kind) ?>">
                            <div class="evidence-item-header">
                                <span class="badge badge-kind"><?= Html::escape($kindLabel) ?></span>
                                <span class="badge badge-status"><?= $item->verificationStatus === 'verified' ? $lang->value('Podklad ověřen', 'Evidence checked') : $lang->value('Podklad neověřen', 'Evidence unverified') ?></span>
                                <?php if ($item->revision !== null): ?>
                                <code class="evidence-revision"><?= Html::escape($item->revision) ?></code>
                                <?php endif; ?>
                                <?php if ($item->verifiedAt !== null): ?>
                                <time class="evidence-date" datetime="<?= Html::escape($item->verifiedAt) ?>"><?= Html::escape($item->verifiedAt) ?></time>
                                <?php endif; ?>
                            </div>
                            <p class="evidence-method"><?= Html::inlineCode($method) ?></p>
                            <?php if ($limitations !== []): ?>
                            <div class="evidence-limitations">
                                <span class="limitation-label"><?= $lang->value('Rozsah a omezení:', 'Scope & limitations:') ?></span>
                                <ul>
                                    <?php foreach ($limitations as $limitation): ?>
                                    <li><?= Html::inlineCode($limitation) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                            <?php endif; ?>
                            <?php if ($item->sourceUrl !== null): ?>
                            <a class="evidence-source-link inline-link" href="<?= Html::escape(Html::safeUrl($item->sourceUrl)) ?>" target="_blank" rel="noopener noreferrer">
                                <?= $lang->value('Otevřít veřejný zdrojový odkaz', 'Open public source link') ?>&nbsp;↗
                            </a>
                            <?php endif; ?>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </section>
    </details>
<nav class="shell case-navigation" aria-label="<?= $project->status === 'record' ? $lang->value('Obsah záznamu', 'On this record') : $lang->value('Obsah případové studie', 'On this case study') ?>">
    <a href="#project-overview"><?= $lang->value('Přehled', 'Overview') ?></a>
    <a href="#case-evidence-title"><?= $lang->value('Důkazy a omezení', 'Evidence and limits') ?></a>
    <?php if ($project->slug === 'local-ai-hub'): ?>
    <a href="#ai-context-playground"><?= $lang->value('Context Playground', 'Context Playground') ?></a>
    <?php endif; ?>
    <?php if ($project->slug === 'scan2cad'): ?>
    <a href="#mesh-to-cad-explorer"><?= $lang->value('CAD Explorer', 'CAD Explorer') ?></a>
    <?php endif; ?>
    <?php if ($project->slug === 'harfusha-lab'): ?>
    <a href="#request-lifecycle-lab"><?= $lang->value('Lifecycle Lab', 'Lifecycle Lab') ?></a>
    <a href="#database-concurrency-lab"><?= $lang->value('Concurrency Lab', 'Concurrency Lab') ?></a>
    <?php endif; ?>
</nav>
<?php if ($project->slug === 'local-ai-hub'): ?>
<section class="shell project-preview project-preview--single" aria-labelledby="hub-preview-title">
 <div class="project-preview-copy">
  <span class="eyebrow"><?= $lang->value('JAK NÁSTROJ PRACUJE', 'HOW THE TOOL WORKS') ?></span>
  <h2 id="hub-preview-title"><?= $lang->value('Od dotazu k části zdrojového kódu', 'From a question to relevant source code') ?></h2>
  <ol>
   <li><?= $lang->value('Index projektu zpřístupní symboly a jejich umístění.', 'The project index makes symbols and their locations searchable.') ?></li>
   <li><?= $lang->value('Dotaz vybere relevantní soubory nebo přesné úseky.', 'A query selects relevant files or exact source slices.') ?></li>
   <li><?= $lang->value('Výstup odkáže zpět na nalezený kód; další syntéza je volitelná.', 'The result links back to the source; further synthesis is optional.') ?></li>
  </ol>
  <a class="inline-link" href="https://github.com/Harfusha/local-ai-hub" target="_blank" rel="noopener noreferrer"><?= $lang->value('Repozitář a dokumentace na GitHubu', 'Repository and documentation on GitHub') ?>&nbsp;↗</a>
 </div>
</section>
<?php require dirname(__DIR__) . '/element/lab_context.php'; ?>
<?php endif; ?>
<?php if ($project->slug === 'harfusha-lab'): ?>
<?php require dirname(__DIR__) . '/element/lab_lifecycle.php'; ?>
<?php require dirname(__DIR__) . '/element/lab_concurrency.php'; ?>
<?php endif; ?>
<?php if ($project->slug === 'mutaui'): ?>
<section class="shell project-preview" aria-labelledby="mutaui-preview-title">
 <div class="project-preview-copy">
  <span class="eyebrow"><?= $lang->value('POHLED DO APLIKACE', 'INSIDE THE APPLICATION') ?></span>
  <h2 id="mutaui-preview-title"><?= $lang->value('Přesměrování portů v MutaUI', 'Sessions and services in MutaUI') ?></h2>
  <p><?= $lang->value('V rozhraní poznáš, odkud a kam relace přesměrovává provoz a v jakém je stavu. Snímek pochází z offline dema s ukázkovými daty a vypnutým ovládáním.', 'See the sync and forwarding sessions, the daemon and system resources in one window. This screenshot is from an offline demo with sample data and disabled actions.') ?></p>
  <a class="inline-link" href="https://github.com/Harfusha/MutaUI/blob/master/docs/screenshots.md" target="_blank" rel="noopener noreferrer"><?= $lang->value('Další snímky a jejich původ', 'More screenshots and their source') ?>&nbsp;↗</a>
 </div>
 <figure><picture>
  <source type="image/webp" srcset="<?= $lang->value('/assets/img/mutaui-forward-cs-dark.webp', '/assets/img/mutaui-overview-en-dark.webp') ?>">
  <img src="<?= $lang->value('/assets/img/mutaui-forward-cs-dark.png', '/assets/img/mutaui-overview-en-dark.png') ?>" width="1380" height="900" loading="lazy" alt="<?= $lang->value('MutaUI s ukázkovými relacemi přesměrování portů', 'MutaUI overview with sample sessions and charts') ?>">
 </picture><figcaption><?= $lang->value('MutaUI / offline demo / ukázková data', 'MutaUI / offline demo / synthetic data') ?></figcaption></figure>
</section>
<details class="shell project-gallery">
 <summary><?= $lang->value('Další snímek aplikace', 'Another application screenshot') ?></summary>
 <figure><picture>
  <source type="image/webp" srcset="<?= $lang->value('/assets/img/mutaui-overview-cs-light.webp', '/assets/img/mutaui-sync-en-light.webp') ?>">
  <img src="<?= $lang->value('/assets/img/mutaui-overview-cs-light.png', '/assets/img/mutaui-sync-en-light.png') ?>" width="1380" height="900" loading="lazy" alt="<?= $lang->value('Přehledové okno MutaUI s ukázkovými relacemi a grafy', 'MutaUI: sample synchronization session overview') ?>">
 </picture><figcaption><?= $lang->value('MutaUI / offline demo / ukázková data', 'MutaUI / offline demo / synthetic data') ?></figcaption></figure>
</details>
<section class="shell project-preview" aria-labelledby="mutaui-demo-title">
 <div class="project-preview-copy">
  <span class="eyebrow"><?= $lang->value('SKUTEČNÁ APLIKACE · OFFLINE DEMO', 'REAL APPLICATION · OFFLINE DEMO') ?></span>
  <h2 id="mutaui-demo-title"><?= $lang->value('Od přehledu k diagnostice', 'From overview to diagnostics') ?></h2>
  <p><?= $lang->value('Záznam MutaUI 9.6.0 ukazuje přehled relací a diagnostiku se dvěma nálezy a doporučeným bezpečným dalším krokem. Data jsou syntetická; demo běží offline a všechny operace jsou vypnuté.', 'This MutaUI 9.6.0 capture shows the session overview, then diagnostics with two findings and a recommended safe next step. Data is synthetic; the demo runs offline with all operations disabled.') ?></p>
 </div>
 <figure>
  <video controls playsinline preload="none" width="1280" height="812" poster="/assets/img/mutaui-demo-diagnostics-poster.webp" aria-label="<?= $lang->value('Záznam skutečné MutaUI: přehled a diagnostika s ukázkovými daty', 'Actual MutaUI recording: overview and diagnostics with sample data') ?>">
   <source src="/assets/video/mutaui-demo-v9.6.0.mp4" type="video/mp4">
  </video>
  <figcaption><?= $lang->value('MutaUI 9.6.0 · skutečný záznam aplikace · syntetická data · všechny akce vypnuté', 'MutaUI 9.6.0 · actual application capture · synthetic data · all actions disabled') ?></figcaption>
 </figure>
</section>
<?php endif; ?>
<?php
$sourceVisual = match ($project->slug) {
    'woodbound' => [
        '/assets/img/woodbound-region-development.png', '/assets/img/woodbound-region-development.webp', 1280, 720,
        $lang->value('Pracovní podoba lesní oblasti', 'Development scene: forest region'),
        $lang->value('Záběr z vývoje mapy zachycuje lesní oblast a jednu z tras.', 'This world-map development capture shows a forest region and one of its routes.'),
        $lang->value('Vývojový záběr z 8. 9. 2026.', 'Development capture from 8 Sep 2026.'),
        $lang->value('Vývojový záběr Woodboundu: lesní krajina a cesta', 'Woodbound development capture: forest landscape and road'),
    ],
    default => null,
};
if ($sourceVisual !== null):
    [$visualSrc, $visualWebp, $visualWidth, $visualHeight, $visualTitle, $visualDescription, $visualCaption, $visualAlt] = $sourceVisual;
?>
<section class="shell project-preview project-source-visual" data-project-source-image aria-labelledby="project-source-visual-title">
 <div class="project-preview-copy"><span class="eyebrow"><?= $lang->value('OBRÁZEK Z PODKLADŮ', 'SOURCE IMAGE') ?></span><h2 id="project-source-visual-title"><?= Html::escape($visualTitle) ?></h2><p><?= Html::escape($visualDescription) ?></p></div>
 <figure><picture>
  <source type="image/webp" srcset="<?= Html::escape($visualWebp) ?>">
  <img src="<?= Html::escape($visualSrc) ?>" width="<?= $visualWidth ?>" height="<?= $visualHeight ?>" loading="lazy" alt="<?= Html::escape($visualAlt) ?>">
 </picture><figcaption><?= Html::escape($visualCaption) ?></figcaption></figure>
</section>
<?php endif; ?>
<?php if ($project->slug === 'scan2cad'): ?>
<?php require dirname(__DIR__) . '/element/lab_mesh2cad.php'; ?>
<?php endif; ?>
