<?php
declare(strict_types=1);

use App\Support\Html;
use App\Support\Language;

/** @var Language $lang */
?>
<section class="shell project-preview lab-shell" id="ai-context-playground" aria-labelledby="context-lab-title">
    <div class="lab-header">
        <div>
            <span class="eyebrow"><?= $lang->value('INTERAKTIVNÍ EXPERIMENT · LOCAL AI HUB', 'INTERACTIVE LAB · LOCAL AI HUB') ?></span>
            <h2 id="context-lab-title"><?= $lang->value('Vyhledání kontextu v kódu', 'Finding code context') ?></h2>
            <p><?= $lang->value('Zkuste najít definici, související použití nebo chybějící symbol.', 'Find a definition, related usages, or a missing symbol.') ?></p>
        </div>
        <div class="lab-badge-group">
            <span class="badge badge-neutral"><?= $lang->value('Tři scénáře', 'Three scenarios') ?></span>
        </div>
    </div>

    <div class="context-lab-shell" data-context-lab>
        <div data-context-interactive hidden>
        <div class="lab-tabs lab-scenario-selector" role="group" aria-label="<?= $lang->value('Scénáře vyhledávání v kódu', 'Code retrieval scenarios') ?>">
            <button type="button" class="tab active" id="context-lab-symbol-def" data-context-scenario="symbol-def" aria-pressed="true">
                <span class="tab-badge badge-neutral">01</span>
                <span><?= $lang->value('Definice třídy (LoginLimiter)', 'Class definition (LoginLimiter)') ?></span>
            </button>
            <button type="button" class="tab" id="context-lab-multi-ref" data-context-scenario="multi-ref" aria-pressed="false">
                <span class="tab-badge badge-neutral">02</span>
                <span><?= $lang->value('Hledání souvisejících míst', 'Find related locations') ?></span>
            </button>
            <button type="button" class="tab" id="context-lab-ambiguous" data-context-scenario="ambiguous" aria-pressed="false">
                <span class="tab-badge badge-neutral">03</span>
                <span><?= $lang->value('Najít neexistující RequestBudget', 'Search for missing RequestBudget') ?></span>
            </button>
        </div>

        <div class="context-fixture-output">
            <p><strong><?= $lang->value('Dotaz:', 'Query:') ?></strong> <span data-context-query><?= $lang->value('Najdi definici LoginLimiter', 'Find the LoginLimiter definition') ?></span></p>
            <p><strong><?= $lang->value('Výsledek:', 'Result:') ?></strong> <span data-context-result role="status" aria-atomic="true"><?= $lang->value('1 přesná definice', '1 exact definition') ?></span></p>
            <div class="context-fixture-results" data-context-results>
                <article class="context-fixture-result">
                    <p class="provenance-path">tests/fixtures/context-demo/src/Auth/LoginLimiter.php:6-12</p>
                    <pre class="code-content" role="region" tabindex="0" aria-label="<?= $lang->value('Výřez fixture souboru', 'Fixture file excerpt') ?>"><code data-provenance-code>final class LoginLimiter
{
    public function allows(string $address): bool
    {
        return $address !== '';
    }
}</code></pre>
                </article>
            </div>
        </div>

        <div class="context-disclaimer">
            <?= $lang->value('Ukázka používá připravenou fixture, bez modelu a živého indexu.', 'Prepared fixture; no model or live index is used.') ?>
        </div>
        </div>
        <div class="lab-fallback" data-context-fallback>
            <h3><?= $lang->value('Statický přehled vyhledávání v kódu', 'Text-only code retrieval overview') ?></h3>
            <ol>
                <li><strong><?= $lang->value('Najdi definici LoginLimiter', 'Find the LoginLimiter definition') ?></strong> — <?= $lang->value('1 přesná definice', '1 exact definition') ?>.
                    <code>tests/fixtures/context-demo/src/Auth/LoginLimiter.php:6-12</code></li>
                <li><strong><?= $lang->value('Kde se LoginLimiter používá?', 'Where is LoginLimiter used?') ?></strong> — <?= $lang->value('3 související místa', '3 related locations') ?>.
                    <code>tests/fixtures/context-demo/src/Auth/LoginLimiter.php:6-12</code>,
                    <code>tests/fixtures/context-demo/src/Http/RateLimitMiddleware.php:6-18</code>,
                    <code>tests/fixtures/context-demo/tests/Auth/LoginLimiterTest.php:6-15</code></li>
                <li><strong><?= $lang->value('Najdi symbol RequestBudget', 'Find the RequestBudget symbol') ?></strong> — <?= $lang->value('Žádná shoda', 'No matches') ?>.</li>
            </ol>
            <p><?= $lang->value('Výsledek pochází z připraveného fixture repozitáře; nejde o běh Local AI Hub ani živého modelu.', 'Results come from a prepared fixture repository, not a Local AI Hub or live model run.') ?></p>
        </div>
    </div>
</section>
