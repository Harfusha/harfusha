# Stav projektu a sjednocený plán

**Aktualizováno:** 3. 12. 2026
**Výchozí revize:** `00232282ec49f61ffb2ba658646a142dfce4379b` (`master`, čistý checkout, shodný s `origin/master` před touto změnou)

Toto je jediný aktuální soupis stavů plánů, specifikací, auditů a handoffů. Technické návody zůstávají samostatně v dokumentaci. Původní auditní a verifikační záznamy zachovávají tehdejší důkazy a data; jejich původní `[ ]`, `OPEN` nebo počty nejsou automaticky dnešní backlog.

## Stav

### Hotovo v lokálním zdrojovém kódu

- **Redesign a důkazní obsah portfolia (16.–21. 11.):** obsah devíti studií, CZ/EN copy, navigace, ukázky, tematické skupiny, síťový model a úpravy přístupnosti prošly navazujícími implementačními plány. Pozdější obsahové revize zpřesnily hranice tvrzení.
- **Portfolio credibility a navazující auditní opravy (20.–29. 11.):** položky odškrtnuté v plánu zahrnují katalog, profily, rozhodnutí, deník, lokalizaci, evidence a responzivní rozvržení. Jejich doložené kontroly platí pro revize uvedené v plánu, nikoli automaticky pro produkci.
- **Opravy z návrhu 30. 11., úkoly 1–5:** rozvržení studií, mobilní ovladače, lokalizované metody a limity důkazů, přístupné názvy oblastí Contextu, fingerprintované assety, HTTP smoke v CI/release a oprava argumentů recovery verifieru. Původní plán uvádí cílená ověření a CI pro tehdejší revizi.
- **Dodatečná vizuální a redakční kontrola z 30. 11., úkoly 7–9:** navazující commity `8d87066`, `9262d1e` a `bac0a66` řeší rozvržení a texty karet, náhledy a playgroundy, deník a rozhodnutí. Tím se doplnily původně nezaškrtnuté body v plánu; jeho původní záznam zůstává historický.
- **Selhání databáze v administraci (3. 12.):** PR #18–#20 opravily stavy výpadku databáze a rozlišily selhání čtení od prázdných výsledků. Kandidát PR #20 (`7079fc209a4500c54fb3c9da2a39965d1f104de1`) má 6/6 úspěšných CI kontrol; PR #20 je sloučen v `d95ed56a6f50cb891c9256254211592144376cf9`. Produkční chování tím ověřeno není.
- **Historické verifikace 13.–14. 11. a listopadové vydání:** uzavřené záznamy potvrzují jen konkrétní tehdejší běhy, archiv a nasazení popsané v příslušném souboru. Nejsou ověřením současné revize ani současného hostingu.

### Částečně hotovo — zbývá ověřit nebo splnit

- **Pracovní kandidát deníku (3. 12., zatím mimo master):** přidává CZ/EN záznam o opravě čtení v administraci a jeho detail do browser smoke. `audit-public.py` prošel; offline HTML audit vykreslil 176 stránek; browser smoke prošel 418 kontrolami; axe prošel 176 tras v obou motivech bez nálezů. Offline kontroly použily místní PHP 8.5.6, které nedosahuje podporovaného minima 8.5.12. Změna deníku a browser testu v commitu `7f97b44` prošla push CI `47094289096` ve všech třech jobech; tato navazující dokumentační změna čeká na CI. Release approval uděleno nebylo.
- **Sdílené CSS (3. 12.):** ze dvou mobilních media queries zmizelo 123 řádků duplicitních pravidel `.code-*`; globální pravidla zůstala zachována. CSS se zmenšilo z 156 425 na 153 704 B a při deterministickém gzip úrovně 9 z 28 011 na 27 758 B; nejde o měření přenosu serverem ani Core Web Vitals. Browser smoke po změně prošel 418 kontrolami a mobilní snímek stránky Open-source s osmi bloky kódu byl vizuálně zkontrolován. Nový kandidát s touto úpravou čeká na vlastní CI; jde o odstranění duplicit, ne o dokončení celého design-system refaktoringu.
- **MutaUI release (3. 12.):** oficiální GitHub release v9.7.0 z 1. 12. a balíčky Windows, Linux, macOS ARM64 a x86_64 byly ověřeny proti release stránce a API. Katalog, evidence a test odkazují na v9.7.0; lokalizované case copy neopakuje verzi ani datum, které vykresluje katalog. Historický zápis i demo v9.6.0 zůstaly zachované. Dostupnost balíčků není tvrzením o běhové kompatibilitě.
- **Uživatelská a provozní přejímka:** plán z 30. 11. vyžaduje čerstvé schválení přesného veřejného obsahu, sestavení a kontrolu produkčního archivu, rollback preimages, staging a následný produkční smoke. Tyto kroky zde provedeny nebyly. Produkci ani databázi tato práce neměnila.
- **Ruční ověření mobilního menu:** Chromium testy pokrývají klávesnici a breakpointy; fyzický dotyk na zařízení zůstává podle ledgeru neověřen.
- **Doručení kontaktu:** odkaz a responzivní vykreslení jsou doložené; skutečné doručení e-mailu nebylo ověřeno.
- **GitHub pravidla repozitáře:** kontrola nastavení 2. 12. 2026 nenašla classic branch protection rules ani repository rulesets. Na úrovni těchto pravidel proto nejsou nastavené required checks ani požadavky na review; nová pravidla nebyla přidána.
- **Úplné nové přezkoumání všech kritérií auditního ledgeru:** ledger uvádí historický součet 247 položek: 233 `VERIFIED`, 10 `IMPLEMENTED`, 4 `OPEN` podle stavu zaznamenaného 28. 11. 2026. Tento součet není přepočtem stavu po novějších opravách. Čtyři původně otevřené položky byly `UX03` (dotykové zařízení), `ABOUT01` (doručení e-mailu), `N-REL-01` (úplný přezkum kritérií) a `N-REL-04` (pravidla GitHubu); výše uvedené ruční a hostingové mezery zůstávají částečné.
- **Uzavření plánů Local AI Hub:** pracovní metadata níže si proti novějšímu zdrojovému kódu odporují nebo čekají na externí bránu. Výpis plánů 2. 12. 2026 potvrdil pět uložených plánů, nikoli správnost jejich dílčích stavů vůči aktuálnímu zdroji. Soubory plánů nebyly touto prací upraveny.
- **Produkční preflight:** aktuální Hub release plán uvádí, že hosting vrací PHP 8.5.13, ale příkazy z FTP/SSH nelze spustit; čeká se na výstup `scripts/preflight.php` přes hostingový CRON nebo panel. Přístupové údaje do panelu nejsou k dispozici. Jde o historický záznam v pracovním plánu, nikoli nově ověřený stav hostingu.
- **CI přesného masteru:** [push workflow `47088227026`](https://github.com/Harfusha/harfusha/actions/runs/47088227026) pro `d95ed56a6f50cb891c9256254211592144376cf9` dokončilo 3. 12. 2026 v 10:53 UTC všechny tři joby (`application`, `static`, `browser-offline`) úspěšně. Tento běh ověřuje přesný merge commit, nikoli produkční hosting.

### Průběžný přezkum ledgeru 3. 12. 2026

Na revizi `58d876e1c8820c0fbaec5cbba99805b0f1e531dd` mechanická kontrola 247 řádků nalezla 38 řádků s alespoň jednou doslovnou cestou, která v checkoutu neexistuje: `UX01`, `HOME04`, `LIST01`, `LIST04`, `NOW01`–`NOW03`, `LOG01`, `INFRA04`, `SEO01`, `SEO03`, `SEO04`, `PERF03`, `HTTP01`, `HTTP03`, `OPS02`, `OPS03`, `OPS05`, `N-REL-06`, `N-OPS-01`, `N-OPS-02`, `N-SEC-01`, `N-SEC-02`, `N-SEC-05`, `N-SEC-08`–`N-SEC-12`, `N-DATA-01`, `N-DATA-03`, `N-DATA-04`, `N-DATA-06`, `N-ARCH-01`, `N-ARCH-04`, `N-SEO-02`, `N-PRO-07` a `OWN-05`. Kontrola zkoumala zpětnými apostrofy ohraničené cesty začínající `src/`, `templates/`, `webroot/`, `data/`, `scripts/`, `tests/`, `config/` nebo `docs/`; vynechala vzory s `*`, složenými závorkami a mezerami. Zahrnuje historické cesty i lokální konfiguraci, takže sama neprokazuje chyby implementace ani úplnost důkazů.

Například `LOG01` dnes používá `src/Service/ContentRepository.php` a `JournalFeed`: všech 67 kurátorovaných zápisků má `stable_id`, databázové záznamy používají vlastní ID a controller obsahuje přesměrování starých ID. Test `PublicRoutesTest` pokrývá konkrétní sloučený alias; tento dílčí přezkum nenahrazuje ověření všech historických odkazů. U `OWN-05` je aktuální test v `tests/Unit/PublicContentValidatorTest.php`, nikoli v historicky uvedené cestě. Žádné označení `VERIFIED` nebylo touto kontrolou znovu potvrzeno; úplný přezkum kritérií zůstává otevřený.

U `N-OPS-02` historická položka požaduje alert, recovery event a runbook, ale jako řešení uvádí migrace; citované testy proto samy nesvědčí o splnění monitorovacího scénáře. U `N-SEC-11` požadavek zahrnuje autorovo schválení konkrétního redigovaného artefaktu a jeho hashe, které citované automatické kontroly nedokládají. Tyto nesoulady dokazují nedostatečnost původních důkazů, nikoli samy o sobě nepřítomnost implementace nebo schválení.

## Navazující přezkum obnovy

Při navazujícím přezkumu `OPS03`, `OPS06` a `N-OPS-03` bylo zjištěno, že jejich historický stav `VERIFIED` nedokládá současnou obnovu ani všechny jejich požadavky. Recovery skript navíc dříve nevyžadoval migraci deníkového indexu. Nyní ověřuje všechny migrační soubory aktuálního checkoutu, požadované sloupce a chybějící hodnoty indexu; jeho regresní Python testy používají simulované výstupy. Původní řádky ledgeru zůstávají historickým záznamem, nikoli novým důkazem.

CI commitu PR #10 `dfd719a2e12f7d18f0b9090d7097421ffbca776e` provedla skutečný dump a import do odděleného schématu jednorázové MySQL služby. Porovnala vybrané hodnoty projektového override, konceptu a publikovaného zápisku včetně data prvního zveřejnění. Jde o testovací data, nikoli produkční zálohu; obnova produkční zálohy, úplná integrita všech dat, hostingový postup a RPO/RTO zůstávají neověřené.

## Vizuální průchod veřejných stránek

Na základu `2eed59c2896a8159c14472ebeb66b737b81721fb` vznikl lokální offline náhled z kurátorovaných dat bez databáze. Pro 40 hlavních lokalizovaných tras (včetně deseti případových studií v obou jazycích) byly pořízeny celostránkové Chromium snímky v šířkách 390 a 1365 px, ve světlém i tmavém motivu. Snímky byly prohlédnuty v kontaktních listech; u MutaUI byl samostatně opraven způsob načtení lokálního posteru pro náhled a výsledek znovu zkontrolován. Při tomto přehledovém průchodu nebyla nalezena zjevná plošná chyba rozvržení. Nešlo o kontrolu každého detailu deníku, administrace, fyzického zařízení, čtečky obrazovky, dynamických DB override ani produkčního hostingu; zmenšené kontaktní listy nejsou důkazem čitelnosti každého textu.

## Auditní opravy sloučené v PR #3 (2. 12. 2026)

PR #3 byl sloučen do `master` merge commitem `d3713758ec6cb376e2a419b232995bcae07ab0ec`; commit PR je `044453f791d0615013fc2b9fb68ac0285823f4ff`. GitHub Actions API potvrzuje 6/6 úspěšných jobů pro PR commit (3 v běhu `pull_request`, 3 v běhu `push`) a 3/3 pro merge commit na `master`. Tyto výsledky ověřují uvedené commity; případné pozdější změny nejsou tímto ověřené. Nejde o potvrzení produkčního nasazení.

| Oblast | Implementováno v PR | Zbývající ověření |
| --- | --- | --- |
| Redakce | Revize a zámky, ochrana session, validace, audit, stránkování a hledání starších poznámek, zachování formuláře při zamítnutí, potvrzovaná obnova kurátorovaného projektu | Lokální admin testy i Chromium test odmítnutí a hledání prošly; produkční a release ověření zůstává otevřené |
| Veřejná data | Veřejné projekce evidence, zdrojové revize, jazykové a URL opravy, stabilní release cache s původem a expirací | Ověřit skutečné externí podklady a dynamický import při release |
| Deník | SQL filtrování, stránkování a počty společné časové osy, verziovaný normalizovaný vyhledávací index, validaci metadat před započtením i načtením, stabilní permalink | HTTP smoke a veřejné Firefox/WebKit server smoke prošly na kandidátu; produkční release ověření zůstává otevřené |
| Frontend | Samostatné moduly pro Homelab, labs a editor; striktní kontrola všech JS modulů; motivová ovládání; oprava roztaženého projektového selectoru a journal detail CSS; přesné fingerprinty při QA | Vizuální a přístupnostní ověření přesného finálního kandidátu zůstává otevřené; důkladný refactoring zbývajícího společného CSS není součástí tohoto ověření |
| Import a provoz | Kompletní atomický snapshot, adaptivní stránkování, časové limity, kontrola stárnutí, přesná sada migrací a kontrola obnovy | Skutečný import na cílovém hostingu, naplánovaný hostingový CRON |
| Release | Čistý zdrojový commit, přesná shoda balených souborů, rozšířený rozsah review receipt; Chromium, Firefox i WebKit server smoke scénářů editoru, motivu a layoutu prošly na kandidátu | Produkční archiv a jeho kontrola, schválení vlastníkem, staging, rollback a hostingový preflight |

Předchozí běh `46774385457` byl zrušen po další změně; jeho statická úloha našla křehký test počtu logovacích větví. Test byl přepracován na kontrolu sanitizovaných obslužných větví. Výše uvedené CI potvrzuje pozdější PR a merge commity, nikoli produkční hosting. Lokálně byl k dispozici izolovaný PHP **8.5.12** a MySQL **8.4.13**; produkční hosting ověřen nebyl. Nasazení, schválení veřejného obsahu a dokončení archivu nejsou deklarovány jako hotové.

Historické CI na commitu `12df9ee4cccfdb79f5640caafd4bdca10eced432` zůstává oddělené od novějšího ověření PR a merge commitů popsaného výše.

Lokální PHPUnit na Windows s PHP 8.5.12 prošel: **233 testů, 1 403 assertions, 9 přeskočených**. Samostatný běh v prostředí WSL/POSIX s PHP 8.5.4 prošel **9 testy, 460 assertions**; jde o užší sadu, ne druhý úplný běh. Python suite prošla **67 testy, 4 přeskočenými na Windows**. Všechny čtyři symlink scénáře byly ověřeny ve WSL s Pythonem 3.14.4 a PHP 8.5.4. Cílené testy administrace na izolovaném MySQL 8.4.13 ověřily obnovu, konflikt a vyhledávání (**3 testy, 29 assertions**). Skutečný upgrade databáze zachoval **4 seedované řádky a původní override**; neověřuje všechny migrační scénáře.

Lokální HTTP smoke prošel **11 stránkami** včetně XML, hlaviček, zamítnutého CRON požadavku, admin CSRF, cookies, loginu a logoutu. Chromium, Firefox i WebKit prošly server smoke scénářů editoru, motivu a layoutu. Chromium ověřil odmítnuté uložení editoru i zachování hledání. Offline render po přidání článku pokryl **174 stránek**; browser suite prošla **382 kontrolami**. Axe ověřil všech **174 stránek ve dvou motivech** bez actionable nálezů. Tyto běhy patří k lokálnímu kandidátu.

Vizuální kontrola skutečného HTTP serveru zahrnula administraci i 404 na desktopu a mobilu ve světlém i tmavém motivu. Ověřila také nová ovládání motivu a opravený rozměr projektového selectoru. Po opravě CSS detailu deníku bylo pořízeno a zkontrolováno **16 cílených screenshotů**; přidána byla regresní aserce cílená na tuto opravu. Následný offline render, browser checks a axe běh výše už obsahují opravený detail. Jde o lokální ověření kandidáta, nikoli finálního HEAD.

Předchozí lokální ověření proběhlo nad necommitovanými změnami z `3db9683`; novější důkazy jsou výše svázané s konkrétními commity. Produkční hosting a nasazení zůstávají neověřené. Zrušený CI běh ani historické výsledky nenahrazují kontroly budoucí release revize.

Zdrojový archiv commitu `12df9ee` byl vytvořen dvakrát se stejným SHA-256 `4867b02d37f856d146933678ed8294ab6f7ded93a11b4be21c94b2101dba7cd5`; obsahuje **353 souborů**, které po Git EOL filtru odpovídají commitu. Jde o source-only archiv, nikoli nasaditelný balíček; produkční archiv a jeho release kontrola zůstávají otevřené.

Předběžné lokální měření 2. 12. porovnalo master `2f957a0` s necommitovaným pracovním stromem nad `3db9683`: PHP 8.5.6, vestavěný server bez databáze, Chromium 141 headless, viewport 1365 × 768, bez throttlingu, 2 zahřívací a 7 měřených načtení na trasu. Medián LCP pro `/cs/`, `/en/projects`, `/cs/journal` byl 152 → 160 ms, 176 → 160 ms, 168 → 204 ms; přenesená data 581 317 → 533 253 B, 331 444 → 283 407 B, 501 518 → 455 074 B. CLS medián byl 0 → 0, 0 → 0 a 0,001284 → 0,001346. Samostatné měření Event Timing po pěti bězích naměřilo medián INP 32 → 32 ms pro dva kliky na změnu motivu a 24 → 24 ms pro vyhledání, výběr kategorie a reset projektů; práh záznamu byl 16 ms. V tomto srovnání nebyly měřeny Lighthouse ani databázové dotazy. Jde o výchozí orientační srovnání, nikoli výsledek finální revize ani produkčního hostingu; malý počet běhů neprokazuje malé časové rozdíly.

Doplňkové lokální měření na MySQL 8.4.13 použilo 1 000 syntetických veřejných řádků, z nichž 125 odpovídalo dotazu `/cs/journal?q=seedneedle`. Na PHP 8.5.6 a Chromium 141 proběhly 2 zahřívací a 5 měřených načtení; porovnávané odpovědi obsahovaly shodných prvních 60 výsledků. Medián TTFB se změnil z **153,3 na 75,6 ms**, zatímco počet SQL executions z **2 na 6**. Pro homepage byl medián TTFB **116,6 → 19,9 ms**; počet SQL executions se u ní neměřil. Porovnávané JSON zdroje/datové sady se lišily, takže výsledky nejsou kontrolovaným srovnáním a nelze z nich přisoudit příčinu rozdílů. TTFB zahrnuje i další části HTTP cesty a není čistým časem serverového renderování. Vzorek je malý a lokální; syntetický seed byl po měření odstraněn. Nejde o výsledek finálního HEAD ani produkčního výkonu.

Lighthouse 13.6.0 na Node 22.19.0, headless Chromium 141 a lokálním PHP 8.5.6 bez databáze porovnal master `2f957a0` s `12df9ee`: tři běhy na trasu a režim, simulované mobilní zpomalení a síť (RTT 150 ms), desktop RTT 40 ms. Mediány skóre/LCP/přenesených dat: úvod mobil **90/2851 ms/413 642 B → 93/2550 ms/365 552 B**, deník mobil **89/3002 ms/502 568 B → 87/3151 ms/456 475 B**, úvod desktop **100/520 ms/582 061 B → 100/522 ms/533 971 B**, deník desktop **100/642 ms/502 568 B → 100/641 ms/456 475 B**. Mobilní cíl 95 tedy nebyl spolehlivě dosažen. Všechny běhy měly TBT 0; mobilní CLS deníku mělo medián 0,002208. Lighthouse neměl interakční scénář ani field data pro INP. Jde o malý laboratorní vzorek s rozdílnými JSON zdroji, nikoli produkční měření nebo důkaz příčiny změny.

Experiment s oddělením stylů Connections naměřil na stejném lokálním prostředí mediány úvod **95/2401 ms/349 647 B** a deník **89/3003 ms/440 570 B** (skóre/LCP/přenos, tři mobilní běhy). Experiment však přesunul i sdílená pravidla světlého motivu a CI našlo chyby kontrastu na jiných stránkách; byl proto vrácen. Tyto výsledky nepopisují výsledný kód. Samostatný pokus o oddělení stylů detailu projektů byl vrácen kvůli porušenému parsování CSS. Pro ověřený základ `12df9ee` platí předchozí Lighthouse měření a mobilní cíl 95 zůstal nesplněný.

Samostatný experiment s přednačtením českého fontového subsetu proběhl ve stejném Lighthouse prostředí po třech mobilních bězích na trasu. Oproti základu se medián skóre/LCP změnil pro úvod z **93/2550 ms na 98/1951 ms** a pro deník z **87/3151 ms na 93/2551 ms**; přenos vzrostl o 110 B na stránku. Font se stahoval i před změnou, nyní požadavek začíná dříve. Deník přesto v těchto bězích nedosáhl cíle 95. `font-display: swap` zůstal zachován; stejné snímky v obou jazycích, motivech a velikostech byly pixelově shodné, síťová kontrola nenašla duplicitní stahování fontu. Jde o malý lokální vzorek bez reálných uživatelských INP dat, nikoli produkční měření.

Další lokální srovnání oddělení CSS projektové evidence vycházelo z masteru `f41ecb5` a necommitovaného kandidáta. Lighthouse 13.6.0, Node 22.19.0, Chromium 141 a PHP 8.5.6 bez databáze: tři mobilní běhy na trasu, viewport 412 × 823, simulované RTT 150 ms a 1 638,4 Kbps. Po sjednocení konců řádků medián skóre/LCP/přenosu pro úvod činil **98/1953,48 ms/365 639 B → 98/1953,70 ms/361 132 B** a pro deník **92/2702,25 ms/456 560 B → 92/2702,90 ms/452 053 B**. Přenos zahrnuje lokální server bez komprese; v každém běhu klesl o 4 507 B. Souběžné testy a malý vzorek neumožňují přisoudit změně rozdíly LCP; produkční výkon ani skutečné INP nebyly měřeny.

Samostatné porovnání stránkování deníku použilo dvě izolované kopie stejného kandidáta nad `3ee8cfc`, lišící se pouze limitem **60 → 20 záznamů na stránku**. Tři sekvenční mobilní běhy na variantu: Lighthouse 13.6.0, Node 22.19.0, Chrome 154.0.8037.58, PHP 8.5.6 bez DB a bez komprese, simulované RTT 150 ms, viewport 412 × 823. Medián skóre/LCP se změnil z **93/2554 ms na 96/2253 ms**, přenos HTML z **105 320 na 45 706 B** a počet DOM elementů z **917 na 395**. Všech 67 tehdejších záznamů zůstalo v obou jazycích ve stejném pořadí na stránkách archivu; RSS odkazy se nezměnily. Jde o lokální simulaci na malém vzorku, nikoli produkční měření; SQL dotazy ani uživatelské INP se neměřily.

Historický axe běh před přidáním článku zpracoval 174 offline náhledů: **172 skutečných veřejných URL a 2 zastaralé kopie**. Pozdější článek přidal dvě lokalizované URL; nový běh následně pokryl všech 174 skutečných stránek ve dvou motivech bez actionable nálezů. Výsledek platí pro tento lokální kandidát, ne pro finální HEAD ani produkci.

Vizuální kontrola staršího offline kandidáta pokryla 172 veřejných URL v češtině a angličtině: snímky desktopu a mobilu v obou motivech byly prohlédnuty jednotlivě nebo v kontaktních listech. Cílených 16 snímků pokrylo následnou opravu detailu deníku. Pozdější offline render zahrnul 174 URL a prošel 382 browser checks; automatické kontroly nenahrazují ruční kontrolu všech snímků ani ověření finální revize.

## Jednotný seznam dalších kroků

- [~] **Částečně hotovo — release:** připravit aktuální veřejný obsah a získat schválení jeho přesných hashů.
- [~] **Částečně hotovo — archiv:** sestavit produkční archiv a ověřit jeho obsah i rollback soubory.
- [~] **Částečně hotovo — staging a produkce:** dokončit stagingové kontroly; potom ověřit produkční trasy, assety a smoke podle [release postupu](RELEASE.md). Nasazení vyžaduje samostatný požadavek.
- [~] **Částečně hotovo — mobilní menu:** na skutečném mobilním zařízení projít otevření, zavření a návrat fokusu.
- [~] **Částečně hotovo — kontakt:** ověřit e-mailové doručení se souhlasem autora a přístupem k cílové schránce.
- [~] **Částečně hotovo — ochrana větve:** v GitHubu zkontrolovat ruleset/branch protection, required checks a schvalovací pravidla.
- [~] **Částečně hotovo — audit:** při dalším úplném auditu aktualizovat jednotlivé řádky ledgeru proti přesné revizi; nepřenášet staré počty jako dnešní důkaz.
- [~] **Částečně hotovo — Hub plán:** ověřit uzavření historického Hub plánu, až bude příslušná Hub akce dostupná.

Tyto kroky se týkají vydání a externí přejímky; nepřepisují hotové lokální implementační položky.

## Sjednocené zdroje a jejich stav

| Oblast | Zachovaný zdroj | Sjednocený stav |
| --- | --- | --- |
| Audit z 24. 11. a jeho 148 původních položek | [Audit](AUDIT-PORTFOLIA-2026-11-24.md), [úplný audit](AUDIT-PORTFOLIA-KOMPLETNI-2026-11-24.md), [realizace](REALIZACE-AUDITU-PORTFOLIA.md), [prompt/handoff pro Gemini](PROMPT-PRO-GEMINI-HARFUSHA.md), [ledger](IMPLEMENTATION-AND-VERIFICATION.md) | **Částečně hotovo:** stav položek je sloučen do tohoto přehledu a detailního historického ledgeru. Duplikované zadání a audit nejsou samostatné backlogy. Ledger si ponechává řádková ID a důkazy; nový kompletní řádkový přezkum čeká. |
| Master plán, release hardening a ověřovací snímky | [Master plán](MASTER_PLAN.md), [release hardening](RELEASE-HARDENING-2026-11-14.md), `VERIFICATION-*.md` | **Hotovo jako historické záznamy:** jejich kontroly platí pro uvedené datum a kandidáta; aktuální release brány jsou částečné výše. |
| Handoff z 17. 11. | [Handoff](HANDOFF-REMAINING-WORK-2026-11-17.md) | **Částečně hotovo / nahrazeno:** lokální cíle překryly pozdější implementační plány; některé původní návrhy byly změněny. Release omezení jsou vedena v aktuálním seznamu dalších kroků, pokud stále platí. |
| Redesign a výzkum z 16. 11. | [Design](DESIGN-OSOBITEJSI-WEB.md), [zkušenostní specifikace](PROJECT-EXPERIENCE-SPEC-2026-11-16.md), [výzkum](PROJECT-RESEARCH-2026-11-16.md), [alternativy](PROJECT-ALTERNATIVES-RESEARCH-2026-11-16.md), [reconciliace důkazů](PROJECT-EVIDENCE-RECONCILIATION-2026-11-16.md), [plán](superpowers/plans/2026-11-16-osobitejsi-web.md) | **Hotovo a později zpřesněno:** lokální implementační záměr převážně splněn; výzkumné podklady zůstávají zdrojem, nikoli otevřeným úkolem. Staré návrhy nejsou aktuální požadavky. |
| Credibility a engineering-depth plány z 20. 11. | [Credibility plán](superpowers/plans/2026-11-20-portfolio-credibility.md), [credibility specifikace](superpowers/specs/portfolio-credibility-design.md), [engineering-depth plán](superpowers/plans/2026-11-20-engineering-depth-redesign.md) | **Hotovo:** credibility plán a jeho navazující lokální opravy podle záznamů. **Částečně hotovo / nahrazeno:** engineering-depth návrhy nebyly všechny přijaty ani ověřeny; platí současná evidence-first pravidla, ne nezaškrtnuté ambice. |
| Review z 30. 11. | [Specifikace](superpowers/specs/2026-11-30-portfolio-review-fixes-design.md), [plán](superpowers/plans/2026-11-30-portfolio-review-fixes.md) | **Hotovo lokálně:** úkoly 1–5 a pozdější úkoly 7–9. **Částečně hotovo:** úkoly 6 a 10 kvůli release bránám a čerstvému schválení. |
| Uložené Hub plány a Agent OS úkoly | [.local-ai-hub workspace](../.local-ai-hub/README.md), pět souborů v `.local-ai-hub/plans/`, čtyři soubory v `.local-ai-hub/agent-os/tasks/` | **Částečně hotovo / snapshot čeká na reconciliaci:** záznam z 2. 12. obsahuje plány a úkoly s rozdílnými lifecycle stavy. Například `task_c4744dc227eb` tehdy čekal na CI přesného HEAD; tento historický status nelze považovat za aktuální po sloučení PR #3 a navazujících změn. V této relaci nebyly dostupné Hub lifecycle akce, proto stav nebyl nově načten ani upraven. Soubory `.local-ai-hub/` zůstávají beze změny a jejich metadata nejsou důkazem dokončení. |

## Pravidla stavů

- **Hotovo** označuje implementaci nebo kontrolu doloženou pro uvedený rozsah a revizi.
- **Částečně hotovo** znamená, že část práce existuje, ale zůstává konkrétní akceptační nebo externí kontrola.
- Historické `[x]`, `VERIFIED` a testovací počty vždy zůstávají svázané s původní revizí. Neznamenají aktuální produkční stav.
- Stavové JSON v `.local-ai-hub/` se zde pouze zkontrolovaly; podle pravidel projektu se jejich úložiště neupravuje přímo. Tento commit jejich obsah nemění.
- Udržované návody (`API`, `ARCHITECTURE`, `DEPLOYMENT`, `RELEASE`, `TESTING` aj.) jsou samostatné dokumenty, nikoli backlog, a tento soupis je nenahrazuje.
