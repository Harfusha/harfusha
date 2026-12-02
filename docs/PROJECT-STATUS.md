# Stav projektu a sjednocený plán

**Aktualizováno:** 2. 12. 2026
**Výchozí revize:** `00232282ec49f61ffb2ba658646a142dfce4379b` (`master`, čistý checkout, shodný s `origin/master` před touto změnou)

Toto je jediný aktuální soupis stavů plánů, specifikací, auditů a handoffů. Technické návody zůstávají samostatně v dokumentaci. Původní auditní a verifikační záznamy zachovávají tehdejší důkazy a data; jejich původní `[ ]`, `OPEN` nebo počty nejsou automaticky dnešní backlog.

## Stav

### Hotovo v lokálním zdrojovém kódu

- **Redesign a důkazní obsah portfolia (16.–21. 11.):** obsah devíti studií, CZ/EN copy, navigace, ukázky, tematické skupiny, síťový model a úpravy přístupnosti prošly navazujícími implementačními plány. Pozdější obsahové revize zpřesnily hranice tvrzení.
- **Portfolio credibility a navazující auditní opravy (20.–29. 11.):** položky odškrtnuté v plánu zahrnují katalog, profily, rozhodnutí, deník, lokalizaci, evidence a responzivní rozvržení. Jejich doložené kontroly platí pro revize uvedené v plánu, nikoli automaticky pro produkci.
- **Opravy z návrhu 30. 11., úkoly 1–5:** rozvržení studií, mobilní ovladače, lokalizované metody a limity důkazů, přístupné názvy oblastí Contextu, fingerprintované assety, HTTP smoke v CI/release a oprava argumentů recovery verifieru. Původní plán uvádí cílená ověření a CI pro tehdejší revizi.
- **Dodatečná vizuální a redakční kontrola z 30. 11., úkoly 7–9:** navazující commity `8d87066`, `9262d1e` a `bac0a66` řeší rozvržení a texty karet, náhledy a playgroundy, deník a rozhodnutí. Tím se doplnily původně nezaškrtnuté body v plánu; jeho původní záznam zůstává historický.
- **Historické verifikace 13.–14. 11. a listopadové vydání:** uzavřené záznamy potvrzují jen konkrétní tehdejší běhy, archiv a nasazení popsané v příslušném souboru. Nejsou ověřením současné revize ani současného hostingu.

### Částečně hotovo — zbývá ověřit nebo splnit

- **Uživatelská a provozní přejímka:** plán z 30. 11. vyžaduje čerstvé schválení přesného veřejného obsahu, sestavení a kontrolu produkčního archivu, rollback preimages, staging a následný produkční smoke. Tyto kroky zde provedeny nebyly. Produkci ani databázi tato práce neměnila.
- **Ruční ověření mobilního menu:** Chromium testy pokrývají klávesnici a breakpointy; fyzický dotyk na zařízení zůstává podle ledgeru neověřen.
- **Doručení kontaktu:** odkaz a responzivní vykreslení jsou doložené; skutečné doručení e-mailu nebylo ověřeno.
- **GitHub pravidla repozitáře:** workflow je v kódu, ale required checks, ochrana větve a pravidla schvalování nebyly ověřeny v nastavení GitHubu.
- **Úplné nové přezkoumání všech kritérií auditního ledgeru:** ledger uvádí historický součet 247 položek: 233 `VERIFIED`, 10 `IMPLEMENTED`, 4 `OPEN` podle stavu zaznamenaného 28. 11. 2026. Tento součet není přepočtem stavu po novějších opravách. Čtyři původně otevřené položky byly `UX03` (dotykové zařízení), `ABOUT01` (doručení e-mailu), `N-REL-01` (úplný přezkum kritérií) a `N-REL-04` (pravidla GitHubu); výše uvedené ruční a hostingové mezery zůstávají částečné.
- **Uzavření plánů Local AI Hub:** pracovní metadata níže si proti novějšímu zdrojovému kódu odporují nebo čekají na externí bránu. Hub nástroje v této relaci nebyly dostupné; soubory plánů nebyly upraveny a jejich dnešní stav proto není potvrzen.
- **Produkční preflight:** aktuální Hub release plán uvádí, že hosting vrací PHP 8.5.13, ale příkazy z FTP/SSH nelze spustit; čeká se na výstup `scripts/preflight.php` přes hostingový CRON nebo panel. Přístupové údaje do panelu nejsou k dispozici. Jde o historický záznam v pracovním plánu, nikoli nově ověřený stav hostingu.

## Auditní opravy v PR #3 (2. 12. 2026)

Rozpracovaná větev vychází také z nového masteru `2f957a0c0c2c0482c290de81aae4102dc5c8c250`; dokumentační změny z něj jsou zachovány. Níže uvedené implementační změny nejsou potvrzením úspěšného CI ani produkčního nasazení.

| Oblast | Implementováno v PR | Zbývající ověření |
| --- | --- | --- |
| Redakce | Revize a zámky, ochrana session, validace, audit, stránkování administrace, zachování formuláře při zamítnutí | MySQL, PHPStan, PHPUnit, skutečný browser smoke |
| Veřejná data | Veřejné projekce evidence, zdrojové revize, jazykové a URL opravy, stabilní release cache s původem a expirací | CI a kontrola dynamického importu; externí podklady musí zůstat skutečné |
| Deník | SQL filtrování a stránkování společné časové osy, typy, souhrnné počty, stabilní permalink, přímé DB načtení | Integrační MySQL testy a reálné měření výkonu |
| Frontend | Samostatné moduly pro Homelab, labs a editor; lab CSS podle trasy; systémový motiv a progresivní ovládání; přesné fingerprinty při QA | Vizuální a přístupnostní kontrola, důkladný refactoring zbývajícího společného CSS |
| Import a provoz | Kompletní atomický snapshot, adaptivní stránkování, časové limity, kontrola stárnutí, přesná sada migrací a kontrola obnovy | Skutečný import na cílovém hostingu, naplánovaný hostingový CRON |
| Release | Čistý zdrojový commit, přesná shoda balených souborů, rozšířený rozsah review receipt, Chromium/Firefox/WebKit server smoke | Čerstvý průchod všech bran, schválení vlastníkem, staging, rollback a preflight |

Aktuální CI musí proběhnout nad přesným konečným HEAD PR. Dřívější běh `46774385457` byl zrušen po další změně; jeho statická úloha našla křehký test počtu logovacích větví. Test byl přepracován na kontrolu sanitizovaných obslužných větví. Výsledek nové revize nelze odvodit z předchozích běhů. V tomto pracovním prostředí nebyl k dispozici funkční kompletní PHP 8.5/MySQL checkout ani produkční hosting. Nasazení, sloučení do masteru, schválení veřejného obsahu a benchmarky nejsou deklarovány jako hotové.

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
| Uložené Hub plány a Agent OS úkoly | [.local-ai-hub workspace](../.local-ai-hub/README.md), pět souborů v `.local-ai-hub/plans/`, čtyři soubory v `.local-ai-hub/agent-os/tasks/` | **Částečně hotovo / metadata vyžadují reconciliaci:** starší plány `plan_fe5742a7a903`, `plan_d8e36a0e0745` a `plan_ae87b942e337` jsou označené `completed`. `plan_9402b7153ee4` má lifecycle `completed`, ale úkol `task_local_review` zůstává `in_progress`. Aktivní `plan_05314f89c011` stále vede R18 jako `in_progress`, R19–R24 jako `planned`, redakční kontrolu jako `completed` a release jako `blocked`; pozdější zdroj a dokumentace už část těchto změn obsahují. Úkol `task_c4744dc227eb` je `active` po pushi a čeká na CI přesné HEAD; `task_4233c5e601a9` je `active` s nevyřešenou receipt bránou, přestože jeho checkpoint popisuje nasazení/live check. `task_fix_live_review_20261130` a `task_harfusha_integrate_release_20261201` zůstávají `planned`. Tyto JSON soubory jsou pracovní stav, nikoli důkaz; Hub nástroje nebyly v této relaci dostupné a soubory nebyly upraveny. |

## Pravidla stavů

- **Hotovo** označuje implementaci nebo kontrolu doloženou pro uvedený rozsah a revizi.
- **Částečně hotovo** znamená, že část práce existuje, ale zůstává konkrétní akceptační nebo externí kontrola.
- Historické `[x]`, `VERIFIED` a testovací počty vždy zůstávají svázané s původní revizí. Neznamenají aktuální produkční stav.
- Stavové JSON v `.local-ai-hub/` se zde pouze zkontrolovaly; podle pravidel projektu se jejich úložiště neupravuje přímo. Tento commit jejich obsah nemění.
- Udržované návody (`API`, `ARCHITECTURE`, `DEPLOYMENT`, `RELEASE`, `TESTING` aj.) jsou samostatné dokumenty, nikoli backlog, a tento soupis je nenahrazuje.
