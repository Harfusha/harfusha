<?php
declare(strict_types=1);

use App\Domain\Project;
use App\Support\Language;

/** @var Project $project */
/** @var Language $lang */
$caseReading = match ($project->slug) {
    'local-ai-hub' => [
        $lang->value('Dohledat kontext v repozitáři bez plýtvání tokeny', 'Retrieve repository context without wasting token budget'),
        $lang->value('Nejdřív deterministický index, potom širší kontext', 'Query the deterministic index first, expand context only when needed'),
        $lang->value('Architektura a veřejný kód', 'Architecture and public source'),
        $lang->value('Každý výsledek patří ke konkrétní revizi. Odkaz na vydání najdete v úvodu.', 'Each result belongs to a specific revision. The release link is at the top.'),
    ],
    'mutaui' => [
        $lang->value('Zobrazit stav relací bez přepínání mezi příkazy', 'See session status without switching between commands'),
        $lang->value('Jedno okno pro relace a konflikty', 'One window for sessions and conflicts'),
        $lang->value('Desktopové rozhraní a profily', 'Desktop interface and profiles'),
        $lang->value('U každého záznamu uvádím verzi. Výsledek ruční zkoušky staršího balíčku nelze přenést na novější vydání.', 'Each record identifies its version. A manual check of an older package covers that build alone.'),
    ],
    'home-infrastructure' => [
        $lang->value('Zjistit, které služby závisejí na jednom hostu', 'See which services depend on a single host'),
        $lang->value('Propojit zařízení, služby a vybrané datové cesty', 'Connect devices, services and selected data paths'),
        $lang->value('Topologický model domácí sítě', 'Home network topology model'),
        $lang->value('Model vychází z konfigurace služeb. Výpadky se simulují přímo v prohlížeči.', 'The model uses service configuration to simulate outages in the browser.'),
    ],
    'woodbound' => [
        $lang->value('Udržet logistické trasy průjezdné i po generování světa', 'Keep logistics routes traversable after world generation'),
        $lang->value('Propojit generovací vrstvy s kontrolou jejich návaznosti', 'Connect world-generation layers and validate how they fit together'),
        $lang->value('Generátor a validace světa', 'Generator and world validation'),
        $lang->value('Ve dvaceti krocích generování světa v Unity kontroluji terén, vodní toky a průjezdnost cest.', 'The Unity prototype checks terrain, waterways and road access across twenty world generation stages.'),
    ],
    'scan2cad' => [
        $lang->value('Vést rekonstrukci CAD modelu ze skenu', 'Guide scan-to-CAD reconstruction'),
        $lang->value('Vyžadovat známé měřítko a potvrzení před geometrickými kroky', 'Require a known scale and explicit review at geometry steps'),
        $lang->value('Algoritmický postup rekonstrukce', 'Reconstruction pipeline'),
        $lang->value('Před exportem je potřeba ověřit měřítko skenu a geometrii rekonstruovaného dílu.', 'Before export, the scan scale and the reconstructed part’s geometry need checking.'),
    ],
    'tiskov' => [
        $lang->value('Přijmout poptávku, i když příprava tisku trvá', 'Accept a request while print preparation takes time'),
        $lang->value('Oddělit rychlé přijetí od pozdějšího zpracování', 'Separate request intake from later processing'),
        $lang->value('Návrhová architektura služby', 'Service architecture proposal'),
        $lang->value('Návrh odděluje potvrzení objednávky od výpočtů nad modelem. Provoz služby zatím není ověřený.', 'The proposal separates order confirmation from model processing. Operation of the service remains unverified.'),
    ],
    'shpotify' => [
        $lang->value('Zabránit starší změně v přepsání novější fronty', 'Prevent an older edit from overwriting a newer queue'),
        $lang->value('Kontrolovat verzi fronty a rozpoznat opakovaný požadavek', 'Check queue versions and recognise a retried request'),
        $lang->value('Správa stavu distribuované fronty', 'Distributed queue state management'),
        $lang->value('Verze fronty pomáhá odhalit opožděnou změnu. Identifikátor požadavku umožňuje rozpoznat opakovaný pokus.', 'The queue version helps detect stale changes. A request identifier helps recognise retries.'),
    ],
    'softwareinc-multiplayer' => [
        $lang->value('Odmítnout návrh bez oprávnění nebo aktuální verze', 'Reject proposals without authority or a current version'),
        $lang->value('Nechat hostitele ověřit roli, členství a verzi stavu', 'Have the host validate role, membership and state version'),
        $lang->value('Autoritativní síťový model', 'Authoritative networking model'),
        $lang->value('Hostitel kontroluje roli hráče a verzi hry před přijetím změny. Tato kontrola je součástí prototypu.', 'The prototype checks the player’s role and game state version on the host before accepting a change.'),
    ],
    'discord-bot' => [
        $lang->value('Oddělit provoz od údržby', 'Separate runtime from maintenance'),
        $lang->value('Spravovat službu přes Ansible a systemd', 'Manage the service through Ansible and systemd'),
        $lang->value('Provozní konfigurace a izolace', 'Operations setup and isolation'),
        $lang->value('Konfigurace popisuje službu systemd s vlastním uživatelským účtem a omezenými oprávněními.', 'The configuration defines a systemd service running under a dedicated account with limited permissions.'),
    ],
    'harfusha-lab' => [
        $lang->value('Prezentovat skutečnou backendovou expertízu a doložitelná technická rozhodnutí', 'Present genuine backend engineering expertise with verifiable architectural decisions'),
        $lang->value('Veřejné stránky v CakePHP 5 a redakční obsah ve dvou jazycích', 'Public pages in CakePHP 5 with bilingual editorial content'),
        $lang->value('Struktura webu a jeho zdrojový kód', 'Site structure and source code'),
        $lang->value('CakePHP vykresluje stránky na serveru. Interaktivní ukázky pracují s připravenými daty v prohlížeči.', 'CakePHP renders pages on the server. Interactive examples use prepared data in the browser.'),
    ],
    default => [
        $lang->value('Problém', 'Problem'),
        $lang->value('Přístup', 'Approach'),
        $lang->value('Dostupné podklady', 'Available evidence'),
        $project->summary($lang),
    ],
};
