<?php
declare(strict_types=1);

use App\Support\Html;
use App\Support\Language;

/** @var Language $lang */
?>
<section class="page-hero shell">
    <span class="eyebrow"><?= $lang->value('PŘÍSPĚVKY DO OPEN-SOURCE PROJEKTŮ', 'OPEN-SOURCE CONTRIBUTIONS') ?></span>
    <h1><?= $lang->value('Moje příspěvky do open source', 'My open-source contributions') ?></h1>
    <p><?= $lang->value('Konkrétní změny v CakePHP, DebugKitu, Chronosu a Rectoru. U každé ukázky je odkaz na sloučený pull request.', 'Specific changes to CakePHP, DebugKit, Chronos and Rector, each linked to its merged pull request.') ?></p>
    <div class="page-hero-links">
        <a class="inline-link" href="#type-safety-lab"><?= $lang->value('Type Safety Lab (PR #18957)', 'Type Safety Lab (PR #18957)') ?> <span aria-hidden="true">↓</span></a>
        <a class="inline-link" href="#featured-contributions-title"><?= $lang->value('Vybrané příspěvky', 'Selected contributions') ?> <span aria-hidden="true">↓</span></a>
    </div>
</section>

<section class="shell section" aria-labelledby="featured-contributions-title">
    <div class="section-heading">
        <div>
            <span class="eyebrow"><?= $lang->value('VÝBĚR ZMĚN', 'SELECTED CHANGES') ?></span>
            <h2 id="featured-contributions-title"><?= $lang->value('Vybrané příspěvky', 'Selected contributions') ?></h2>
            <p><?= $lang->value('Vybrané změny a jejich konkrétní dopad na kód.', 'Selected changes and their specific effect on the code.') ?></p>
        </div>
    </div>

    <div class="featured-contributions">
        <article class="featured-contribution-card">
            <div>
                <div class="fc-header">
                    <span class="fc-repo">cakephp-ide-helper #358</span>
                    <span class="fc-badge"><?= $lang->value('Sloučeno upstream', 'Merged upstream') ?></span>
                </div>
                <h3><?= $lang->value('Přesnější anotace pro CakePHP', 'More precise CakePHP annotations') ?></h3>
                <p class="fc-desc"><?= $lang->value('Zpřesnil jsem generování anotací pro IDE a statickou analýzu. Navazující změny zpřesnily parametry paginace a metody findOrCreate a opravily nesprávně používaný přepínač.', 'I improved the generated annotations used by IDEs and static analysis. Follow-up changes refined pagination and findOrCreate parameters and corrected a flag.') ?></p>
            </div>
            <div class="fc-meta">
                <span>PHPStan &amp; IDE</span>
                <a class="inline-link" href="https://github.com/dereuromark/cakephp-ide-helper/pull/358" target="_blank" rel="noopener noreferrer">PR #358</a>
                <a class="inline-link" href="https://github.com/dereuromark/cakephp-ide-helper/pull/359" target="_blank" rel="noopener noreferrer">PR #359</a>
                <a class="inline-link" href="https://github.com/dereuromark/cakephp-ide-helper/pull/360" target="_blank" rel="noopener noreferrer">PR #360</a>
            </div>
        </article>
        <article class="featured-contribution-card" id="cakephp-17827">
            <div>
                <div class="fc-header">
                    <span class="fc-repo">cakephp/cakephp #17827</span>
                    <span class="fc-badge"><?= $lang->value('Sloučeno do jádra', 'Merged in core') ?></span>
                </div>
                <h3><?= $lang->value('PHPStan teď pozná typ tabulky z asociace', 'PHPStan now recognizes target table types from associations') ?></h3>
                <p class="fc-desc"><?= $lang->value('Do tříd BelongsTo a BelongsToMany přibyla generická šablona a anotace @mixin. Vývojář tak získá okamžité napovídání metod a statickou typovou kontrolu cílové tabulky bez ručních anotací.', 'Generic templates and @mixin annotations were added to BelongsTo and BelongsToMany. Developers get immediate IDE autocompletion and static type safety on the target table without manual docblocks.') ?></p>
                <div class="code-block">
                    <div class="code-header">
                        <span>src/ORM/Association/BelongsTo.php</span>
                        <span class="code-tag">PHPStan & Generics</span>
                    </div>
                    <pre class="code-content" role="region" tabindex="0" aria-label="<?= sprintf($lang->value('Rozdíl v kódu: %s', 'Code diff: %s'), 'CakePHP #17827') ?>"><code><span class="code-diff-add">+  * @template T of \Cake\ORM\Table</span>
<span class="code-diff-add">+  * @mixin T</span>
class BelongsTo extends Association</code></pre>
                </div>
            </div>
            <div class="fc-meta">
                <span>CakePHP 4.x ORM</span>
                <a class="inline-link" href="https://github.com/cakephp/cakephp/pull/17827" target="_blank" rel="noopener noreferrer"><?= $lang->value('GitHub PR #17827', 'GitHub PR #17827') ?>&nbsp;<span aria-hidden="true">↗</span></a>
            </div>
        </article>

        <article class="featured-contribution-card" id="debugkit-1022">
            <div>
                <div class="fc-header">
                    <span class="fc-repo">cakephp/debug_kit #1022</span>
                    <span class="fc-badge"><?= $lang->value('Sloučeno do jádra', 'Merged in core') ?></span>
                </div>
                <h3><?= $lang->value('DebugKit: komprese dat panelů', 'DebugKit: Compressing panel data') ?></h3>
                <p class="fc-desc"><?= $lang->value('Příspěvek komprimuje obsah panelu pomocí gzdeflate při zápisu a při čtení jej rozbalí. Běžné promazání záznamů a pomalejší SQLite VACUUM mají oddělené pravděpodobnosti spuštění; příspěvek nedokládá konkrétní úsporu času ani I/O.', 'The contribution deflates panel content on write and inflates it on read. Routine row cleanup and the slower SQLite VACUUM have separate trigger probabilities; the change does not establish a specific time or I/O saving.') ?></p>
                <div class="code-block">
                    <div class="code-header">
                        <span>src/Model/Entity/Panel.php · commit acfbc05db2b5ec3540f6a90d28452dd368754bb7</span>
                        <span class="code-tag">gzdeflate · level 9</span>
                    </div>
                    <pre class="code-content" role="region" tabindex="0" aria-label="<?= sprintf($lang->value('Výřez skutečné změny: %s', 'Excerpt from the actual change: %s'), 'DebugKit #1022') ?>"><code><span class="code-diff-add">+ if (is_string($content) &amp;&amp; function_exists('gzdeflate')) {</span>
<span class="code-diff-add">+     $contentDeflated = gzdeflate($content, 9);</span>
<span class="code-diff-add">+     if ($contentDeflated !== false) {</span>
<span class="code-diff-add">+         $content = $contentDeflated;</span>
<span class="code-diff-add">+     }</span>
<span class="code-diff-add">+ }</span></code></pre>
                </div>
            </div>
            <div class="fc-meta">
                <span>DebugKit Diagnostics</span>
                <a class="inline-link" href="https://github.com/cakephp/debug_kit/blob/acfbc05db2b5ec3540f6a90d28452dd368754bb7/src/Model/Entity/Panel.php" target="_blank" rel="noopener noreferrer"><?= $lang->value('Zdrojový soubor v přijatém commitu', 'Source at merged commit') ?>&nbsp;<span aria-hidden="true">↗</span></a>
                <a class="inline-link" href="https://github.com/cakephp/debug_kit/pull/1022" target="_blank" rel="noopener noreferrer"><?= $lang->value('GitHub PR #1022', 'GitHub PR #1022') ?>&nbsp;<span aria-hidden="true">↗</span></a>
                <a class="inline-link" href="https://github.com/cakephp/debug_kit/pull/1023" target="_blank" rel="noopener noreferrer"><?= $lang->value('Backport pro CakePHP 4', 'CakePHP 4 backport') ?> #1023</a>
            </div>
        </article>

        <article class="featured-contribution-card">
            <div>
                <div class="fc-header">
                    <span class="fc-repo">rectorphp/rector-src #6201</span>
                    <span class="fc-badge"><?= $lang->value('Sloučeno do jádra', 'Merged in core') ?></span>
                </div>
                <h3><?= $lang->value('Rector: odebrání pravidla z výchozí sady', 'Rector: Removing a rule from the default set') ?></h3>
                <p class="fc-desc"><?= $lang->value('Pull request odebral SimplifyUselessVariableRector z výchozí sady Code Quality. Zachovává tak při jejím použití mezilehlé proměnné; samostatně lze pravidlo dál zapnout.', 'The pull request removed SimplifyUselessVariableRector from the default Code Quality set. Intermediate variables therefore remain when using that set; the rule can still be enabled separately.') ?></p>
                <div class="code-block">
                    <div class="code-header">
                        <span>src/Config/Level/CodeQualityLevel.php</span>
                        <span class="code-tag">Rector & AST</span>
                    </div>
                    <pre class="code-content" role="region" tabindex="0" aria-label="<?= sprintf($lang->value('Rozdíl v kódu: %s', 'Code diff: %s'), 'Rector #6201') ?>"><code><span class="code-diff-del">- use Rector\CodeQuality\Rector\FunctionLike\SimplifyUselessVariableRector;</span>
<span class="code-diff-del">- SimplifyUselessVariableRector::class,</span></code></pre>
                </div>
            </div>
            <div class="fc-meta">
                <span>Rector AST Engine</span>
                <a class="inline-link" href="https://github.com/rectorphp/rector-src/pull/6201" target="_blank" rel="noopener noreferrer"><?= $lang->value('GitHub PR #6201', 'GitHub PR #6201') ?>&nbsp;<span aria-hidden="true">↗</span></a>
            </div>
        </article>

        <article class="featured-contribution-card" id="cakephp-18957">
            <div>
                <div class="fc-header">
                    <span class="fc-repo">cakephp/cakephp #18957</span>
                    <span class="fc-badge"><?= $lang->value('Sloučeno do jádra', 'Merged in core') ?></span>
                </div>
                <h3><?= $lang->value('CakePHP ORM: typ tabulky podle FQCN', 'CakePHP ORM: Table type from an FQCN') ?></h3>
                    <p class="fc-desc"><?= $lang->value('PHPStan rozpozná konkrétní typ vrácené tabulky podle předané class-string.', 'PHPStan can infer the returned table type from a class-string argument.') ?></p>
                <div class="code-block">
                    <div class="code-header">
                        <span>src/ORM/Locator/LocatorAwareTrait.php</span>
                        <span class="code-tag">Type Safety & ORM</span>
                    </div>
                    <pre class="code-content" role="region" tabindex="0" aria-label="<?= sprintf($lang->value('Rozdíl v kódu: %s', 'Code diff: %s'), 'CakePHP #18957') ?>"><code><span class="code-diff-add">+ @template T of \Cake\ORM\Table</span>
<span class="code-diff-add">+ @param class-string&lt;T&gt;|string|null $alias</span>
<span class="code-diff-add">+ @return ($alias is class-string&lt;T&gt; ? T : \Cake\ORM\Table)</span></code></pre>
                </div>
            </div>
            <div class="fc-meta">
                <span>CakePHP 5.x ORM Core</span>
                <a class="inline-link" href="https://github.com/cakephp/cakephp/pull/18957" target="_blank" rel="noopener noreferrer"><?= $lang->value('GitHub PR #18957', 'GitHub PR #18957') ?>&nbsp;<span aria-hidden="true">↗</span></a>
            </div>
        </article>

        <article class="featured-contribution-card">
            <div>
                <div class="fc-header">
                    <span class="fc-repo">cakephp/chronos #460</span>
                    <span class="fc-badge"><?= $lang->value('Sloučeno do jádra', 'Merged in core') ?></span>
                </div>
                <h3><?= $lang->value('Chronos: přesné návratové typy metod pro hledání data', 'Chronos: Correct return types for date-finding methods') ?></h3>
                <p class="fc-desc"><?= $lang->value('Metody jako next(), previous() a firstOfMonth() deklarovaly mixed. Pull request zpřesnil jejich PHPDoc na static a u nthOfMonth() na static|false.', 'Methods such as next(), previous() and firstOfMonth() declared mixed. The pull request refined their PHPDoc to static and nthOfMonth() to static|false.') ?></p>
                <div class="code-block">
                    <div class="code-header">
                        <span>src/ChronosInterface.php</span>
                        <span class="code-tag">Chronos & PHPDoc</span>
                    </div>
                    <pre class="code-content" role="region" tabindex="0" aria-label="<?= sprintf($lang->value('Rozdíl v kódu: %s', 'Code diff: %s'), 'Chronos #460') ?>"><code><span class="code-diff-del">-      * @return mixed</span>
<span class="code-diff-add">+      * @return static</span>
     public function next(?int $dayOfWeek = null);</code></pre>
                </div>
            </div>
            <div class="fc-meta">
                <span>Chronos 2.x</span>
                <a class="inline-link" href="https://github.com/cakephp/chronos/pull/460" target="_blank" rel="noopener noreferrer"><?= $lang->value('GitHub PR #460', 'GitHub PR #460') ?>&nbsp;<span aria-hidden="true">↗</span></a>
            </div>
        </article>

        <article class="featured-contribution-card">
            <div>
                <div class="fc-header">
                    <span class="fc-repo">cakephp/cakephp #17974</span>
                    <span class="fc-badge"><?= $lang->value('Sloučeno do jádra', 'Merged in core') ?></span>
                </div>
                <h3><?= $lang->value('CakePHP: kontext požadavku při odpojení s transakcí', 'CakePHP: Request context on disconnect with a transaction') ?></h3>
                <p class="fc-desc"><?= $lang->value('Při neočekávaném ukončení běhu s otevřenou databázovou transakcí bylo v produkčních záznamech obtížné dohledat původce. Pull request rozšiřuje varování driveru o cílovou URI požadavku a klientskou IP adresu pro přesné trasování chybujícího kontroleru.', 'When a worker terminates abruptly with an uncommitted database transaction, diagnosing the originating request from production logs was difficult. The pull request augments the driver warning with the request URI and client IP for immediate trace-back to the failing controller.') ?></p>
                <div class="code-block">
                    <div class="code-header">
                        <span>src/Database/Connection.php</span>
                        <span class="code-tag">Database & Logging</span>
                    </div>
                    <pre class="code-content" role="region" tabindex="0" aria-label="<?= sprintf($lang->value('Rozdíl v kódu: %s', 'Code diff: %s'), 'CakePHP #17974') ?>"><code><span class="code-diff-add">+ $requestUrl = $_SERVER['REQUEST_URI'] ?? '';</span>
<span class="code-diff-add">+ if ($requestUrl) { $message .= "\nRequest URL: " . $requestUrl; }</span>
<span class="code-diff-add">+ $clientIp = $_SERVER['REMOTE_ADDR'] ?? '';</span>
<span class="code-diff-add">+ if ($clientIp) { $message .= "\nClient IP: " . $clientIp; }</span></code></pre>
                </div>
            </div>
            <div class="fc-meta">
                <span>CakePHP 5.x Database Driver</span>
                <a class="inline-link" href="https://github.com/cakephp/cakephp/pull/17974" target="_blank" rel="noopener noreferrer"><?= $lang->value('GitHub PR #17974', 'GitHub PR #17974') ?>&nbsp;<span aria-hidden="true">↗</span></a>
            </div>
        </article>
    </div>
</section>

<?php require dirname(__DIR__) . '/element/lab_typesafety.php'; ?>

<section class="shell section" aria-labelledby="activity-history-title">
    <h2 id="activity-history-title"><?= $lang->value('Další změny najdeš v upstream repozitářích.', 'Browse additional changes in the upstream repositories.') ?></h2>
    <a class="inline-link" href="https://github.com/Harfusha" target="_blank" rel="noopener noreferrer"><?= $lang->value('Otevřít profil Harfusha na GitHubu', 'Open Harfusha on GitHub') ?>&nbsp;↗</a>
</section>
