<?php
declare(strict_types=1);
use App\Support\Html;
/** @var string $csrf */
/** @var array{database:string,storage:string,github:string,github_age_hours:?int,ready:bool} $operations */
/** @var bool $dbEnabled */
/** @var bool $saveConfirmed */
/** @var list<App\Domain\Project> $projects */
/** @var array<string,string> $projectTokens */
/** @var ?App\Domain\Project $selectedProject */
/** @var array<string,string> $staleOverride */
/** @var int $journalPage */
/** @var ?int $journalTotalPages */
/** @var ?int $journalTotalCount */
/** @var ?list<array{id:int,category:string,title_cs:string,title_en:string,body_cs:string,body_en:string,is_public:bool,project_slug:string,entry_type:string,source_url:string,revision:int}> $journalEntries */
/** @var array<int,string> $journalTokens */
/** @var ?list<array{type:string,key:string,action:string,date:string,digest:string}> $auditEntries */
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><meta name="color-scheme" content="light dark"><meta name="theme-color" content="#0d1019"><script src="<?= Html::escape(Html::versionedAsset('assets/js/theme-init.js')) ?>"></script><title>Control Panel | Harfusha Lab</title><link rel="stylesheet" href="<?= Html::escape(Html::versionedAsset('assets/css/app.css')) ?>"><script src="<?= Html::escape(Html::versionedAsset('assets/js/app.js')) ?>" defer></script><script src="<?= Html::escape(Html::versionedAsset('assets/js/admin.js')) ?>" defer></script></head><body class="admin-body"><div class="shell admin-shell"><header class="admin-header"><a class="brand" href="/cs/">HARFUSHA<span class="brand-light">/LAB</span></a><span class="eyebrow">EDITORIAL CONTROL PANEL</span><div class="admin-header-actions"><button class="btn btn-ghost btn-sm" type="button" data-theme-toggle aria-label="Toggle color theme" title="Toggle light / dark mode"><span class="theme-toggle-icon" aria-hidden="true">◐</span></button><button class="btn btn-ghost btn-sm" type="button" data-theme-reset hidden>Use system theme</button><form action="/admin/logout" method="post"><input type="hidden" name="_csrfToken" value="<?= Html::escape($csrf) ?>"><button class="mini-button" type="submit">Sign out</button></form></div></header><div class="page-hero admin-intro"><h1>Workshop control.</h1><?php if ($saveConfirmed): ?><p class="notice note-info" role="status" aria-live="polite">Changes saved successfully.</p><?php endif; ?><p>Curated content overrides are stored in MySQL. Private repository code is never imported or exposed.</p><?php if (!$dbEnabled): ?><p class="notice" role="alert">Editorial changes are unavailable: check MySQL connectivity and run all required migrations. See the readiness diagnostics below.</p><?php endif; ?></div><div class="admin-two-col">
<section class="admin-panel">
    <span class="eyebrow">PROJECT CONTENT</span>
    <h2>Edit a case study</h2>
    <p>Changes apply only to the current reviewed source revision. Select a project to load the actual saved text.</p>
    <form action="/admin" method="get" class="admin-project-picker">
        <label>Project
            <select name="project">
                <?php foreach ($projects as $p): ?>
                    <option value="<?= Html::escape($p->slug) ?>"<?= $selectedProject?->slug === $p->slug ? ' selected' : '' ?>><?= Html::escape($p->name) ?><?= $p->editorialStale ? ' (review required)' : '' ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <input type="hidden" name="journal_page" value="<?= $journalPage ?>">
        <input type="hidden" name="journal_search" value="<?= Html::escape($journalSearch) ?>">
        <button class="btn btn-ghost" type="submit">Load project</button>
    </form>
    <?php if ($selectedProject !== null): ?>
        <?php if ($selectedProject->editorialStale): ?>
            <p class="notice" role="status">The source changed or the previous override has no trusted source revision. The form shows the current curated text. Review the old text below before saving an updated override.</p>
            <?php if ($staleOverride !== []): ?>
            <details class="editorial-entry">
                <summary>Previous override (not publicly displayed)</summary>
                <dl>
                    <?php foreach ($staleOverride as $field => $value): ?>
                    <dt><?= Html::escape(str_replace('_', ' ', $field)) ?></dt>
                    <dd><?= Html::escape($value) ?></dd>
                    <?php endforeach; ?>
                </dl>
            </details>
            <?php endif; ?>
        <?php endif; ?>
        <form action="/admin/project" method="post" data-dirty-guard>
            <input type="hidden" name="_csrfToken" value="<?= Html::escape($csrf) ?>">
            <input type="hidden" name="slug" value="<?= Html::escape($selectedProject->slug) ?>">
            <input type="hidden" name="revision_token" value="<?= Html::escape($projectTokens[$selectedProject->slug] ?? '') ?>">
            <label>Status
                <select name="status">
                    <?php foreach (App\Domain\ProjectStatus::cases() as $stage): ?>
                    <option value="<?= Html::escape($stage->value) ?>"<?= $selectedProject->status === $stage->value ? ' selected' : '' ?>><?= Html::escape(ucfirst($stage->value)) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Summary (CZ)<textarea name="summary_cs" maxlength="2000" required><?= Html::escape($selectedProject->summaryCs) ?></textarea></label>
            <label>Summary (EN)<textarea name="summary_en" maxlength="2000" required><?= Html::escape($selectedProject->summaryEn) ?></textarea></label>
            <label>Problem (CZ)<textarea name="problem_cs" maxlength="3000"><?= Html::escape($selectedProject->problemCs) ?></textarea></label>
            <label>Problem (EN)<textarea name="problem_en" maxlength="3000"><?= Html::escape($selectedProject->problemEn) ?></textarea></label>
            <label>Solution (CZ)<textarea name="solution_cs" maxlength="3000"><?= Html::escape($selectedProject->solutionCs) ?></textarea></label>
            <label>Solution (EN)<textarea name="solution_en" maxlength="3000"><?= Html::escape($selectedProject->solutionEn) ?></textarea></label>
            <p class="notice">An empty problem or solution explicitly removes that text. Saving binds the override to the current source revision.</p>
            <button class="btn btn-primary" type="submit" <?= !$dbEnabled ? 'disabled' : '' ?>>Save project</button>
        </form>
        <form action="/admin/project" method="post" data-editor-action>
            <input type="hidden" name="_csrfToken" value="<?= Html::escape($csrf) ?>">
            <input type="hidden" name="slug" value="<?= Html::escape($selectedProject->slug) ?>">
            <input type="hidden" name="revision_token" value="<?= Html::escape($projectTokens[$selectedProject->slug] ?? '') ?>">
            <input type="hidden" name="operation" value="reset">
            <label class="admin-reset-confirmation"><input type="checkbox" name="confirm_reset" value="yes" required> Replace saved project text with the current curated content.</label>
            <button class="btn btn-ghost" type="submit" <?= !$dbEnabled ? 'disabled' : '' ?>>Restore curated project content</button>
        </form>
    <?php endif; ?>
</section>
<section class="admin-panel"><span class="eyebrow">WORKSHOP LOG</span><h2>Publish a development note</h2><p>A short, real development update. No Markdown or HTML accepted: everything is rendered as safe plain text.</p><form action="/admin/journal" method="post" data-dirty-guard><input type="hidden" name="_csrfToken" value="<?= Html::escape($csrf) ?>"><label>Category<input name="category" value="Development" required maxlength="40" pattern="[A-Za-z0-9 &amp;-]+"></label><label>Title (CZ)<input name="title_cs" required maxlength="240"></label><label>Title (EN)<input name="title_en" required maxlength="240"></label><label>Body (CZ)<textarea name="body_cs" required maxlength="4000"></textarea></label><label>Body (EN)<textarea name="body_en" required maxlength="4000"></textarea></label><label>Project<select name="project_slug"><option value="">General note</option><option value="open-source">Open source</option><?php foreach ($projects as $p): ?><option value="<?= Html::escape($p->slug) ?>"><?= Html::escape($p->name) ?></option><?php endforeach; ?></select></label>
<label>Change type<select name="entry_type"><?php foreach (['note', 'feature', 'fix', 'release', 'decision', 'research'] as $kind): ?><option value="<?= $kind ?>"><?= ucfirst($kind) ?></option><?php endforeach; ?></select></label>
<label>Reviewed source link<input name="source_url" maxlength="255" placeholder="GitHub URL or /projects/slug"></label><label>Visibility<select name="visibility"><option value="draft">Save as draft</option><option value="public">Publish publicly</option></select></label><button class="btn btn-primary" type="submit" <?= !$dbEnabled ? 'disabled' : '' ?>>Save journal note</button></form></section></div><section class="admin-panel admin-help" id="manage-notes"><span class="eyebrow">EDITORIAL HISTORY</span><h2>Manage notes</h2><p>Unpublished entries stay in the database and never appear in the public feed. All changes require a signed-in session and CSRF token.</p>
<form action="/admin#manage-notes" method="get" class="admin-search">
<input type="hidden" name="project" value="<?= Html::escape($selectedProject?->slug ?? '') ?>">
<label for="journal-search">Search all editorial notes</label>
<input id="journal-search" name="journal_search" type="search" maxlength="100" value="<?= Html::escape($journalSearch) ?>">
<button class="btn btn-ghost" type="submit">Search</button>
<?php if ($journalSearch !== ''): ?><a class="btn btn-ghost" href="<?= Html::escape('/admin?' . http_build_query(['project' => $selectedProject?->slug ?? '']) . '#manage-notes') ?>">Clear</a><?php endif; ?>
</form>
<?php if (!$dbEnabled && $journalEntries === null): ?><p class="muted" role="status">Journal entries are unavailable until the database and migrations are ready.</p><?php elseif (!$dbEnabled): ?><p class="muted" role="status">Journal editing is unavailable until the database and migrations are ready. Any readable notes remain read-only.</p><?php elseif ($journalEntries === null): ?><p class="muted" role="status">Journal entries could not be loaded. Try again later.</p><?php elseif ($journalEntries === [] && $journalTotalCount !== null): ?><p class="muted"><?= $journalSearch === '' ? 'No database journal entries yet.' : 'No journal entries match this search.' ?></p><?php endif; ?>
<?php if ($dbEnabled && $journalTotalCount === null): ?><p class="muted" role="status">Journal count and pagination could not be loaded. Try again later.</p><?php endif; ?>
<div class="editorial-history">
<?php foreach ($journalEntries ?? [] as $entry): ?>
<details class="editorial-entry"><summary><?= Html::escape($entry['title_en']) ?> <span class="status <?= $entry['is_public'] ? 'active' : 'prototype' ?>"><?= $entry['is_public'] ? 'Public' : 'Draft' ?></span></summary>
<form action="/admin/journal/update" method="post" data-dirty-guard><input type="hidden" name="_csrfToken" value="<?= Html::escape($csrf) ?>"><input type="hidden" name="id" value="<?= $entry['id'] ?>"><input type="hidden" name="revision_token" value="<?= Html::escape($journalTokens[$entry['id']] ?? '') ?>"><input type="hidden" name="operation" value="save">
<label>Category<input name="category" value="<?= Html::escape($entry['category']) ?>" required maxlength="40"></label>
<label>Title (CZ)<input name="title_cs" value="<?= Html::escape($entry['title_cs']) ?>" required maxlength="240"></label>
<label>Title (EN)<input name="title_en" value="<?= Html::escape($entry['title_en']) ?>" required maxlength="240"></label>
<label>Body (CZ)<textarea name="body_cs" required maxlength="4000"><?= Html::escape($entry['body_cs']) ?></textarea></label>
<label>Body (EN)<textarea name="body_en" required maxlength="4000"><?= Html::escape($entry['body_en']) ?></textarea></label>
<label>Project<select name="project_slug"><option value="">General note</option><option value="open-source"<?= $entry['project_slug'] === 'open-source' ? ' selected' : '' ?>>Open source</option><?php foreach ($projects as $p): ?><option value="<?= Html::escape($p->slug) ?>"<?= $entry['project_slug'] === $p->slug ? ' selected' : '' ?>><?= Html::escape($p->name) ?></option><?php endforeach; ?></select></label>
<label>Change type<select name="entry_type"><?php foreach (['note', 'feature', 'fix', 'release', 'decision', 'research'] as $kind): ?><option value="<?= $kind ?>"<?= $entry['entry_type'] === $kind ? ' selected' : '' ?>><?= ucfirst($kind) ?></option><?php endforeach; ?></select></label>
<label>Reviewed source link<input name="source_url" maxlength="255" placeholder="GitHub URL or /projects/slug" value="<?= Html::escape($entry['source_url']) ?>"></label><button class="mini-button" type="submit" <?= !$dbEnabled ? 'disabled' : '' ?>>Save changes</button></form>
<form action="/admin/journal/update" method="post" data-editor-action><input type="hidden" name="_csrfToken" value="<?= Html::escape($csrf) ?>"><input type="hidden" name="id" value="<?= $entry['id'] ?>"><input type="hidden" name="revision_token" value="<?= Html::escape($journalTokens[$entry['id']] ?? '') ?>"><input type="hidden" name="operation" value="<?= $entry['is_public'] ? 'unpublish' : 'publish' ?>"><button class="mini-button" type="submit" <?= !$dbEnabled ? 'disabled' : '' ?>><?= $entry['is_public'] ? 'Unpublish' : 'Publish' ?></button></form>
</details>
<?php endforeach; ?>
</div>
<?php if ($journalEntries !== null && $journalTotalPages !== null && $journalTotalPages > 1): ?>
<nav class="admin-pagination" aria-label="Editorial journal pages">
    <span><?= $journalTotalCount ?> notes · Page <?= $journalPage ?> of <?= $journalTotalPages ?></span>
    <?php if ($journalPage > 1): ?><a class="btn btn-ghost btn-sm" href="<?= Html::escape('/admin?' . http_build_query(['project' => $selectedProject?->slug ?? '', 'journal_search' => $journalSearch, 'journal_page' => $journalPage - 1]) . '#manage-notes') ?>">Previous</a><?php endif; ?>
    <?php if ($journalPage < $journalTotalPages): ?><a class="btn btn-ghost btn-sm" href="<?= Html::escape('/admin?' . http_build_query(['project' => $selectedProject?->slug ?? '', 'journal_search' => $journalSearch, 'journal_page' => $journalPage + 1]) . '#manage-notes') ?>">Next</a><?php endif; ?>
</nav>
<?php endif; ?>
</section><section class="admin-panel admin-help"><span class="eyebrow">CHANGE RECEIPTS</span>
<h2>Editorial audit</h2><p>Last 30 changes with timestamps and SHA-256 fingerprints. Full private text is never copied into the audit log.</p>
<?php if (!$dbEnabled): ?><p class="muted" role="status">Audited changes are unavailable until the database and migrations are ready.</p><?php elseif ($auditEntries === null): ?><p class="muted" role="status">Audited changes could not be loaded. Try again later.</p><?php elseif ($auditEntries === []): ?><p class="muted">No audited changes available.</p><?php else: ?>
<ol class="audit-list"><?php foreach ($auditEntries as $audit): ?><li><span class="audit-event"><?= Html::escape($audit['type'].' / '.$audit['key']) ?> <strong><?= Html::escape($audit['action']) ?></strong></span>
<time><?= Html::escape($audit['date']) ?> UTC</time> <code title="SHA-256 of normalized update payload"><?= Html::escape(substr($audit['digest'], 0, 12)) ?>&hellip;</code></li><?php endforeach; ?></ol>
<?php endif; ?>
</section><section class="admin-panel admin-help"><span class="eyebrow">READINESS</span><h2>Private operational checks</h2>
<p>These values are visible only in the authenticated panel and through <code>bin/cake.php lab_health</code>. Public <code>/healthz</code> is liveness only.</p>
<ul class="audit-list">
  <li>Database and migrations: <strong><?= Html::escape($operations['database']) ?></strong></li>
  <li>Writable runtime directories: <strong><?= Html::escape($operations['storage']) ?></strong></li>
  <li>GitHub public snapshot: <strong><?= Html::escape($operations['github']) ?></strong>
  <?php if ($operations['github_age_hours'] !== null): ?>(<?= $operations['github_age_hours'] ?> h old)<?php endif; ?></li>
</ul>
<p class="notice"><?= $operations['ready'] ? 'Readiness prerequisites satisfied. Run the external HTTP and deployment gates before release.' : 'Not ready: review the warnings above, migration state and GitHub cron.' ?></p>
</section><section class="admin-panel admin-help"><span class="eyebrow">OPERATIONS</span><h2>GitHub synchronization</h2><p>Run <code>bin/cake github_sync</code> from a scheduled PHP CLI job. Alternatively use the authenticated POST endpoint <code>/cron/github</code> with <code>X-Cron-Token</code>. The public site never receives the API token.</p><p>See docs/PROJECT-README.md and docs/DEPLOYMENT.md for schema, secrets, cron setup and privacy review.</p></section></div></body></html>
