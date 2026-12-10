# Aktuální plán Harfusha Lab

Jediný živý backlog portfolia. Obsahuje pouze otevřenou práci a skutečné blokery; dokončené položky odstraňujeme. Provozní návody, veřejný vývojový deník v `data/journal.json` a release evidence jsou samostatné, nikoli další plány.

## P0 — ověření a další vydání

- [ ] **Aktuální schválený obsah a release archiv.** Získat nové explicitní schválení přesných dat a assetů podle [content approval](SECURITY.md#reviewing-public-content-for-a-release), sestavit a ověřit celý produkční balík s Composer závislostmi a doložit SHA-256. Dřívější source-only archiv ani CI nenahrazují vydání.
- [ ] **Hosting preflight.** CI a sestavení běží mimo hosting. Současný veřejný web 10. 12. 2026 prošel read-only HTTPS kontrolou a hlavička odpovědi hlásila PHP 8.5.13. Pro přejímku cílového prostředí získat od provozovatele výstup `php scripts/preflight.php`, potvrzení PHP a OPcache webového workeru a ověření hostname v certifikátu DB. Dostupný FTP/DB přístup neumí spustit preflight a účet bez oprávnění EVENT nemůže potvrdit úplný seznam událostí. [Přejímka hostingu](DEPLOYMENT.md#check-the-deployed-application)
- [ ] **Staging, rollback a produkční přejímka.** Lokální CakePHP na PHP 8.5.13 a izolované MySQL 8.4 prošel migracemi, autentizačním HTTP smoke a browser smoke v Chromium, Firefoxu i WebKitu. Při místním návratu ze zdrojové revize `81473ba` na `7e455fc0` zůstaly úvod a `/healthz` dostupné, nová položka deníku zmizela a schéma i počty řádků všech sedmi testovacích tabulek zůstaly stejné. Přesný produkční archiv ještě ověřit na izolovaném stagingu s cílovou konfigurací, včetně obnovy předchozích souborů a DB. Po samostatném pokynu k produkčnímu nasazení ověřit nahrané soubory, live smoke a stav služby. [Release](RELEASE.md) · [Nasazení](DEPLOYMENT.md) · [Provoz](OPERATIONS.md)

## P1 — UX a provoz

- [ ] **Kontakt.** Odkaz na e-mail se ověřuje v automatických testech. Pro ověření doručení je potřeba souhlas s odesláním testovací zprávy a potvrzení příjmu v cílové schránce. Profesní kontext doplňovat z autorem schválených faktů.
- [ ] **Produkční výkon.** Ve střídavém srovnání úprav rozhraní v Chromium při 390 × 844 na stejných datech (5 dvojic na stránku) vzrostl medián přenosu mobilního deníku o 0,57 % v CS a 0,73 % v EN. Rozpětí časových rozdílů zahrnovalo zrychlení i zpomalení na všech čtyřech měřených stránkách. Po vydání získat produkční Core Web Vitals včetně skutečného INP, pokud bude reprezentativní vzorek. Případnou regresi nejdřív reprodukovat na stejném obsahu a prostředí.
- [ ] **Obnova a dohled.** Verifikátor z `81473ba` obnovil skutečný dump izolovaného testovacího schématu MySQL 8.4. Ověřil sedm migrací, povinné sloupce a počty řádků. `lab_health` v místní zkoušce vrátil při nedostupné DB kód 1 a po obnovení spojení a vložení syntetického stavu importu kód 0. Pro provozní přejímku obnovit reprezentativní schválenou kopii a ověřit úplnost dat, skutečné RPO/RTO a doručení upozornění při chybě i po obnově. [Postup obnovy a evidence](OPERATIONS.md#database-backup-and-restore-verification)

## P2 — obsah a údržba

- [ ] **Důkazy projektů a obsahu.** U MutaUI v9.8.0 [release CI](https://github.com/Harfusha/MutaUI/actions/runs/47202634119) dokládá čtyři běhová prostředí a kontrolu instalace a aktualizace na Windows. Otevřená je ruční přejímka na cílových zařízeních. Pro Scan2CAD doložit fyzickou metrologii a nezávislou přejímku exportu. Woodbound potřebuje doklad běžící hry, Shpotify doklad skutečného přehrávání. Veřejný katalog, evidence a deník přijímají jen podklady se schváleným publikačním rozsahem. Redigovaný soukromý artefakt vyžaduje schválení přesné podoby a hashe.

Historický ledger 247 kritérií není povinný nový audit. Řešíme konkrétní doložené vady a otevřené limity výše; staré neexistující cesty byly odkazy ve zrušených historických dokumentech, nikoli nové aplikační závady. CI pro PR/master a skutečné release, obsahové a deployment kontroly zůstávají beze změn; další administrativní schválení nebo branch rules nejsou nutnou podmínkou běžné práce.

## Pravidlo aktualizace

V každém commitu, který mění požadavky, implementaci nebo blokery, aktualizuj tento plán a dotčený technický návod/obsah ve stejném commitu. Hotovou položku po ověření odstraň; nevytvářej další datovaný plán, handoff či paralelní auditní checklist. Výsledky vydání patří do [RELEASE-NOTES.md](../RELEASE-NOTES.md), nikoli do backlogu. Historická implementační dokumentace a detailní evidence zůstávají dohledatelné v [původním stavu před sjednocením](https://github.com/Harfusha/harfusha/blob/8cea79505e5fcb6252f5740e26294a9af5216791/docs/PROJECT-STATUS.md) a Git historii, ne v kopiích v checkoutu.
