<?php
declare(strict_types=1);
use App\Support\Html;
use App\Support\Language;
/** @var Language $lang */
/** @var string $title */
/** @var string $description */
/** @var string $content */
/** @var string $route */
$route = $route ?? '/';
$otherLanguage = new Language($lang->code === 'en' ? 'cs' : 'en');
$languageHref = $route === '/journal'
    ? App\Domain\JournalFeed::filteredUrl($otherLanguage, $selectedYear ?? 'all', $selectedProject ?? 'all', $searchQuery ?? '', $journalPage ?? 1, $selectedType ?? 'all')
    : Html::path($otherLanguage->code, $route);
$nav = [
    ['projects', $lang->value('Projekty', 'Projects')],
    ['open-source', $lang->value('Open-source příspěvky', 'Open source contributions')],
    ['journal', $lang->value('Deník', 'Journal')],
    ['about', $lang->value('O mně', 'About me')],
];
$filteredJournal = $route === '/journal' && (
    ($selectedYear ?? 'all') !== 'all' || ($selectedProject ?? 'all') !== 'all' || ($searchQuery ?? '') !== '' || ($selectedType ?? 'all') !== 'all'
);
$canonicalQuery = $route === '/journal' && !$filteredJournal && ($journalPage ?? 1) > 1
    ? '?page=' . (int)$journalPage : '';
$fullUrl = rtrim((string)Cake\Core\Configure::read('App.fullBaseUrl', 'https://example.com'), '/') . $lang->path($route) . $canonicalQuery;
$ogImage = $ogImage ?? null;

if ($route === '/') {
    $ogImage = null;
} elseif ($route === '/homelab') {
    $ogImage = '/assets/img/home-network-model.png';
    $ogImageWidth = 1280;
    $ogImageHeight = 831;
    $ogImageAlt = $lang->value('Statický náhled kurátorované mapy domácí sítě', 'Static preview of the curated home-network map');
} elseif ($route === '/maker') {
    $ogImage = '/assets/img/scan2cad-studio.png';
    $ogImageWidth = 1380;
    $ogImageHeight = 900;
    $ogImageAlt = $lang->value('Maker – Scan2CAD a příprava 3D tisku', 'Maker – Scan2CAD and 3D print preparation');
}

if (isset($project) && $project instanceof App\Domain\Project) {
    if ($project->slug === 'local-ai-hub') {
        $ogImage = null;
    } elseif ($project->slug === 'mutaui') {
        $ogImage = $lang->code === 'cs' ? '/assets/img/mutaui-overview-cs-light.png' : '/assets/img/mutaui-overview-en-dark.png';
        $ogImageWidth = 1380;
        $ogImageHeight = 900;
        $ogImageAlt = $lang->value('MutaUI – synchronizace a přesměrování portů', 'MutaUI – sync and port forwarding');
    } elseif ($project->slug === 'woodbound') {
        $ogImage = '/assets/img/woodbound-region-development.png';
        $ogImageWidth = 1280;
        $ogImageHeight = 720;
        $ogImageAlt = $lang->value('Woodbound – vývojový záběr lesní krajiny', 'Woodbound – development capture');
    } elseif ($project->slug === 'scan2cad') {
        $ogImage = '/assets/img/scan2cad-studio.png';
        $ogImageWidth = 1380;
        $ogImageHeight = 900;
        $ogImageAlt = $lang->value('Scan2CAD Studio – rekonstrukce parametrických modelů ze skenu', 'Scan2CAD Studio – parametric CAD reconstruction from scan');
    } elseif ($project->slug === 'tiskov') {
        $ogImage = null;
        $ogImageWidth = null;
        $ogImageHeight = null;
        $ogImageAlt = null;
    } elseif (in_array($project->slug, ['home-infrastructure', 'discord-bot'], true)) {
        $ogImage = '/assets/img/home-network-model.png';
        $ogImageWidth = 1280;
        $ogImageHeight = 831;
        $ogImageAlt = $lang->value('Domácí infrastruktura a mapování služeb', 'Home infrastructure and service topology');
    } else {
        $ogImage = '/assets/img/developer-workbench.png';
        $ogImageWidth = 1380;
        $ogImageHeight = 900;
        $ogImageAlt = $project->name . ' – ' . $lang->value('inženýrský projekt Adama Halfara', 'engineering project by Adam Halfar');
    }
}

$suppressOgImage = $route === '/' || (isset($project) && $project instanceof App\Domain\Project && in_array($project->slug, ['tiskov', 'harfusha-lab', 'local-ai-hub'], true));

if ($ogImage === null && !$suppressOgImage) {
    $ogImage = '/assets/img/developer-workbench.png';
    $ogImageWidth = 1380;
    $ogImageHeight = 900;
    $ogImageAlt = $lang->value('Adam Halfar – inženýrské portfolio a backendové systémy', 'Adam Halfar – engineering portfolio and backend systems');
}

$fullOgImageUrl = ($ogImage === null || $suppressOgImage) ? null : (str_starts_with($ogImage, 'http') ? $ogImage : rtrim((string)Cake\Core\Configure::read('App.fullBaseUrl', 'https://example.com'), '/') . $ogImage);

$baseUrl = rtrim((string)Cake\Core\Configure::read('App.fullBaseUrl', 'https://example.com'), '/');
$jsonLdGraph = [
    [
        '@type' => 'Person',
        '@id' => $baseUrl . '/#person',
        'name' => 'Adam Halfar',
        'alternateName' => 'Harfusha',
        'url' => $baseUrl,
        'jobTitle' => $lang->value('Backendový vývojář', 'Backend Developer'),
        'sameAs' => [
            'https://github.com/Harfusha',
        ],
    ],
    [
        '@type' => 'WebSite',
        '@id' => $baseUrl . '/#website',
        'url' => $baseUrl,
        'name' => 'Harfusha Lab',
        'publisher' => [
            '@id' => $baseUrl . '/#person',
        ],
    ],
    [
        '@type' => 'WebPage',
        '@id' => $fullUrl,
        'url' => $fullUrl,
        'name' => $title,
        'description' => $description,
        'isPartOf' => [
            '@id' => $baseUrl . '/#website',
        ],
        'inLanguage' => $lang->code,
    ],
];

if (isset($project) && $project instanceof App\Domain\Project) {
    $hasPublicRepo = !$project->private && $project->repo !== '';
    $type = $hasPublicRepo ? 'SoftwareSourceCode' : (in_array($project->slug, ['tiskov', 'home-infrastructure'], true) ? 'CreativeWork' : 'SoftwareApplication');
    /** @var array<string,mixed> $softwareData */
    $softwareData = [
        '@type' => $type,
        'name' => $project->name,
        'description' => $project->summary($lang),
        'author' => [
            '@id' => $baseUrl . '/#person',
        ],
    ];
    if ($hasPublicRepo) {
        $softwareData['codeRepository'] = Html::safeUrl($project->repo);
    }
    if ($project->stack !== []) {
        $realLangs = ['PHP', 'Python', 'C#', '.NET', 'TypeScript', 'JavaScript', 'Go', 'C++', 'SQL', 'Bash', 'Shell'];
        $filtered = array_values(array_filter($project->stack, static fn(string $s): bool => in_array($s, $realLangs, true)));
        if ($filtered !== []) {
            $softwareData['programmingLanguage'] = implode(', ', $filtered);
        }
        $softwareData['keywords'] = implode(', ', $project->stack);
    }
    $jsonLdGraph[] = $softwareData;
}

$jsonLd = json_encode([
    '@context' => 'https://schema.org',
    '@graph' => $jsonLdGraph,
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
?>
<!doctype html>
<html lang="<?= Html::escape($lang->code) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="color-scheme" content="light dark">
  <meta name="theme-color" content="#f4f0e6">
  <script src="<?= Html::escape(Html::versionedAsset('assets/js/theme-init.js')) ?>"></script>
  <link rel="preload" href="/assets/fonts/inter-latin.woff2" as="font" type="font/woff2" crossorigin>
  <?php if ($lang->code === 'cs'): ?>
  <link rel="preload" href="/assets/fonts/inter-latin-ext.woff2" as="font" type="font/woff2" crossorigin>
  <?php endif; ?>
  <link rel="manifest" href="/manifest.webmanifest">
  <meta name="description" content="<?= Html::escape($description) ?>">
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="Harfusha Lab">
  <meta property="og:title" content="<?= Html::escape($title) ?>">
  <meta property="og:description" content="<?= Html::escape($description) ?>">
  <meta property="og:url" content="<?= Html::escape($fullUrl) ?>">
  <?php if ($fullOgImageUrl !== null): ?>
  <meta property="og:image" content="<?= Html::escape($fullOgImageUrl) ?>">
  <meta property="og:image:width" content="<?= Html::escape((string)$ogImageWidth) ?>">
  <meta property="og:image:height" content="<?= Html::escape((string)$ogImageHeight) ?>">
  <meta property="og:image:alt" content="<?= Html::escape((string)$ogImageAlt) ?>">
  <?php endif; ?>
  <meta property="og:locale" content="<?= $lang->code === 'cs' ? 'cs_CZ' : 'en_US' ?>">
  <meta name="twitter:card" content="<?= $fullOgImageUrl === null ? 'summary' : 'summary_large_image' ?>">
  <meta name="twitter:title" content="<?= Html::escape($title) ?>">
  <meta name="twitter:description" content="<?= Html::escape($description) ?>">
  <?php if ($fullOgImageUrl !== null): ?>
  <meta name="twitter:image" content="<?= Html::escape($fullOgImageUrl) ?>">
  <meta name="twitter:image:alt" content="<?= Html::escape((string)$ogImageAlt) ?>">
  <?php endif; ?>
  <?php if ($filteredJournal): ?><meta name="robots" content="noindex,follow"><?php endif; ?>
  <link rel="canonical" href="<?= Html::escape($fullUrl) ?>">
  <link rel="alternate" type="application/rss+xml" title="Harfusha Lab Journal" href="<?= $lang->path('/feed.xml') ?>">
  <link rel="alternate" hreflang="cs" href="<?= Html::escape(rtrim((string)Cake\Core\Configure::read('App.fullBaseUrl', 'https://example.com'), '/') . Html::path('cs',$route) . $canonicalQuery) ?>">
  <link rel="alternate" hreflang="en" href="<?= Html::escape(rtrim((string)Cake\Core\Configure::read('App.fullBaseUrl', 'https://example.com'), '/') . Html::path('en',$route) . $canonicalQuery) ?>">
  <link rel="alternate" hreflang="x-default" href="<?= Html::escape(rtrim((string)Cake\Core\Configure::read('App.fullBaseUrl', 'https://example.com'), '/') . Html::path('cs',$route) . $canonicalQuery) ?>">
  <link rel="icon" href="/assets/img/favicon.svg" type="image/svg+xml">
  <link rel="stylesheet" href="<?= Html::escape(Html::versionedAsset('assets/css/app.css')) ?>">
  <link rel="stylesheet" href="<?= Html::escape(Html::versionedAsset('assets/css/portfolio.css')) ?>">
  <?php if ($route === '/journal' || str_starts_with($route, '/journal/')): ?>
  <link rel="stylesheet" href="<?= Html::escape(Html::versionedAsset('assets/css/journal.css')) ?>">
  <?php endif; ?>
  <?php if (str_starts_with($route, '/projects/')): ?>
  <link rel="stylesheet" href="<?= Html::escape(Html::versionedAsset('assets/css/project-evidence.css')) ?>">
  <?php endif; ?>
  <?php if (in_array($route, ['/open-source', '/projects/local-ai-hub', '/projects/scan2cad', '/projects/harfusha-lab'], true)): ?>
  <link rel="stylesheet" href="<?= Html::escape(Html::versionedAsset('assets/css/labs.css')) ?>">
  <?php endif; ?>
  <script src="<?= Html::escape(Html::versionedAsset('assets/js/app.js')) ?>" defer></script>
  <?php if ($route === '/homelab'): ?>
  <script src="<?= Html::escape(Html::versionedAsset('assets/js/lab-core.js')) ?>" defer></script>
  <script src="<?= Html::escape(Html::versionedAsset('assets/js/homelab.js')) ?>" defer></script>
  <?php elseif (in_array($route, ['/open-source', '/projects/local-ai-hub', '/projects/scan2cad', '/projects/harfusha-lab'], true)): ?>
  <script src="<?= Html::escape(Html::versionedAsset('assets/js/labs.js')) ?>" defer></script>
  <?php endif; ?>
  <?php if ($jsonLd !== false): ?><script type="application/ld+json"><?= $jsonLd ?></script><?php endif; ?>
  <title><?= Html::escape($title) ?></title>
</head>
<body data-language="<?= Html::escape($lang->code) ?>">
<a class="skip-link" href="#main"><?= $lang->value('Přejít na obsah','Skip to content') ?></a>
<div class="site-backdrop" aria-hidden="true"></div>
<header class="site-header">
  <div class="header-inner shell">
    <a class="brand" href="<?= $lang->path() ?>" aria-label="<?= $lang->value('Adam Halfar – úvod', 'Adam Halfar home') ?>"><span class="brand-mark" aria-hidden="true">H</span><span>Harfusha</span></a>
    <nav class="desktop-nav" aria-label="<?= $lang->value('Hlavní navigace', 'Main navigation') ?>">
      <?php foreach ($nav as [$slug,$text]): ?>
      <a href="<?= $lang->path('/'.$slug) ?>" <?= str_starts_with($route, '/'.$slug) ? 'aria-current="page"' : '' ?>><?= Html::escape($text) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="header-actions">
      <a class="contact-link" href="mailto:portfolio@adam-halfar.cz"><?= $lang->value('Kontakt', 'Contact') ?></a>
      <button class="theme-toggle" type="button" data-theme-toggle hidden aria-label="<?= $lang->value('Světlý motiv', 'Light theme') ?>" title="<?= $lang->value('Přepnout světlý / tmavý režim', 'Toggle light / dark mode') ?>"><span class="theme-toggle-icon" aria-hidden="true">◐</span></button>
      <a class="lang-toggle" href="<?= Html::escape($languageHref) ?>" hreflang="<?= $otherLanguage->code ?>" aria-label="<?= $lang->value('EN – přepnout do angličtiny', 'CZ – switch to Czech') ?>"><?= $lang->code === 'en' ? 'CZ' : 'EN' ?></a>
      <a class="github-chip" href="https://github.com/Harfusha" target="_blank" rel="noopener noreferrer" aria-label="<?= $lang->value('GitHub – profil', 'GitHub profile') ?>">GitHub <span aria-hidden="true">↗</span></a>
    </div>
    <details class="mobile-menu"><summary aria-label="<?= $lang->value('Otevřít navigační nabídku','Open navigation menu') ?>"><span></span><span></span><span></span></summary>
      <nav aria-label="<?= $lang->value('Mobilní navigace', 'Mobile navigation') ?>">
        <?php foreach ($nav as [$slug,$text]): ?><a href="<?= $lang->path('/'.$slug) ?>" <?= str_starts_with($route, '/'.$slug) ? 'aria-current="page"' : '' ?>><?= Html::escape($text) ?></a><?php endforeach; ?>
        <a href="https://github.com/Harfusha" target="_blank" rel="noopener noreferrer"><?= $lang->value('Profil na GitHubu', 'GitHub profile') ?>&nbsp;<span aria-hidden="true">↗</span></a>
        <a href="mailto:portfolio@adam-halfar.cz"><?= $lang->value('Kontakt', 'Contact') ?></a>
        <a href="<?= $lang->path('/now') ?>" <?= $route === '/now' ? 'aria-current="page"' : '' ?>><?= $lang->value('Poslední změny', 'Recent changes') ?></a>
        <button class="theme-toggle" type="button" data-theme-toggle hidden aria-label="<?= $lang->value('Světlý motiv', 'Light theme') ?>" title="<?= $lang->value('Přepnout světlý / tmavý režim', 'Toggle light / dark mode') ?>"><span class="theme-toggle-icon" aria-hidden="true">◐</span><span class="theme-toggle-label"><?= $lang->value('Světlý motiv', 'Light theme') ?></span></button>
        <a class="lang-toggle" href="<?= Html::escape($languageHref) ?>" hreflang="<?= $otherLanguage->code ?>" aria-label="<?= $lang->value('EN – přepnout do angličtiny', 'CZ – switch to Czech') ?>"><?= $lang->code === 'en' ? 'CZ' : 'EN' ?></a>
      </nav>
    </details>
  </div>
</header>
<main id="main" tabindex="-1"><?= $this->fetch('content') ?></main>
<footer class="site-footer"><div class="shell footer-grid">
  <div><a class="brand" href="<?= $lang->path() ?>">Adam Halfar</a><p><?= $lang->value('Backendový vývoj v PHP a nástroje pro vývojáře', 'PHP backend development and developer tools') ?></p></div>
  <div><span class="eyebrow"><?= $lang->value('PROJEKTY A ARCHITEKTURA', 'PROJECTS & ARCHITECTURE') ?></span><a href="<?= $lang->path('/projects') ?>"><?= $lang->value('Katalog projektů', 'Project catalog') ?></a><a href="<?= $lang->path('/connections') ?>"><?= $lang->value('Projektové skupiny', 'Project groups') ?></a><a href="<?= $lang->path('/decisions') ?>"><?= $lang->value('Technická rozhodnutí', 'Engineering decisions') ?></a><a href="<?= $lang->path('/homelab') ?>"><?= $lang->value('Model domácí sítě', 'Home network model') ?></a><a href="<?= $lang->path('/maker') ?>"><?= $lang->value('3D skenování a tisk', '3D scanning and printing') ?></a></div>
  <div><span class="eyebrow"><?= $lang->value('VÝVOJ A AKTIVITA', 'DEVELOPMENT & ACTIVITY') ?></span><a href="<?= $lang->path('/journal') ?>"><?= $lang->value('Vývojový deník', 'Development journal') ?></a><a href="<?= $lang->path('/now') ?>"><?= $lang->value('Poslední změny', 'Recent changes') ?></a><a href="<?= $lang->path('/open-source') ?>"><?= $lang->value('Open-source příspěvky', 'Open source contributions') ?></a></div>
  <div><span class="eyebrow"><?= $lang->value('AUTOR A KONTAKT', 'AUTHOR & CONTACT') ?></span><a href="<?= $lang->path('/about') ?>"><?= $lang->value('O mně', 'About me') ?></a><a href="mailto:portfolio@adam-halfar.cz">portfolio@adam-halfar.cz</a><a href="https://github.com/Harfusha" target="_blank" rel="noopener noreferrer">GitHub @Harfusha <span aria-hidden="true">↗</span></a></div>
  <div class="footer-aside"><span>© <?= date('Y') ?> Adam Halfar</span> <button class="btn btn-ghost btn-sm" type="button" data-theme-reset hidden><?= $lang->value('Motiv podle systému', 'Use system theme') ?></button></div>
</div></footer>
</body></html>
