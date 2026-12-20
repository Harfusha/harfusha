<?php
declare(strict_types=1);

use App\Support\Language;

/** @var Language $lang */
?>
<section class="shell lab-interactive-section" id="type-safety-lab" aria-labelledby="type-safety-title">
    <div class="section-heading">
        <div>
            <span class="eyebrow"><?= $lang->value('PŘIJATÁ ZMĚNA · CAKEPHP #18957', 'MERGED CHANGE · CAKEPHP #18957') ?></span>
            <h2 id="type-safety-title"><?= $lang->value('Jak předat konkrétní typ tabulky?', 'How can a table class keep its type?') ?></h2>
            <p><?= $lang->value('Koncepční vysvětlení změny TableLocatoru v přijatém PR. Ukázka interpretuje PHPDoc; PHPStan ani aplikaci nespouští.', 'A conceptual explanation of the merged TableLocator change. The example interprets its PHPDoc; it does not run PHPStan or the application.') ?></p>
        </div>
    </div>
    <div class="lab-shell" data-type-safety-lab>
        <div class="lab-tabs" role="group" aria-label="<?= $lang->value('Porovnání signatury', 'Compare the signatures') ?>">
            <button type="button" class="tab active" aria-pressed="true" data-ts-tab="before"><?= $lang->value('Původní signatura', 'Original signature') ?></button>
            <button type="button" class="tab" aria-pressed="false" data-ts-tab="after"><?= $lang->value('Signatura v PR #18957', 'Signature in PR #18957') ?></button>
        </div>
        <div class="type-safety-panels">
            <div class="type-safety-panel active" data-ts-panel="before">
                <div class="ts-code-side">
                    <div class="code-block">
                        <div class="code-header"><span><?= $lang->value('Zjednodušený původní typ', 'Simplified original type') ?></span><span class="code-tag">CakePHP</span></div>
                        <pre class="code-content" tabindex="0" aria-label="<?= $lang->value('Původní zjednodušený podpis', 'Simplified original signature') ?>"><code>public function fetchTable(?string $alias = null): Table</code></pre>
                    </div>
                    <p class="ts-note"><?= $lang->value('Návratový typ říká jen Table. Z tohoto podpisu není patrný vztah k případné třídě předané jako alias.', 'The return type says only Table. This signature does not show a relationship to a class supplied as the alias.') ?></p>
                </div>
                <div class="ts-diagnostic-side"><div class="diagnostic-box"><div class="diag-header"><strong><?= $lang->value('Co chybí', 'What is missing') ?></strong></div><p><?= $lang->value('Signatura nepopisuje podmíněný typ návratu. Nejde o výstup analyzátoru.', 'The signature does not describe a conditional return type. This is not analyzer output.') ?></p></div></div>
            </div>
            <div class="type-safety-panel" data-ts-panel="after" hidden>
                <div class="ts-code-side">
                    <div class="code-block">
                        <div class="code-header"><span>src/ORM/Locator/LocatorAwareTrait.php · PR #18957</span><span class="code-tag">PHPDoc generics</span></div>
                        <pre class="code-content" tabindex="0" aria-label="<?= $lang->value('Výřez signatury z PR #18957', 'Signature excerpt from PR #18957') ?>"><code>/**
 * @template T of \Cake\ORM\Table
 * @param class-string&lt;T&gt;|string|null $alias
 * @return ($alias is class-string&lt;T&gt; ? T : \Cake\ORM\Table)
 */
public function fetchTable(?string $alias = null): Table</code></pre>
                    </div>
                    <p class="ts-note"><?= $lang->value('PR rozlišuje plně kvalifikovaný název třídy od běžného aliasu tabulky.', 'The PR distinguishes a fully qualified table class name from a regular table alias.') ?></p>
                </div>
                <div class="ts-diagnostic-side"><div class="diagnostic-box"><div class="diag-header"><strong><?= $lang->value('Výklad signatury', 'Reading the signature') ?></strong></div><p><?= $lang->value('Pro class-string je typem T. Pro řetězcový alias nebo null zůstává návratovým typem obecná Cake ORM Table.', 'For a class-string, the return type is T. For a string alias or null, the return type remains the general Cake ORM Table.') ?></p></div></div>
            </div>
        </div>
        <p class="ts-caveat"><?= $lang->value('Zkrácený výřez přijaté změny v PHPDoc. Nezobrazuje běh PHPStan ani slib bezchybnosti aplikace.', 'A shortened PHPDoc excerpt from the merged change. It does not show a PHPStan run or promise an error-free application.') ?></p>
        <p><a class="inline-link" href="https://github.com/cakephp/cakephp/pull/18957" target="_blank" rel="noopener noreferrer"><?= $lang->value('Otevřít přijatý PR #18957', 'Open merged PR #18957') ?>&nbsp;↗</a></p>
        <noscript><p><?= $lang->value('PR #18957 doplnil podmíněný návratový typ: class-string&lt;T&gt; vede na T, běžný alias na Cake ORM Table.', 'PR #18957 added a conditional return type: class-string&lt;T&gt; resolves to T, while a regular alias resolves to Cake ORM Table.') ?></p></noscript>
    </div>
</section>
