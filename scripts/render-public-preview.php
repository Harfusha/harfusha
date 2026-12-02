<?php
declare(strict_types=1);

/**
 * Offline view smoke renderer. Exercises real project templates without a CakePHP
 * runtime. It intentionally does not test controllers/ORM/HTTP or replace PHPUnit.
 * Run: php scripts/render-public-preview.php
 */
namespace Cake\Core {
    final class Configure
    {
        public static function read(string $key, mixed $fallback = null): mixed
        {
            return $key === 'App.fullBaseUrl' ? 'https://portfolio.invalid' : $fallback;
        }
    }
}
namespace {
    use App\Domain\JournalFeed;
    use App\Domain\JournalQuery;
    use App\Domain\Project;
    use App\Domain\ProjectCatalog;
    use App\Service\JournalReadService;
    use App\Support\Language;

    // Browser preview can run without ext-mbstring; production CakePHP cannot.
    if (!function_exists('mb_strlen')) {
        function mb_strlen(string $value, ?string $encoding = null): int { return strlen($value); }
    }
    $root = dirname(__DIR__);
    $_SERVER['DOCUMENT_ROOT'] = realpath($root . '/webroot') ?: $root . '/webroot';
    $previewDir = getenv('HAFRUSHA_PREVIEW_DIR');
    $previewDirIsAbsolute = $previewDir !== false && (str_starts_with($previewDir, DIRECTORY_SEPARATOR)
        || preg_match('~^[A-Za-z]:[\\\\/]~', $previewDir) === 1 || str_starts_with($previewDir, '\\\\'));
    $out = $previewDir === false || $previewDir === ''
        ? $root . '/tmp/public-preview'
        : ($previewDirIsAbsolute ? $previewDir : $root . '/' . $previewDir);
    $assertNoSymlinkPath = static function (string $path): void {
        $cursor = $path;
        while (true) {
            if (is_link($cursor)) {
                throw new \RuntimeException('Refusing preview path with symlink: ' . $cursor);
            }
            $parent = dirname($cursor);
            if ($parent === $cursor) {
                break;
            }
            $cursor = $parent;
        }
    };
    $assertNoHardlink = static function (string $path): void {
        clearstatcache(true, $path);
        $stats = is_file($path) ? stat($path) : false;
        if ($stats !== false && ($stats['nlink'] ?? 1) > 1) {
            throw new \RuntimeException('Refusing to overwrite hardlinked preview file: ' . $path);
        }
    };
    $ensureDirectory = static function (string $directory) use ($assertNoSymlinkPath): void {
        $assertNoSymlinkPath($directory);
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException('Cannot create preview directory');
        }
        $assertNoSymlinkPath($directory);
    };
    $writeFile = static function (string $path, string $contents) use ($ensureDirectory, $assertNoSymlinkPath, $assertNoHardlink): void {
        $ensureDirectory(dirname($path));
        $assertNoSymlinkPath($path);
        $assertNoHardlink($path);
        if (is_dir($path) || file_put_contents($path, $contents) === false) {
            throw new \RuntimeException('Cannot write preview file: ' . $path);
        }
    };
    $copyFile = static function (string $source, string $target) use ($ensureDirectory, $assertNoSymlinkPath, $assertNoHardlink): void {
        $ensureDirectory(dirname($target));
        $assertNoSymlinkPath($target);
        $assertNoHardlink($target);
        if (is_dir($target) || !copy($source, $target)) {
            throw new \RuntimeException('Cannot copy preview file: ' . $target);
        }
    };
    $ensureDirectory($out);
    $manifestPath = $out . '/.harfusha-preview-manifest.json';
    $previousManifest = is_file($manifestPath) ? json_decode((string)file_get_contents($manifestPath), true) : null;
    $manifestOwned = !is_link($manifestPath) && is_array($previousManifest)
        && ($previousManifest['generator'] ?? null) === 'harfusha-public-preview-v1'
        && is_array($previousManifest['pages'] ?? null);
    $previousPages = $manifestOwned && !array_is_list($previousManifest['pages']) ? $previousManifest['pages'] : [];
    $writeManifest = (!file_exists($manifestPath) && !is_link($manifestPath)) || $manifestOwned;
    $generatedPages = [];
    $relativePagePath = static fn (string $path): string => preg_replace('~/+~', '/', str_replace('\\', '/', ltrim(substr($path, strlen($out)), '/\\'))) ?? '';
    spl_autoload_register(static function (string $class) use ($root): void {
        if (!str_starts_with($class, 'App\\')) {
            return;
        }
        $file = $root . '/src/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    });

    final class OfflineView
    {
        private string $contents = '';

        public function fetch(string $block): string
        {
            return $block === 'content' ? $this->contents : '';
        }

        /** @param array<string,mixed> $variables */
        public function build(string $file, array $variables): string
        {
            extract($variables, EXTR_SKIP);
            ob_start();
            try {
                require $file;
                $this->contents = (string)ob_get_clean();
                ob_start();
                require dirname(__DIR__) . '/templates/layout/default.php';
                return (string)ob_get_clean();
            } catch (\Throwable $error) {
                ob_end_clean();
                throw $error;
            }
        }
    }

    set_error_handler(static function (int $level, string $message): never {
        throw new \ErrorException($message, 0, $level);
    });
    $catalog = new ProjectCatalog($root . '/data');
    $journalArchive = (new JournalReadService($catalog, false))->page(
        new JournalQuery(size: JournalQuery::PUBLIC_PAGE_SIZE),
    );
    $journalPage = [
        'journal' => $journalArchive->entries,
        'journalArchive' => $journalArchive,
        'journalPage' => $journalArchive->page,
        'journalTotalPages' => $journalArchive->pages,
        'journalTotalCount' => $journalArchive->total,
    ];
    $projects = $catalog->projects();
    $featured = array_values(array_filter($projects, static fn (Project $p): bool => $p->featured));
    $mergedPrCount = count(array_filter(
        $catalog->contributions(),
        static fn (array $entry): bool => ($entry['kind'] ?? null) === 'pr'
            && ($entry['state'] ?? null) === 'merged',
    ));
    $snapshotProvenance = [
        'source' => 'reviewed-snapshot',
        'last_sync' => null,
        'age_hours' => null,
        'is_stale' => false,
        'snapshot_date' => '2026-11-12',
        'is_expired' => false,
    ];
    $fixtures = [
        'home' => [
            'projects' => array_slice($featured, 0, 4),
            'projectCount' => count($projects),
            'mergedPrCount' => $mergedPrCount,
            'provenance' => $snapshotProvenance,
            'evidenceRegistry' => $catalog->evidence(),
            'journal' => $catalog->journal(),
            'recentRepos' => [
                [
                    'repository' => 'Harfusha/MutaUI',
                    'description' => 'Reviewed static snapshot (2026-11-12)',
                    'repo_url' => 'https://github.com/Harfusha/MutaUI',
                    'pushed_at' => '2026-11-12 18:53:55',
                ],
            ],
        ],
        'projects' => ['projects' => $projects, 'evidenceRegistry' => $catalog->evidence()],
        'connections' => ['projects' => $projects, 'edges' => $catalog->connections()],
        'decisions' => ['decisions' => $catalog->decisions()],
        'homelab' => ['nodes' => $catalog->topology(), 'flows' => $catalog->flows()],
        'maker' => ['projects' => $projects],
        'open-source' => [
            'activity' => $catalog->contributions(),
            'provenance' => $snapshotProvenance,
        ],
        'journal' => $journalPage,
        'now' => [
            'recentRepos' => [
                [
                    'repository' => 'Harfusha/MutaUI',
                    'description' => 'Reviewed static snapshot (2026-11-12)',
                    'repo_url' => 'https://github.com/Harfusha/MutaUI',
                    'pushed_at' => '2026-11-12 18:53:55',
                ],
            ],
            'journalEntries' => $catalog->journal(),
            'activity' => $catalog->contributions(),
            'provenance' => $snapshotProvenance,
        ],
        'about' => [],
    ];
    $count = 0;
    $metadata = [
        'home' => [['Adam Halfar | PHP a vývojářské nástroje', 'Adam Halfar | PHP and developer tools'], ['Portfolio Adama Halfara: projekty v PHP a CakePHP, příspěvky do open-source knihoven a nástroje pro vývoj i provoz.', 'Adam Halfar’s portfolio: PHP and CakePHP projects, open-source contributions, and tools for development and operations.']],
        'projects' => [['Projekty | Harfusha', 'Projects | Harfusha'], ['Případové studie vývojářských nástrojů, infrastruktury a technických prototypů.', 'Case studies in developer tools, infrastructure and engineering prototypes.']],
        'connections' => [['Skupiny projektů | Harfusha', 'Project groups | Harfusha'], ['Tematický přehled projektů a jejich současné fáze.', 'A thematic index of projects and their current stages.']],
        'homelab' => [['Mapa závislostí domácí sítě | Harfusha', 'Home network dependency map | Harfusha'], ['Prozkoumej dokumentovaná zařízení, služby a dopady výpadků.', 'Explore documented devices, services and outage impacts.']],
        'decisions' => [['Technická rozhodnutí | Harfusha Lab', 'Engineering decisions | Harfusha Lab'], ['Důvody, kompromisy a ověřitelné limity návrhu skutečných projektů.', 'Rationale, trade-offs and stated limitations behind real projects.']],
        'maker' => [['3D skeny a příprava tisku | Harfusha', '3D Scanning and Print Preparation | Harfusha'], ['Dva samostatné projekty: rekonstrukce CAD modelu ze skenu a návrh služby pro poptávky 3D tisku.', 'Two separate projects: CAD reconstruction from a scan and a proposed service for 3D-print requests.']],
        'open-source' => [['Open-source příspěvky | Harfusha Lab', 'Open Source | Harfusha Lab'], ['Vybrané pull requesty a hlášení chyb do open-source projektů.', 'Selected pull requests and bug reports in open-source projects.']],
        'journal' => [['Vývojový deník | Harfusha Lab', 'Development Journal | Harfusha Lab'], ['Poznámky k opravám, novým funkcím a technickým rozhodnutím.', 'Notes on fixes, new features and engineering decisions.']],
        'now' => [['Co se změnilo | Harfusha', 'What’s Changed | Harfusha'], ['Přehled posledních zaznamenaných změn veřejných repozitářů.', 'A view of the latest recorded changes in public repositories.']],
        'about' => [['O mně | Harfusha Lab', 'About | Harfusha Lab'], ['Adam Halfar, backendový vývojář se zaměřením na PHP a CakePHP.', 'Adam Halfar, a backend developer focused on PHP and CakePHP.']],
    ];
    foreach (['cs', 'en'] as $code) {
        $language = new Language($code);
        foreach ($fixtures as $template => $data) {
            $route = $template === 'home' ? '/' : '/' . $template;
            $dir = $out . '/' . $code . '/' . ($template === 'home' ? '' : $template);
            $ensureDirectory($dir);
            $html = (new OfflineView())->build($root . '/templates/Pages/' . ($template === 'open-source' ? 'open_source' : $template) . '.php', [
                'lang' => $language, 'route' => $route,
                'title' => $language->value(...$metadata[$template][0]),
                'description' => $language->value(...$metadata[$template][1]), ...$data,
            ]);
            $writeFile($dir . '/index.html', $html);
            $generatedPages[$relativePagePath($dir . '/index.html')] = hash('sha256', $html);
            $count++;
        }
        $writeFile($out . '/' . $code . '/feed.xml', JournalFeed::render('https://portfolio.invalid', $language, $catalog->journal()));
        foreach ($catalog->journal() as $entry) {
            $entryId = JournalFeed::entryId($entry);
            $dir = $out . '/' . $code . '/journal/' . $entryId;
            $ensureDirectory($dir);
            $html = (new OfflineView())->build($root . '/templates/Pages/journal_entry.php', [
                'lang' => $language,
                'route' => '/journal/' . $entryId,
                'title' => (string)$entry['title_' . $code],
                'description' => mb_substr((string)$entry['body_' . $code], 0, 160, 'UTF-8'),
                'entry' => $entry,
                'entryId' => $entryId,
            ]);
            $writeFile($dir . '/index.html', $html);
            $generatedPages[$relativePagePath($dir . '/index.html')] = hash('sha256', $html);
            $count++;
        }
        foreach ($projects as $project) {
            $dir = $out . '/' . $code . '/projects/' . $project->slug;
            $ensureDirectory($dir);
            $relations = [];
            foreach ($catalog->connections() as $edge) {
                if ($edge['from'] !== $project->slug && $edge['to'] !== $project->slug) {
                    continue;
                }
                $other = $edge['from'] === $project->slug ? $edge['to'] : $edge['from'];
                $related = $catalog->find($other);
                if ($related !== null) {
                    $relations[] = ['slug' => $other,'name' => $related->name,'type' => $edge['type']];
                }
            }
            $html = (new OfflineView())->build($root . '/templates/Pages/project.php', [
                'lang' => $language, 'route' => '/projects/' . $project->slug,
                'title' => $project->name . ' | Harfusha Lab', 'description' => $project->summary($language),
                'project' => $project, 'related' => $relations,
                'decisions' => array_values(array_filter($catalog->decisions(),
                    static fn (\App\Domain\EngineeringDecision $entry): bool => $entry->project === $project->slug)),
                'evidence' => $catalog->evidence()->forProject($project->slug),
            ]);
            $writeFile($dir . '/index.html', $html);
            $generatedPages[$relativePagePath($dir . '/index.html')] = hash('sha256', $html);
            $count++;
        }
    }
    // Static assets are copied to make the preview independent of a running Cake app.
    $static = $root . '/webroot/assets';
    $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($static));
    foreach ($iterator as $entry) {
        if (!$entry->isFile()) {
            continue;
        }
        $relative = substr($entry->getPathname(), strlen($static) + 1);
        $target = $out . '/assets/' . $relative;
        $copyFile($entry->getPathname(), $target);
        if (in_array(strtolower($entry->getExtension()), ['css', 'js'], true)) {
            $fingerprinted = dirname($target) . '/' . pathinfo($target, PATHINFO_FILENAME) . '.'
                . substr(hash_file('sha256', $entry->getPathname()), 0, 12) . '.' . $entry->getExtension();
            $copyFile($entry->getPathname(), $fingerprinted);
        }
    }
    foreach (['manifest.webmanifest', 'robots.txt'] as $topFile) {
        if (is_file($root . '/webroot/' . $topFile)) {
            $copyFile($root . '/webroot/' . $topFile, $out . '/' . $topFile);
        }
    }
    $currentPages = array_fill_keys(array_keys($generatedPages), true);
    $realOut = realpath($out);
    $outPrefix = rtrim((string)$realOut, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
    foreach ($previousPages as $relative => $previousHash) {
        if (!is_string($relative) || !is_string($previousHash)
            || !preg_match('~^[0-9a-f]{64}$~D', $previousHash)
            || !preg_match('~^(?:cs|en)/(?:[A-Za-z0-9_-]+/)*index\.html$~D', $relative)
            || isset($currentPages[$relative])) {
            continue;
        }
        $stalePage = $out . '/' . $relative;
        $realParent = realpath(dirname($stalePage));
        try {
            $assertNoSymlinkPath($stalePage);
        } catch (\RuntimeException) {
            continue;
        }
        if (is_file($stalePage) && $realParent !== false
            && str_starts_with($realParent . DIRECTORY_SEPARATOR, $outPrefix)
            && hash_file('sha256', $stalePage) === $previousHash) {
            unlink($stalePage);
        }
    }
    if ($writeManifest) {
        $writeFile($manifestPath, json_encode([
            'generator' => 'harfusha-public-preview-v1',
            'pages' => $generatedPages,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
    }
    restore_error_handler();
    printf("Offline preview: %d public pages rendered to %s\n", $count, $out);
}
