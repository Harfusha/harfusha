<?php
declare(strict_types=1);

use App\Support\Language;

/** @var Language $lang */
?>
<section class="page-hero shell about-hero">
    <span class="eyebrow"><?= $lang->value('PHP · CAKEPHP · VÝVOJÁŘSKÉ NÁSTROJE', 'PHP · CAKEPHP · DEVELOPER TOOLS') ?></span>
    <h1>Adam Halfar</h1>
    <p><?= $lang->value('Věnuji se backendům v PHP a vývojářským nástrojům. Řeším, jak bezpečně pracovat s daty, zpřehlednit práci s repozitáři a automatizovat provoz.', 'I build PHP backends and developer tools, with a focus on safe data handling, useful repository workflows, and reliable operations.') ?></p>
    <div class="about-hero-actions">
        <a class="btn btn-primary" href="<?= $lang->path('/projects') ?>"><?= $lang->value('Prohlédnout projekty', 'Browse projects') ?></a>
        <a class="btn btn-ghost" href="mailto:portfolio@adam-halfar.cz"><?= $lang->value('Napsat e-mail', 'Email me') ?></a>
    </div>
</section>

<section class="section shell about-grid">
    <div>
        <h2><?= $lang->value('Jak pracuji', 'How I work') ?></h2>
        <p><?= $lang->value('V přijatém CakePHP #18957 jsem zpřesnil PHPDoc tak, aby PHPStan dokázal odvodit konkrétní typ tabulky. V MutaUI jsem zvolil Mutagen CLI místo vlastní implementace přenosového protokolu.', 'In merged CakePHP PR #18957, I refined the PHPDoc so PHPStan can infer a concrete table type. In MutaUI, I chose Mutagen CLI instead of implementing the transfer protocol.') ?></p>
        <p><?= $lang->value('Local AI Hub je lokální nástroj pro hledání relevantního kódu v repozitáři. Portfolio obsahuje malou interaktivní ukázku nad fixture repozitářem; případová studie vysvětluje širší účel Hubu.', 'Local AI Hub is a local tool for finding relevant code in a repository. The portfolio includes a small interactive example using a fixture repository; the case study explains the Hub’s broader purpose.') ?></p>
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
    <div class="profile-work-list profile-work-list--experience">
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
            <p><?= $lang->value('Local AI Hub pomáhá rychle najít související kód a zachovat cestu k jeho zdroji. Začíná přesným vyhledáním symbolu; širší kontext přidává, až když samotný výřez nestačí.', 'Local AI Hub helps find related code while keeping its source traceable. It starts with an exact symbol lookup and expands context only when the source slice is not enough.') ?></p>
            <a class="inline-link" href="<?= $lang->path('/projects/local-ai-hub') ?>"><?= $lang->value('Případová studie Local AI Hub', 'Local AI Hub case study') ?> <span aria-hidden="true">↗</span></a>
        </article>
        <article>
            <h3><?= $lang->value('Provoz a obnova', 'Operations and recovery') ?></h3>
            <p><?= $lang->value('Domácí infrastrukturu řídím deklarativně v Ansible. Deterministický model sítě mapuje závislosti služeb, což umožňuje simulovat výpadky uzlů a plánovat řízenou obnovu.', 'I manage home infrastructure declaratively in Ansible. A deterministic network topology models service dependencies, enabling outage simulations and structured recovery planning.') ?></p>
            <a class="inline-link" href="<?= $lang->path('/homelab#network-model') ?>"><?= $lang->value('Mapa domácí sítě', 'Home network map') ?> <span aria-hidden="true">↗</span></a>
        </article>
    </div>
</section>
