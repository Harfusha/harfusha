<?php
declare(strict_types=1);

use App\Support\Html;
use App\Support\Language;
use App\Domain\JournalFeed;
use App\Domain\JournalQuery;

/** @var Language $lang */
/** @var array<string,mixed> $entry */
/** @var string $entryId */
/** @var array<string,string>|null $projectNameBySlug */

$projectNameBySlug = $projectNameBySlug ?? [];

$date = substr((string)($entry['published_at'] ?? ''), 0, 10);
$category = (string)($entry['category'] ?? '');
$category = JournalFeed::categoryLabel($category, $lang);
$projectSlug = (string)($entry['project'] ?? '');
$source = Html::safeUrl((string)($entry['source_url'] ?? ''));
?>
<section class="page-hero shell" aria-labelledby="journal-entry-title">
    <a class="back-link" href="<?= $lang->path('/journal') ?>"><?= $lang->value('← Zpět do deníku', '← Back to journal') ?></a>
    <div class="detail-kicker">
        <time datetime="<?= Html::escape($date) ?>"><?= Html::escape($date) ?></time>
        <span class="category"><?= Html::escape($category) ?></span>
        <?php if (JournalQuery::entryType($entry) !== 'note'): ?><span class="journal-kind"><?= Html::escape(JournalFeed::typeLabel(JournalQuery::entryType($entry), $lang)) ?></span><?php endif; ?>
        <span class="journal-entry-actions">
        <?php if ($projectSlug !== '' && $projectSlug !== 'open-source'): ?>
            <?php if (isset($projectNameBySlug[$projectSlug])): ?>
            <a class="journal-project-tag" href="<?= $lang->path('/projects/' . $projectSlug) ?>"><?= Html::escape($projectNameBySlug[$projectSlug]) ?>&nbsp;<span aria-hidden="true">↗</span></a>
            <?php else: ?>
            <span class="journal-project-tag"><?= Html::escape(JournalFeed::projectLabel($projectSlug, $projectNameBySlug, $lang)) ?></span>
            <?php endif; ?>
        <?php endif; ?>
        <button type="button" class="anchor-copy-btn" hidden data-copy-anchor="<?= Html::escape($entryId) ?>" data-copy-url="<?= Html::escape($lang->path('/journal/' . $entryId)) ?>" aria-label="<?= $lang->value('Kopírovat odkaz na zápisek', 'Copy link to entry') ?>" title="<?= $lang->value('Kopírovat odkaz', 'Copy link') ?>"><span class="anchor-icon" aria-hidden="true">#</span></button>
        </span>
    </div>
    <h1 id="journal-entry-title"><?= Html::identifierText((string)$entry['title_' . $lang->code]) ?></h1>
</section>

<section class="section shell journal-single-body">
    <article class="timeline-item" id="<?= Html::escape($entryId) ?>">
        <p><?= Html::inlineCode((string)$entry['body_' . $lang->code]) ?></p>
        <?php if ($source !== '#'): ?>
            <?php if (str_starts_with($source, 'http')): ?>
                <a class="inline-link" href="<?= Html::escape($source) ?>" target="_blank" rel="noopener noreferrer"><?= $lang->value('Původní podklad', 'Original source') ?>&nbsp;<span aria-hidden="true">↗</span></a>
            <?php else: ?>
                <a class="inline-link" href="<?= $lang->path($source) ?>"><?= $lang->value('O projektu', 'About the project') ?>&nbsp;<span aria-hidden="true">↗</span></a>
            <?php endif; ?>
        <?php endif; ?>
        <?php if ($projectSlug !== '' && $projectSlug !== 'open-source'): ?>
            <p><a class="inline-link" href="<?= Html::escape(JournalFeed::filteredUrl($lang, 'all', $projectSlug, '', 1)) ?>">
                <?= $lang->value('Všechny zápisky k projektu', 'All entries for this project') ?>
            </a></p>
        <?php endif; ?>
    </article>
</section>
