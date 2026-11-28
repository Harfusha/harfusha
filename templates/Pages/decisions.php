<?php
declare(strict_types=1);

use App\Domain\EngineeringDecision;
use App\Support\Html;
use App\Support\Language;

/** @var Language $lang */
/** @var list<EngineeringDecision> $decisions */
/** @var list<App\Domain\Project>|null $projects */
$projects = $projects ?? [];
$projectNameBySlug = [];
foreach ($projects as $project) {
    $projectNameBySlug[$project->slug] = $project->name;
}
$alternatives = [
  'local-ai-routing' => ['name' => 'GitHub Copilot repository context', 'url' => 'https://docs.github.com/en/enterprise-cloud%40latest/copilot/concepts/prompting-and-context/repository-indexing', 'summary' => $lang->value('Umí indexovat repozitář a odpovídat nad jeho strukturou. To je plnohodnotná alternativa pro mnoho běžných codebase dotazů.', 'Indexes repositories and answers about their structure. A valid alternative for many everyday codebase questions.'), 'scope' => $lang->value('Local AI Hub zkoumá lokální MCP pracovní tok: preprocessing, deterministické podklady a koordinaci napříč klienty. Zdroje neobsahují srovnávací test dokazující převahu.', 'Local AI Hub explores a local MCP workflow: preprocessing, deterministic evidence and coordination across clients. The sources contain no benchmark proving it is better.')],
  'mutaui-native' => [
    'name' => 'Mutagen CLI / Mutagen GUI',
    'url' => 'https://github.com/ryonwhyte/sitepact-mutagen-gui',
    'links' => [
      ['name' => 'Mutagen CLI', 'url' => 'https://mutagen.io/'],
      ['name' => 'Mutagen GUI', 'url' => 'https://github.com/ryonwhyte/sitepact-mutagen-gui'],
    ],
    'summary' => $lang->value('Samotný Mutagen už nabízí sync i forwarding; existuje také samostatné desktopové GUI pro správu session.', 'Mutagen already provides sync and forwarding; a separate desktop GUI for session management also exists.'),
    'scope' => $lang->value('MutaUI zkouší nativní Qt workflow nad Mutagen CLI. Není doloženo, že existující GUI nevyhovovalo konkrétní potřebě.', 'MutaUI explores a native Qt workflow over Mutagen CLI. The sources do not show that the existing GUI failed a specific need.'),
  ],
  'home-infrastructure-as-code' => [
    'name' => 'Ansible CLI / AWX',
    'url' => 'https://docs.ansible.com/projects/awx/en/latest/index.html',
    'links' => [
      ['name' => 'Ansible CLI', 'url' => 'https://docs.ansible.com/'],
      ['name' => 'AWX', 'url' => 'https://docs.ansible.com/projects/awx/en/latest/index.html'],
    ],
    'summary' => $lang->value('Playbooky jdou spouštět přímo přes Ansible CLI; AWX přidává webové spouštění, přístupová práva a historii úloh.', 'Playbooks run directly through Ansible CLI; AWX adds web execution, permissions and job history.'),
    'scope' => $lang->value('Podklady ukazují Ansible se Semaphore. Nepotřebuju proto vymýšlet vlastní automatizační platformu; otázka je bezpečné přizpůsobení konkrétním hostům.', 'Sources show Ansible with Semaphore. There is no reason to invent an automation platform; the work is adapting it safely to these hosts.'),
  ],
  'scan-to-cad-boundary' => [
    'name' => 'Autodesk ReCap Pro / Geomagic Design X',
    'url' => 'https://www.autodesk.com/products/recap/overview/',
    'links' => [
      ['name' => 'Autodesk ReCap Pro', 'url' => 'https://www.autodesk.com/products/recap/overview/'],
      ['name' => 'Geomagic Design X', 'url' => 'https://www.3dsystems.com/software/geomagic-design-x'],
    ],
    'summary' => $lang->value('ReCap pokrývá práci se skeny a fotogrammetrií; Geomagic Design X převádí data skenů na editovatelné CAD modely.', 'ReCap covers scan and photogrammetry workflows; Geomagic Design X converts scan data into editable CAD models.'),
    'scope' => $lang->value('Scan2CAD připravuje pracovní CAD modely, ale výsledek nepovažuje za metrologicky certifikovaný. Tato volba neprokazuje, že komerční nástroje jsou nedostatečné.', 'Scan2CAD builds CAD candidates but does not treat the result as metrology-certified. This choice does not establish that commercial tools are inadequate.'),
  ],
  'slicing-worker' => ['name' => 'Craftcloud', 'url' => 'https://support.craftcloud3d.com/en/articles/210-how-does-craftcloud-work-and-what-services-are-provided', 'summary' => $lang->value('Craftcloud už řeší nahrání 3D modelu, volbu technologie, srovnání nabídek i objednávku.', 'Craftcloud already handles 3D model upload, technology selection, quote comparison and ordering.'), 'scope' => $lang->value('Tiskov zatím navrhuje lokální frontu a samostatné zpracování modelu na Raspberry Pi. Není doloženo, že vlastní aplikace přináší zákazníkovi něco navíc.', 'Tiskov is still a proposal for a local queue and separate model processing on a Raspberry Pi. There is no evidence that a custom app adds value for a customer.')],
  'woodbound-world-first' => [
    'name' => 'Unity Terrain Tools / MapMagic 2',
    'url' => 'https://assetstore.unity.com/packages/tools/terrain/mapmagic-2-165180',
    'links' => [
      ['name' => 'Unity Terrain Tools', 'url' => 'https://unity.com/features/terrain-tools'],
      ['name' => 'MapMagic 2', 'url' => 'https://assetstore.unity.com/packages/tools/terrain/mapmagic-2-165180'],
    ],
    'summary' => $lang->value('Unity rozšiřuje tvorbu terénu a MapMagic generuje procedurální mapy, terén i další prvky světa.', 'Unity extends terrain authoring and MapMagic generates procedural maps, terrain and world elements.'),
    'scope' => $lang->value('Woodbound řeší i herní pravidla a použitelné trasy; zdroj ale zatím nedokládá přijatý hratelný svět. Nástroje pro terén jsou přirozená alternativa pro samotné tvoření krajiny.', 'Woodbound also deals with game rules and traversable routes; source does not yet prove an accepted playable world. Terrain tools are the natural alternative for landscape authoring itself.'),
  ],
  'spotify-multi-tenancy' => ['name' => 'Spotify Jam', 'url' => 'https://newsroom.spotify.com/2026-01-07/listening-activity-request-to-jam-messages-updates/', 'summary' => $lang->value('Jam už umožňuje více lidem přidávat skladby do sdílené fronty a poslouchat spolu.', 'Jam already lets multiple people add tracks to a shared queue and listen together.'), 'scope' => $lang->value('Zdroj Shpotify ukazuje verzování a idempotentní změny fronty. Neprokazuje, že Jam tuto potřebu nepokrývá; projekt je rozpracovaná technická varianta.', 'Shpotify source shows queue versioning and idempotent updates. It does not prove Jam fails this use case; this is an in-progress technical alternative.')],
  'softwareinc-agreement-boundary' => ['name' => $lang->value('Vestavěný multiplayer ve hře Software Inc.', 'Software Inc. built-in multiplayer'), 'url' => 'https://store.steampowered.com/app/362620/Software_Inc/', 'summary' => $lang->value('Hra už nabízí online i LAN co-op a PvP. Pro samotnou společnou hru tedy mod není potřeba.', 'The game already offers online and LAN co-op and PvP. The mod is not needed just to play together.'), 'scope' => $lang->value('Mod přidává aplikační dohody, role a ochranu proti opakovanému zpracování. Kandidát ověřil pouze úzký běh a obnovu syntetických cílů; hraní s lidmi zůstává neověřené.', 'The mod adds application-level agreements, roles and replay-safe processing. A candidate only checked a narrow run and recovery of synthetic targets; playing with people remains unverified.')],
];
$decisionStatusLabels = [
  'documented' => $lang->value('Doloženo ve zdroji', 'Documented in source'),
  'prototype' => $lang->value('Ověřuje prototyp', 'Being tested in a prototype'),
  'planned' => $lang->value('Plán', 'Planned'),
];
$decisionChapters = [
  'documented' => [
    $lang->value('Volby popsané ve zdroji', 'Choices described in source'),
    $lang->value('Repozitář popisuje zvolenou cestu i její cenu. Je to důkaz záměru a architektury, ne automatické potvrzení živého provozu.', 'The repository describes the chosen path and its cost. That documents intent and architecture; it does not automatically prove live operation.'),
  ],
  'prototype' => [
    $lang->value('Návrhy a prototypy v ověřování', 'Designs and prototypes under review'),
    $lang->value('Tady zdroj ukazuje návrh nebo prototyp. Otevřená zůstává fyzická kontrola, přijatá herní smyčka nebo ověření v běhu.', 'Here the source shows a design or prototype. Physical review, an accepted gameplay loop or runtime verification remains open.'),
  ],
  'planned' => [
    $lang->value('Další plánované otázky', 'Questions planned for later'),
    $lang->value('Nápady, u kterých zatím není hotová volba ani ověřovací důkaz.', 'Ideas without a settled choice or verification evidence yet.'),
  ],
];
$decisionsByStatus = [];
$decisionProjects = array_values(array_unique(array_map(static fn(EngineeringDecision $d): string => $d->project, $decisions)));
sort($decisionProjects);
foreach ($decisions as $decision) {
  $decisionsByStatus[$decision->status][] = $decision;
}
?>
<section class="page-hero shell">
  <h1><?= $lang->value('Technická rozhodnutí', 'Engineering decisions') ?></h1>
  <p><?= $lang->value('Proč jsem v MutaUI zachoval Mutagen CLI? Kdy se u domácích služeb vyplatí Ansible? Rozklikni rozhodnutí a porovnej možnosti, které dávaly smysl.',
      'Why does MutaUI keep using the Mutagen CLI? When is Ansible worth the setup for home services? Open a decision to see what I chose and what the alternatives offered.') ?></p>
</section>
<section class="shell decision-principle" aria-label="<?= $lang->value('Pravidlo pro vlastní projekty', 'Rule for custom projects') ?>">
  <span class="eyebrow"><?= $lang->value('SOUČASNÉ ROZHODOVACÍ PRAVIDLO', 'PRESENT DECISION RULE') ?></span>
  <p><?= $lang->value('Když existuje hotový nástroj, začínám u něj. Vlastní architekturu stavím jen tehdy, když existující řešení narážejí na limity, nebo když vlastní implementace přináší měřitelnou spolehlivost, bezpečnost a výkon.', 'When an established tool exists, I start with it. I build custom architecture only when existing solutions hit architectural limits, or when custom implementation delivers measurable reliability, security, and performance.') ?></p>
</section>
<section class="shell section" data-decision-browser>
  <div class="filter-bar">
    <label class="search-field"><span class="visually-hidden"><?= $lang->value('Hledat rozhodnutí', 'Search decisions') ?></span>
      <span aria-hidden="true">⌕</span><input data-search type="search" placeholder="<?= $lang->value('Najít problém, projekt nebo technologii…', 'Find a problem, project or technology…') ?>">
    </label>
    <select data-decision-status aria-label="<?= $lang->value('Stav rozhodnutí','Decision status') ?>">
      <option value="all"><?= $lang->value('Všechny stavy', 'All statuses') ?></option>
      <option value="documented"><?= $lang->value('Zdokumentovaná architektura', 'Documented architecture') ?></option>
      <option value="prototype"><?= $lang->value('Prototyp / rozpracováno', 'Prototype / in progress') ?></option>
      <option value="planned"><?= $lang->value('Plán', 'Planned') ?></option>
    </select>
    <select data-decision-project aria-label="<?= $lang->value('Projekt', 'Project') ?>">
      <option value="all"><?= $lang->value('Všechny projekty', 'All projects') ?></option>
      <?php foreach ($decisionProjects as $dProj): ?>
      <option value="<?= Html::escape($dProj) ?>"><?= Html::escape($projectNameBySlug[$dProj] ?? $dProj) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-ghost btn-sm" type="button" data-filter-reset hidden><?= $lang->value('Vymazat filtry', 'Clear filters') ?></button>
    <span class="filter-count" data-count role="status" aria-live="polite" aria-atomic="true"><?= count($decisions) ?> <?= $lang->value('rozhodnutí','decisions') ?></span>
  </div>
  <div class="decision-chapters">
    <?php foreach ($decisionChapters as $status => [$chapterTitle, $chapterCopy]): $records = $decisionsByStatus[$status] ?? []; if ($records === []) continue; ?>
    <section class="decision-chapter" data-filter-group="<?= Html::escape($status) ?>" aria-labelledby="decision-chapter-<?= Html::escape($status) ?>">
      <header><div><span class="eyebrow"><?= Html::escape($decisionStatusLabels[$status] ?? $status) ?></span><h2 id="decision-chapter-<?= Html::escape($status) ?>"><?= Html::escape($chapterTitle) ?></h2><p><?= Html::escape($chapterCopy) ?></p></div><strong><?= count($records) ?><span><?= $lang->value('ZÁZNAMY', 'RECORDS') ?></span></strong></header>
      <div class="decision-grid">
    <?php foreach ($records as $decision): $alternativePreview = $alternatives[$decision->id] ?? null; ?>
      <details class="decision-card" id="<?= Html::escape($decision->id) ?>" data-decision data-status="<?= Html::escape($decision->status) ?>" data-project="<?= Html::escape($decision->project) ?>"
        data-search-text="<?= Html::escape($decision->project.' '.$decision->title($lang).' '.$decision->context($lang).' '.$decision->choice($lang)) ?>">
        <summary>
          <strong><?= Html::escape($decision->title($lang)) ?></strong>
          <span class="decision-context"><?= Html::escape($decision->context($lang)) ?></span>
          <span class="decision-quick-choice"><span><?= $lang->value('VOLBA', 'CHOICE') ?></span><?= Html::escape($decision->choice($lang)) ?></span>
          <?php if ($alternativePreview !== null): ?><span class="decision-quick-alternative"><span><?= $lang->value('ALTERNATIVA', 'ALTERNATIVE') ?></span><?= Html::escape($alternativePreview['name']) ?></span><?php endif; ?>
          <span class="decision-more"><?= $lang->value('Kompromis a podklady', 'Trade-offs and evidence') ?> <span aria-hidden="true">+</span></span>
        </summary>
        <div class="decision-detail">
          <div><span class="eyebrow">01 / <?= $lang->value('PROBLÉM', 'PROBLEM') ?></span><p><?= Html::escape($decision->context($lang)) ?></p></div>
          <?php if ($alternativePreview !== null): $alternative = $alternativePreview; ?>
          <div class="decision-alternative">
            <span class="eyebrow">02 / <?= $lang->value('REÁLNÁ ALTERNATIVA', 'REAL ALTERNATIVE') ?></span>
            <p>
              <?php if (!empty($alternative['links'])): ?>
                <?php
                  $renderedLinks = [];
                  foreach ($alternative['links'] as $link) {
                      $renderedLinks[] = '<a href="' . Html::escape($link['url']) . '" target="_blank" rel="noopener noreferrer">' . Html::escape($link['name']) . ' ↗</a>';
                  }
                  echo implode(' · ', $renderedLinks);
                ?>
              <?php else: ?>
                <a href="<?= Html::escape($alternative['url']) ?>" target="_blank" rel="noopener noreferrer"><?= Html::escape($alternative['name']) ?> ↗</a>
              <?php endif; ?>
              · <?= Html::escape($alternative['summary']) ?>
            </p>
          </div>
          <?php endif; ?>
          <div><span class="eyebrow">03 / <?= $lang->value('PODKLADY A EVIDENCE', 'EVIDENCE & SOURCES') ?></span><p><?= Html::escape($decision->evidence($lang)) ?></p></div>
          <div><span class="eyebrow">04 / <?= $lang->value('VOLBA ARCHITEKTURY', 'ARCHITECTURE CHOICE') ?></span><p><?= Html::escape($decision->choice($lang)) ?></p></div>
          <div><span class="eyebrow">05 / <?= $lang->value('KOMPROMIS A CENA', 'TRADE-OFF & COST') ?></span><p><?= Html::escape($decision->tradeoff($lang)) ?></p></div>
          <div><span class="eyebrow">06 / <?= $lang->value('VÝSLEDEK NEBO MEZERA', 'RESULT OR GAP') ?></span><p><?= Html::escape($alternativePreview['scope'] ?? $decision->choice($lang)) ?></p></div>
          <div class="decision-actions">
            <a class="inline-link" href="<?= $lang->path('/projects/'.$decision->project) ?>"><?= $lang->value('Otevřít případovou studii','Read the related case study') ?> ↗</a>
            <button type="button" class="btn btn-ghost btn-sm anchor-copy-btn" data-copy-anchor="<?= Html::escape($decision->id) ?>" aria-label="<?= $lang->value('Kopírovat odkaz na rozhodnutí', 'Copy link to decision') ?>"><span class="anchor-icon" aria-hidden="true">#</span> <?= $lang->value('Kopírovat odkaz', 'Copy link') ?></button>
          </div>
        </div>
      </details>
    <?php endforeach; ?>
      </div>
    </section>
    <?php endforeach; ?>
  </div>
  <p class="empty-state hidden" data-empty><?= $lang->value('Žádné rozhodnutí neodpovídá filtru.', 'No decisions match this filter.') ?></p>
  <div class="notice note-info"><strong><?= $lang->value('Rozhodnutí a výsledky', 'Decisions and results') ?></strong>
    <p><?= $lang->value('U každého rozhodnutí je uvedený podklad a jeho hranice. Pro srovnání toho, kam se projekty skutečně dostaly, použijte přehled výsledků.',
    'Each decision identifies its supporting evidence and its limits. The project results compare how far the individual projects progressed.') ?></p>
    <a class="inline-link" href="<?= $lang->path('/connections') ?>"><?= $lang->value('Skupiny projektů', 'Project groups') ?></a>
  </div>
</section>
