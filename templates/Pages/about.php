<?php
declare(strict_types=1);

use App\Support\Language;

/** @var Language $lang */
?>
<section class="page-hero shell about-hero">
    <span class="eyebrow">PHP · CAKEPHP · DEVELOPER TOOLING</span>
    <h1>Adam Halfar</h1>
    <p><?= $lang->value('Navrhuju, jak backendové aplikace ukládají a ověřují data. U ukázek rozlišuji skutečný zdrojový výřez od koncepční simulace.', 'I design how backend applications store and validate data. The examples here distinguish source-backed results from conceptual simulations.') ?></p>
</section>

<section class="section shell about-grid">
    <div>
        <h2><?= $lang->value('Jak pracuji', 'How I work') ?></h2>
        <p><?= $lang->value('V přijatém CakePHP #18957 jsem zpřesnil PHPDoc tak, aby PHPStan dokázal odvodit konkrétní typ tabulky. V MutaUI jsem zvolil Mutagen CLI místo vlastní implementace přenosového protokolu.', 'In merged CakePHP PR #18957, I refined the PHPDoc so PHPStan can infer a concrete table type. In MutaUI, I chose Mutagen CLI instead of implementing the transfer protocol.') ?></p>
        <p><?= $lang->value('Local AI Hub ukazuje výběr kódu z malého fixture repozitáře. Výsledek je deterministický a ukázka přiznává, když hledaný symbol nenajde.', 'Local AI Hub shows code selection from a small fixture repository. The result is deterministic, and the example says when a symbol is not found.') ?></p>
        <a class="btn btn-ghost" href="<?= $lang->path('/open-source') ?>"><?= $lang->value('Vybrané upstream změny', 'Selected upstream changes') ?></a>
    </div>
    <aside class="portfolio-profile" aria-labelledby="profile-links-title">
        <h2 id="profile-links-title"><?= $lang->value('Můj profil a kontakt', 'Profile & Contact') ?></h2>
        <a href="mailto:portfolio@adam-halfar.cz">
            <strong><?= $lang->value('E-mail', 'Email') ?></strong><span>portfolio@adam-halfar.cz</span>
        </a>
        <a href="https://cz.linkedin.com/in/adam-halfar-7b301a1a2" target="_blank" rel="noopener noreferrer">
            <strong>LinkedIn</strong><span><?= $lang->value('Profesní profil', 'Professional profile') ?> ↗</span>
        </a>
        <a href="https://github.com/Harfusha" target="_blank" rel="noopener noreferrer">
            <strong><?= $lang->value('GitHub', 'GitHub') ?></strong><span>@Harfusha ↗</span>
        </a>
        <a href="<?= $lang->path('/projects') ?>">
            <strong><?= $lang->value('Projekty', 'Projects') ?></strong><span><?= $lang->value('10 zdokumentovaných projektů', '10 documented projects') ?> ↗</span>
        </a>
        <a href="<?= $lang->path('/journal') ?>">
            <strong><?= $lang->value('Vývojový deník', 'Development journal') ?></strong><span><?= $lang->value('Zápisky a technická rozhodnutí', 'Notes and technical decisions') ?> ↗</span>
        </a>
    </aside>
</section>

<section class="section shell profile-work" aria-labelledby="profile-experience-title">
    <h2 id="profile-experience-title"><?= $lang->value('Profesní zkušenost', 'Professional experience') ?></h2>
    <div class="profile-work-list">
        <article>
            <h3><?= $lang->value('PHP vývojář · Seonet Multimedia s.r.o.', 'PHP Developer · Seonet Multimedia s.r.o.') ?></h3>
            <p><?= $lang->value('Od srpna 2021 pracuji jako PHP vývojář v Seonet Multimedia.', 'I have worked as a PHP developer at Seonet Multimedia since August 2021.') ?></p>
        </article>
        <article>
            <h3><?= $lang->value('Python vývojář · Slezská nemocnice', 'Python Developer · Silesian Hospital') ?></h3>
            <p><?= $lang->value('V březnu až květnu 2019 jsem vytvořil program pro rozdělení služeb hematologického oddělení.', 'From March to May 2019, I built a shift scheduling program for the hematology department.') ?></p>
        </article>
    </div>
    <a class="inline-link" href="https://cz.linkedin.com/in/adam-halfar-7b301a1a2" target="_blank" rel="noopener noreferrer"><?= $lang->value('Zdroj: profil na LinkedIn', 'Source: LinkedIn profile') ?> <span aria-hidden="true">↗</span></a>
</section>

<section class="section shell profile-work" aria-labelledby="profile-work-title">
    <h2 id="profile-work-title"><?= $lang->value('Jak se to promítá do práce', 'What that looks like in practice') ?></h2>
    <div class="profile-work-list">
        <article>
            <h3><?= $lang->value('Backend a datová rozhraní', 'Backends and data contracts') ?></h3>
            <p><?= $lang->value('V CakePHP a PHP 8.5 striktně odděluji doménové modely od prezentační vrstvy. Repozitáře poskytují typově bezpečná data a veřejný JSON koncový bod nabízí stejnou konzistenci externím klientům i offline renderu.', 'In CakePHP and PHP 8.5, I strictly decouple domain models from presentation layers. Repositories provide type-safe data structures, with public JSON endpoints ensuring consistency for external clients and offline SSR.') ?></p>
            <a class="inline-link" href="/api/v1/projects?lang=<?= $lang->code ?>"><?= $lang->value('Otevřít JSON katalog', 'Open the JSON catalog') ?> <span aria-hidden="true">↗</span></a>
        </article>
        <article>
            <h3><?= $lang->value('Nástroje pro vývojáře', 'Developer tools') ?></h3>
            <p><?= $lang->value('U Local AI Hubu je klíčová dohledatelnost ke zdroji. Deterministická část Hubu vrací dohledatelné výřezy zdrojového kódu. Při využití jazykového modelu lze odpověď porovnat s podklady a ověřit v SQLite WAL ledgeru.', 'With Local AI Hub, traceability is paramount. The deterministic part of the Hub retrieves traceable source code slices. When a language model is used, its output can be verified against the source and inspected in the SQLite WAL ledger.') ?></p>
            <a class="inline-link" href="<?= $lang->path('/projects/local-ai-hub') ?>"><?= $lang->value('Případová studie Local AI Hub', 'Local AI Hub case study') ?> <span aria-hidden="true">↗</span></a>
        </article>
        <article>
            <h3><?= $lang->value('Provoz a obnova', 'Operations and recovery') ?></h3>
            <p><?= $lang->value('Domácí infrastrukturu řídím deklarativně v Ansible. Deterministický model sítě mapuje závislosti služeb, což umožňuje simulovat výpadky uzlů a plánovat řízenou obnovu.', 'I manage home infrastructure declaratively in Ansible. A deterministic network topology models service dependencies, enabling outage simulations and structured recovery planning.') ?></p>
            <a class="inline-link" href="<?= $lang->path('/homelab#network-model') ?>"><?= $lang->value('Mapa domácí sítě', 'Home network map') ?> <span aria-hidden="true">↗</span></a>
        </article>
    </div>
</section>
