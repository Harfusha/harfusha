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

    <div class="context-lab-shell requires-js" data-context-lab>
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

    <noscript>
        <p><?= $lang->value('Tři připravené scénáře ukazují přesnou definici, související místa a nenalezený symbol. Výsledek pochází z malého fixture repozitáře; nejde o běh Local AI Hub.', 'Three prepared scenarios show an exact definition, related locations, and a missing symbol. Results come from a small fixture repository, not a live Local AI Hub run.') ?></p>
    </noscript>
</section>
