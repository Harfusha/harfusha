<?php
declare(strict_types=1);

use App\Domain\JournalFeed;
use App\Support\Html;
use App\Support\Language;

/** @var Language $lang */
/** @var list<App\Domain\Project> $projects */
/** @var list<array<string,mixed>> $journal */
?>
<section class="shell workbench-hero portfolio-home-hero" aria-labelledby="workbench-title">
    <div class="workbench-intro">
        <p class="workbench-author"><?= $lang->value('PHP · CAKEPHP · VÝVOJÁŘSKÉ NÁSTROJE', 'PHP · CAKEPHP · DEVELOPER TOOLS') ?></p>
        <h1 id="workbench-title">Adam Halfar</h1>
        <p><?= $lang->value('Jsem PHP backendový vývojář z Česka. Přispívám do CakePHP a vyvíjím nástroje pro práci s kódem a synchronizaci souborů.', 'I’m a PHP backend developer from Czechia. I contribute to CakePHP and build tools for code navigation and file synchronisation.') ?></p>
        <div class="hero-buttons">
            <a class="btn btn-primary" href="<?= $lang->path('/projects') ?>"><?= $lang->value('Prohlédnout projekty', 'Browse projects') ?></a>
            <a class="btn btn-ghost" href="mailto:portfolio@adam-halfar.cz"><?= $lang->value('Napsat e-mail', 'Email me') ?></a>
        </div>
        <a class="workbench-text-link" href="<?= $lang->path('/open-source') ?>"><?= $lang->value('Přijaté změny v open-source →', 'Merged open-source changes →') ?></a>
        <nav class="portfolio-trails" aria-label="<?= $lang->value('Ukázky práce', 'Explore my work') ?>">
            <a href="<?= $lang->path('/homelab#network-model') ?>"><strong><?= $lang->value('Domácí síť', 'Home network') ?></strong><?= $lang->value('Simulovat výpadek NAS', 'Simulate a NAS outage') ?></a>
            <a href="<?= $lang->path('/projects/scan2cad#mesh-to-cad-explorer') ?>"><strong><?= $lang->value('3D dílna', '3D workshop') ?></strong><?= $lang->value('Vyzkoušet převod skenu na CAD', 'Explore the scan-to-CAD workflow') ?></a>
            <a href="<?= $lang->path('/decisions#mutaui-native') ?>"><strong><?= $lang->value('Architektura', 'Architecture') ?></strong><?= $lang->value('Proč jsem zvolil Mutagen', 'Why I chose Mutagen') ?></a>
        </nav>
    </div>
</section>

<section class="section shell portfolio-section portfolio-activity" aria-labelledby="portfolio-activity-title">
    <div class="section-heading">
        <div>
            <p class="eyebrow"><?= $lang->value('PŘIJATÉ ZMĚNY', 'MERGED CONTRIBUTIONS') ?></p>
            <h2 id="portfolio-activity-title"><?= $lang->value('Příspěvky do open-source knihoven', 'Contributions to open-source libraries') ?></h2>
            <p><?= $lang->value('Konkrétní změny přijaté do používaných PHP knihoven. Každá karta odkazuje na původní pull request.', 'Changes merged into PHP libraries. Each card links to its original pull request.') ?></p>
        </div>
        <a class="inline-link" href="<?= $lang->path('/open-source') ?>"><?= $lang->value('Další příspěvky', 'More contributions') ?></a>
    </div>
    <div class="featured-contributions">
        <article class="featured-contribution-card">
            <div>
                <span class="fc-repo">CakePHP #18957</span>
                <h3><a href="<?= $lang->path('/open-source#cakephp-18957') ?>"><?= $lang->value('Přesné typy tabulek v ORM', 'Precise table types in the ORM') ?></a></h3>
                <p class="fc-desc"><?= $lang->value('PHPStan odvodí konkrétní typ tabulky vrácené metodou TableLocator.', 'PHPStan can infer the concrete table type returned by TableLocator.') ?></p>
            </div>
            <a class="inline-link" href="https://github.com/cakephp/cakephp/pull/18957" target="_blank" rel="noopener noreferrer">GitHub PR #18957&nbsp;<span aria-hidden="true">↗</span></a>
        </article>
        <article class="featured-contribution-card">
            <div>
                <span class="fc-repo">CakePHP #17827</span>
                <h3><a href="<?= $lang->path('/open-source#cakephp-17827') ?>"><?= $lang->value('Typová kontrola asociací', 'Type checking across associations') ?></a></h3>
                <p class="fc-desc"><?= $lang->value('Typování ORM asociací přináší napovídání metod a statickou kontrolu kódu v CakePHP 4.x.', 'Typed ORM associations enable IDE completion and static analysis in CakePHP 4.x.') ?></p>
            </div>
            <a class="inline-link" href="https://github.com/cakephp/cakephp/pull/17827" target="_blank" rel="noopener noreferrer">GitHub PR #17827&nbsp;<span aria-hidden="true">↗</span></a>
        </article>
        <article class="featured-contribution-card">
            <div>
                <span class="fc-repo">DebugKit #1022</span>
                <h3><a href="<?= $lang->path('/open-source#debugkit-1022') ?>"><?= $lang->value('Úspornější ukládání diagnostiky', 'More efficient diagnostic storage') ?></a></h3>
                <p class="fc-desc"><?= $lang->value('Komprese obsahu panelů a optimalizace úložiště SQLite.', 'Panel content compression and SQLite storage optimisation.') ?></p>
            </div>
            <a class="inline-link" href="https://github.com/cakephp/debug_kit/pull/1022" target="_blank" rel="noopener noreferrer">GitHub PR #1022&nbsp;<span aria-hidden="true">↗</span></a>
        </article>
    </div>
</section>

<section class="section shell portfolio-section" id="selected-work" aria-labelledby="selected-work-title">
    <div class="section-heading">
        <div>
            <p class="eyebrow"><?= $lang->value('PHP · CAKEPHP · VÝVOJÁŘSKÉ NÁSTROJE', 'PHP · CAKEPHP · DEVELOPER TOOLS') ?></p>
            <h2 id="selected-work-title"><?= $lang->value('Vybraná práce', 'Selected work') ?></h2>
            <p><?= $lang->value('Nástroj pro práci s repozitáři, desktopová správa synchronizace a přehled domácí infrastruktury.', 'A repository research tool, a desktop interface for file sync, and a home infrastructure map.') ?></p>
        </div>
        <a class="inline-link" href="<?= $lang->path('/projects') ?>"><?= $lang->value('Všechny projekty', 'All projects') ?></a>
    </div>
    <div class="showcase-grid showcase-grid-featured">
        <?php foreach ($projects as $project): ?>
            <?php require dirname(__DIR__) . '/element/portfolio_showcase.php'; ?>
        <?php endforeach; ?>
    </div>
</section>

<?php
$homepageNotes = array_slice(array_values(array_filter(
    $journal,
    static fn(array $entry): bool => ($entry['featured'] ?? false) === true,
)), 0, 3);
?>
<?php if ($homepageNotes !== []): ?>
<section class="section shell portfolio-section" aria-labelledby="portfolio-journal-title">
    <div class="section-heading">
        <div>
            <p class="eyebrow"><?= $lang->value('POZNÁMKY K VÝVOJI', 'ENGINEERING NOTES') ?></p>
            <h2 id="portfolio-journal-title"><?= $lang->value('Zápisky z vývoje', 'Notes from development') ?></h2>
        </div>
        <a class="inline-link" href="<?= $lang->path('/journal') ?>"><?= $lang->value('Celý deník', 'Full journal') ?></a>
    </div>
    <div class="journal-preview">
        <?php foreach ($homepageNotes as $entry): ?>
        <article>
            <time class="journal-date" datetime="<?= Html::escape(substr((string)$entry['published_at'], 0, 10)) ?>"><?= Html::escape(substr((string)$entry['published_at'], 0, 10)) ?></time>
            <div>
                <h3><a href="<?= Html::escape($lang->path('/journal/' . JournalFeed::entryId($entry))) ?>"><?= Html::escape((string)$entry['title_' . $lang->code]) ?></a></h3>
                <p><?= Html::escape((string)$entry['body_' . $lang->code]) ?></p>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
