# Aktuální plán Harfusha Lab

Jediný živý backlog portfolia. Obsahuje pouze otevřenou práci a skutečné blokery; dokončené položky odstraňujeme. Provozní návody, veřejný vývojový deník v `data/journal.json` a release evidence jsou samostatné, nikoli další plány. Dodaný hosting slouží jako staging. Samostatné produkční prostředí neexistuje.

## P0 — ověření a další vydání

- [ ] **Hosting preflight.** Staging 10. 12. 2026 prošel HTTPS kontrolou. Hlavička odpovědi hlásila PHP 8.5.13. Od provozovatele získat výstup `php scripts/preflight.php`, potvrzení PHP a OPcache webového workeru a ověření hostname v certifikátu DB. Přístup přes FTPS a phpMyAdmin umožnil ověřit schéma, stáhnout zálohu a provést nasazení se zkouškou návratu. CLI kontrolu webového hostu a úplný seznam DB událostí musí potvrdit provozovatel. [Přejímka hostingu](DEPLOYMENT.md#check-the-deployed-application)

## P1 — UX a provoz

- [ ] **Uživatelský výkon.** Ve střídavém srovnání v Chromium při 390 × 844 na stejných datech (5 dvojic na stránku) vzrostl medián přenosu mobilního deníku o 0,57 % v CS a 0,73 % v EN. Rozpětí časových rozdílů zahrnovalo zrychlení i zpomalení na všech čtyřech stránkách. Jakmile bude k dispozici reprezentativní vzorek, vyhodnotit Core Web Vitals včetně skutečného INP. Případnou regresi nejdřív reprodukovat na stejném obsahu a prostředí.
- [ ] **Obnova a dohled.** Záloha stagingové DB se obnovila lokálně a prošla kontrolou migrací, schématu a počtů řádků. Na hostingu změřit případnou ztrátu dat (RPO) a dobu od zahájení obnovy po dosažení provozní připravenosti (RTO). Ověřit doručení provozních upozornění při chybě i po obnově. [Evidence stagingu](../RELEASE-NOTES.md#staging-acceptance-2026-12-10) · [Postup obnovy a evidence](OPERATIONS.md#database-backup-and-restore-verification)

## P2 — obsah a údržba

- [ ] **Důkazy projektů a obsahu.** U MutaUI v9.8.0 [release CI](https://github.com/Harfusha/MutaUI/actions/runs/47202634119) dokládá čtyři běhová prostředí a kontrolu instalace a aktualizace na Windows. Otevřená je ruční přejímka na cílových zařízeních. Pro Scan2CAD doložit fyzickou metrologii a nezávislou přejímku exportu. Woodbound potřebuje doklad běžící hry, Shpotify doklad skutečného přehrávání. Veřejný katalog, evidence a deník přijímají jen podklady se schváleným publikačním rozsahem. Redigovaný soukromý artefakt vyžaduje schválení přesné podoby a hashe.

Historický ledger 247 kritérií není povinný nový audit. Řešíme konkrétní doložené vady a otevřené limity výše; staré neexistující cesty byly odkazy ve zrušených historických dokumentech, nikoli nové aplikační závady. CI pro PR/master a skutečné release, obsahové a deployment kontroly zůstávají beze změn; další administrativní schválení nebo branch rules nejsou nutnou podmínkou běžné práce.

## Pravidlo aktualizace

V každém commitu, který mění požadavky, implementaci nebo blokery, aktualizuj tento plán a dotčený technický návod/obsah ve stejném commitu. Hotovou položku po ověření odstraň; nevytvářej další datovaný plán, handoff či paralelní auditní checklist. Výsledky vydání patří do [RELEASE-NOTES.md](../RELEASE-NOTES.md), nikoli do backlogu. Historická implementační dokumentace a detailní evidence zůstávají dohledatelné v [původním stavu před sjednocením](https://github.com/Harfusha/harfusha/blob/8cea79505e5fcb6252f5740e26294a9af5216791/docs/PROJECT-STATUS.md) a Git historii, ne v kopiích v checkoutu.
