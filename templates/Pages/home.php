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
        <p class="workbench-author">Adam Halfar <span aria-hidden="true">/</span> Harfusha</p>
        <h1 id="workbench-title"><?= $lang->value('Adam Halfar — PHP backend vývojář', 'Adam Halfar — PHP backend developer') ?></h1>
        <p><?= $lang->value('Vyvíjím backendové aplikace a nástroje pro vývojáře. Tady ukazuji, co jednotlivé projekty řeší a jak fungují.', 'I build backend applications and developer tools. Here I show what each project does and how it works.') ?></p>
        <div class="hero-buttons">
            <a class="btn btn-primary" href="#selected-work"><?= $lang->value('Vybrané projekty', 'Selected work') ?></a>
            <a class="btn btn-ghost" href="mailto:portfolio@adam-halfar.cz"><?= $lang->value('Kontakt', 'Contact') ?></a>
        </div>
        <a class="workbench-text-link" href="<?= $lang->path('/open-source') ?>"><?= $lang->value('Open-source příspěvky →', 'Open-source contributions →') ?></a>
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
        <article class="featured-contribution-card"><h3>CakePHP #18957</h3><p><?= $lang->value('PHPStan rozpozná konkrétní typ tabulky vrácené metodou TableLocator.', 'PHPStan can infer the concrete table type returned by TableLocator.') ?></p><a class="inline-link" href="https://github.com/cakephp/cakephp/pull/18957" target="_blank" rel="noopener noreferrer">GitHub PR #18957 ↗</a></article>
        <article class="featured-contribution-card"><h3>CakePHP #17827</h3><p><?= $lang->value('Typování asociací a PHPStan podpora pro CakePHP 4.x.', 'Association typing and PHPStan support for CakePHP 4.x.') ?></p><a class="inline-link" href="https://github.com/cakephp/cakephp/pull/17827" target="_blank" rel="noopener noreferrer">GitHub PR #17827 ↗</a></article>
        <article class="featured-contribution-card"><h3>DebugKit #1022</h3><p><?= $lang->value('Komprese obsahu panelů a samostatná pravděpodobnost SQLite VACUUM.', 'Panel content compression and a separate SQLite VACUUM trigger probability.') ?></p><a class="inline-link" href="https://github.com/cakephp/debug_kit/pull/1022" target="_blank" rel="noopener noreferrer">GitHub PR #1022 ↗</a></article>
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
$homepageNoteIds = [
    'entry-mutaui-profile-migration-20261128',
    'entry-local-ai-hub-git-memory-20261128',
    'entry-2b193e653bdea98e7a8f',
];
$homepageNotes = array_values(array_filter(
    $journal,
    static fn(array $entry): bool => in_array(JournalFeed::entryId($entry), $homepageNoteIds, true),
));
?>
<?php if ($homepageNotes !== []): ?>
<section class="section shell portfolio-section" aria-labelledby="portfolio-journal-title">
    <div class="section-heading">
        <div>
            <p class="eyebrow"><?= $lang->value('POZNÁMKY K VÝVOJI', 'ENGINEERING NOTES') ?></p>
            <h2 id="portfolio-journal-title"><?= $lang->value('Co jsem se naučil při stavbě', 'What I learned while building') ?></h2>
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
