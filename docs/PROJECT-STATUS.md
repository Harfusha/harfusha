# Aktuální plán Harfusha Lab

Jediný živý backlog portfolia. Obsahuje pouze otevřenou práci a skutečné blokery; dokončené položky odstraňujeme. Provozní návody, veřejný vývojový deník v `data/journal.json` a release evidence jsou samostatné, nikoli další plány.

## P0 — ověření a další vydání

- [ ] **Zelené ověření skutečného masteru.** CI na `5c9ed74` a `8cea79505` odhalila jedinou zastaralou aserci verze MutaUI (`EngineeringEvidenceTest`, 244 testů); kontrola byla změněna na shodu dvou nezávislých kurátorovaných datových zdrojů. Ověřit výsledek [CI pro aktuální master](https://github.com/Harfusha/harfusha/actions), ne jen offline kontroly. Místní PHP 8.5.6 nesplňuje produkční minimum 8.5.12; plnou integrační sadu ověřovat na podporovaném prostředí s výhradně jednorázovou testovací MySQL.
- [ ] **Aktuální schválený obsah a release archiv.** Získat nové explicitní schválení přesných dat a assetů podle [content approval](CONTENT-APPROVAL.md), sestavit a ověřit celý produkční balík s Composer závislostmi a doložit SHA-256. Dřívější source-only archiv ani CI nenahrazují vydání.
- [ ] **Hosting preflight.** Poslední Hub záznam uvádí PHP 8.5.13 v HTTP, ale pouze FTP/DB přístup neumožňuje spustit `scripts/preflight.php`; není k dispozici důvěryhodný výstup CLI/CRON z hostingu. Potřebujeme výstup od provozovatele nebo uživatelem výslovně schválený přístup do panelu. Neodvozovat web-worker runtime z CLI ani nasazovat mimo povolený rozsah. Ověřit aktuální OPcache a ověření hostname certifikátu DB (starší záznamy je nedokládají); účet bez EVENT oprávnění nemůže potvrdit úplný seznam událostí. Hostingová administrace ani automatický cron se bez nového pokynu nemění.
- [ ] **Staging, rollback a produkční přejímka.** Na skutečně izolovaném stagingu ověřit oba jazyky/motivy, autentizaci, migrace, reálné HTTP a fingerprintované assety; připravit ověřenou obnovu předchozí verze a DB. Produkci nasadit jen po samostatném pokynu, následně ověřit konkrétní archiv, jeho skutečně nahrané soubory, live smoke a health. Postup: [release](RELEASE.md), [deployment](DEPLOYMENT.md), [operations](OPERATIONS.md).

## P1 — UX a provoz

- [ ] **Mobilní a přístupnostní přejímka.** Na skutečném dotykovém zařízení ověřit otevření/zavření menu, focus, ovládání, dlouhé karty, reflow a čitelnost v obou jazycích. Automatické Chromium/axe kontroly prošly dřívějšími revizemi, fyzický dotyk a nové vizuální posouzení aktuálního kandidáta stále chybí. Vlastní walkthrough agenta je požadovaná alternativa k náboru externích testerů; neoznačovat jej za uživatelskou studii.
- [ ] **Kontakt.** Ověřit reálné doručení veřejného kontaktního e-mailu po souhlasu autora a s přístupem do cílové schránky. Jeho odkaz funguje v automatických testech; nezaměňovat to za doručení. Profesní kontext aktualizovat pouze z autorem schválených faktů; žádné nepotvrzené pracovní či zákaznické údaje.
- [ ] **Výkon a CSS.** Změřit aktuální stránky (zejména mobilní deník) na stejném obsahu, revizi a prostředí. Historický Lighthouse cíl 95 nebyl spolehlivě dosažen všemi kandidáty; lokální stránkování pomohlo, produkční Core Web Vitals a skutečné INP nejsou doloženy. Při doložené příčině odstranit konkrétní plýtvání CSS bez rozpadu kontrastu či chování. Zveřejňovat jen reprodukovatelná měření s metodikou a limity.
- [ ] **Obnova a dohled.** Doložit obnovu reprezentativní produkční zkušební kopie, úplnost dat a skutečný RPO/RTO; ověřit alert při chybě, recovery event a runbook. CI dump/import oddělených jednorázových schémat a test recovery skriptu již existují, samy nedokládají produkční obnovu.

## P2 — obsah a údržba

- [ ] **Důkazy projektů a obsahu.** Doplnit nové relevantní veřejné projektové důkazy do katalogu, evidence a CZ/EN deníku, jen když mají platný zdroj a schválený publikační rozsah. Zejména MutaUI balíčky ≠ ověření nativního běhu; Scan2CAD metrologie/export, Woodbound hra, Shpotify skutečné přehrávání a soukromé projekty vyžadují vlastní podklady. Pro redigovaný soukromý artefakt vznikne explicitní schválení jeho přesné podoby a hashe; bez něj tvrzení zůstává omezené nebo se nepublikuje.

Historický ledger 247 kritérií není povinný nový audit. Řešíme konkrétní doložené vady a otevřené limity výše; staré neexistující cesty byly odkazy ve zrušených historických dokumentech, nikoli nové aplikační závady. CI pro PR/master a skutečné release, obsahové a deployment kontroly zůstávají beze změn; další administrativní schválení nebo branch rules nejsou nutnou podmínkou běžné práce.

## Pravidlo aktualizace

V každém commitu, který mění požadavky, implementaci nebo blokery, aktualizuj tento plán a dotčený technický návod/obsah ve stejném commitu. Hotovou položku po ověření odstraň; nevytvářej další datovaný plán, handoff či paralelní auditní checklist. Výsledky vydání patří do [RELEASE-NOTES.md](../RELEASE-NOTES.md), nikoli do backlogu. Historická implementační dokumentace a detailní evidence zůstávají dohledatelné v [původním stavu před sjednocením](https://github.com/Harfusha/harfusha/blob/8cea79505e5fcb6252f5740e26294a9af5216791/docs/PROJECT-STATUS.md) a Git historii, ne v kopiích v checkoutu.
