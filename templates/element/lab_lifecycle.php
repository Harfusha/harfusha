<?php
declare(strict_types=1);

use App\Domain\RequestLifecycleLab;
use App\Support\Html;
use App\Support\Language;

/** @var Language $lang */
$lifecycleScenarios = RequestLifecycleLab::scenarios();
?>
<section class="shell lab-interactive-section" id="request-lifecycle-lab" aria-labelledby="lifecycle-lab-title">
    <div class="section-heading">
        <div>
            <span class="eyebrow"><?= $lang->value('INTERAKTIVNÍ EXPERIMENT · ARCHITEKTURA SSR', 'INTERACTIVE LAB · SSR ARCHITECTURE') ?></span>
            <h2 id="lifecycle-lab-title"><?= $lang->value('PHP Request Lifecycle Lab', 'PHP Request Lifecycle Lab') ?></h2>
            <p><?= $lang->value('Čtyři připravené příklady ukazují běžné výsledky HTTP požadavků. Nejde o trasu ani odpověď této aplikace.', 'Four prepared examples show common HTTP request outcomes. They are not traces or responses from this application.') ?></p>
        </div>
    </div>

    <div class="lab-shell lifecycle-lab-shell" data-lifecycle-lab data-lang="<?= Html::escape($lang->code) ?>">
        <div class="lab-toolbar">
            <div class="lab-tabs" role="group" aria-label="<?= $lang->value('Výběr scénáře požadavku', 'Request scenario selection') ?>">
                <?php foreach ($lifecycleScenarios as $i => $sc): ?>
                <?php $labels = [
                    'public-project-get' => $lang->value('Úspěšný požadavek', 'Successful request'),
                    'invalid-lang-slug-404' => $lang->value('Neznámá adresa', 'Unknown address'),
                    'admin-csrf-violation-403' => $lang->value('Neplatný CSRF', 'Invalid CSRF'),
                    'database-fallback-resilience' => $lang->value('Nedostupná data', 'Unavailable data'),
                ]; ?>
                <button type="button" class="tab<?= $i === 0 ? ' active' : '' ?>" aria-pressed="<?= $i === 0 ? 'true' : 'false' ?>" aria-controls="panel-lifecycle-<?= Html::escape($sc['id']) ?>" data-lifecycle-tab="<?= Html::escape($sc['id']) ?>">
                    <span class="tab-method method-<?= strtolower($sc['method']) ?>" aria-hidden="true"><?= Html::escape($sc['method']) ?></span>
                    <span class="tab-slug"><?= $labels[$sc['id']] ?? $lang->value('Scénář', 'Scenario') ?></span>
                </button>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="lifecycle-panels">
            <?php foreach ($lifecycleScenarios as $i => $sc): ?>
            <div id="panel-lifecycle-<?= Html::escape($sc['id']) ?>" class="lifecycle-panel<?= $i === 0 ? ' active' : '' ?>" data-lifecycle-panel="<?= Html::escape($sc['id']) ?>"<?= $i !== 0 ? ' hidden' : '' ?>>
                <div class="lifecycle-scenario-header">
                    <div>
                        <h3><?= Html::escape($sc['title'][$lang->code]) ?></h3>
                        <p class="lifecycle-desc"><?= Html::escape($sc['description'][$lang->code]) ?></p>
                    </div>
                    <div class="lifecycle-status-badge status-<?= $sc['status'] ?>">
                        <span class="status-code"><?= $sc['status'] ?></span>
                        <span class="status-text"><?= Html::escape($sc['status_text'][$lang->code]) ?></span>
                    </div>
                </div>

                <div class="lifecycle-pipeline-visual" role="region" aria-label="<?= $lang->value('Diagram kroků zpracování požadavku', 'Request processing pipeline diagram') ?>" tabindex="0">
                    <ol class="pipeline-track">
                        <?php foreach ($sc['pipeline'] as $stepIdx => $step): ?>
                        <li class="pipeline-step" data-step-index="<?= $stepIdx ?>">
                            <span class="step-num"><?= sprintf('%02d', $stepIdx + 1) ?></span>
                            <div class="step-card">
                                <span class="step-stage"><?= sprintf('%02d', $stepIdx + 1) ?></span>
                                <h4><?= Html::escape($step['title'][$lang->code]) ?></h4>
                                <code class="step-component"><?= Html::escape($step['layer'][$lang->code]) ?></code>
                                <p class="step-detail"><?= Html::escape($step['detail'][$lang->code]) ?></p>
                                <span class="step-outcome"><?= Html::escape($step['outcome'][$lang->code]) ?></span>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ol>
                </div>

                <div class="lifecycle-response-details">
                    <div class="response-headers-block">
                        <span class="eyebrow"><?= $lang->value('VYBRANÉ HTTP HLAVIČKY ODPOVĚDI', 'SELECTED HTTP RESPONSE HEADERS') ?></span>
                        <dl class="header-list">
                            <?php foreach ($sc['headers'] as $headerName => $headerVal): ?>
                            <div>
                                <dt><?= Html::escape($headerName) ?></dt>
                                <dd><code><?= Html::escape($headerVal) ?></code></dd>
                            </div>
                            <?php endforeach; ?>
                        </dl>
                    </div>
                    <div class="response-meta-block">
                        <span class="eyebrow"><?= $lang->value('MODELOVÝ POŽADAVEK', 'ILLUSTRATIVE REQUEST') ?></span>
                        <p><code><?= Html::escape($sc['method'] . ' ' . $sc['url']) ?></code></p>
                        <p class="muted note-text"><?= $lang->value('Cesta, stav, hlavičky i kroky jsou připravené příklady. Neodrážejí konfiguraci ani běh tohoto webu.', 'The path, status, headers and steps are prepared examples. They do not reflect this site’s configuration or runtime.') ?></p>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <noscript>
            <div class="lab-fallback">
                <h3><?= $lang->value('Statický textový přehled scénářů požadavků', 'Text-only request scenarios overview') ?></h3>
                <?php foreach ($lifecycleScenarios as $sc): ?>
                <h4><?= Html::escape($sc['title'][$lang->code]) ?> — <?= $sc['status'] ?> <?= Html::escape($sc['status_text'][$lang->code]) ?></h4>
                <p><?= Html::escape($sc['description'][$lang->code]) ?></p>
                <ol>
                    <?php foreach ($sc['pipeline'] as $step): ?>
                    <li><strong><?= Html::escape($step['title'][$lang->code]) ?></strong> (<?= $lang->value('modelová vrstva', 'illustrative layer') ?>): <?= Html::escape($step['detail'][$lang->code]) ?> → <em><?= Html::escape($step['outcome'][$lang->code]) ?></em></li>
                    <?php endforeach; ?>
                </ol>
                <?php endforeach; ?>
            </div>
        </noscript>
    </div>
</section>
