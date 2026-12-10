# Aktuální plán Harfusha Lab

Jediný živý backlog portfolia. Obsahuje pouze otevřenou práci a skutečné blokery; dokončené položky odstraňujeme. Provozní návody, veřejný vývojový deník v `data/journal.json` a release evidence jsou samostatné, nikoli další plány. Dodaný hosting slouží jako staging. Samostatné produkční prostředí neexistuje.

## P0 — ověření a další vydání

- [ ] **Hosting preflight.** Přibalený preflight na stagingu prošel pod PHP-FPM 8.5.13 a všechna požadovaná rozšíření jsou dostupná. OPcache je v PHP-FPM vypnutá. Přímé MySQL TLS hlásí neshodu názvu a nedůvěryhodný řetězec. Od provozovatele získat podporovanou DB adresu s odpovídajícím certifikátem a důvěryhodným řetězcem, výstup `php scripts/preflight.php` pod cílovým CLI PHP a úplný seznam DB událostí. [Přejímka hostingu](DEPLOYMENT.md#check-the-deployed-application)

## P1 — UX a provoz

- [ ] **Uživatelský výkon.** PageSpeed Insights při kontrole stagingu 10. 12. 2026 neměl dostupná data CrUX pro mobilní ani desktopové zobrazení českého úvodu. Po získání reprezentativního vzorku vyhodnotit skutečné Core Web Vitals včetně INP. [Výsledky stagingu](../RELEASE-NOTES.md#staging-acceptance-2026-12-10)
- [ ] **Obnova a dohled.** Schválený ZIP se spustil s obnovenou zálohou stagingové DB v místním izolovaném prostředí. Po obnově importu z GitHubu prošel `lab_health` i čtyři HTTP kontroly. K měření RPO a RTO na hostingu je potřeba oddělená cílová DB. Zkouška výpadku a obnovy vyžaduje nastavené doručování provozních upozornění. [Evidence stagingu](../RELEASE-NOTES.md#staging-acceptance-2026-12-10) · [Postup obnovy a evidence](OPERATIONS.md#database-backup-and-restore-verification)

## P2 — obsah a údržba

- [ ] **Důkazy projektů a obsahu.** U MutaUI v9.8.0 prošla na Windows ruční kontrola dema i přehledu skutečné lokální relace Mutagen 0.18.1. Přenos mezi dvěma testovacími složkami ověřil shodný SHA-256. Otevřená je přejímka vzdálené synchronizace a dalších cílových systémů. Pro Scan2CAD chybí nezávisle čitelný export svázaný s výsledky fyzického měření. Woodbound potřebuje doklad běžící hry, Shpotify doklad skutečného přehrávání. Veřejný katalog, evidence a deník přijímají jen podklady se schváleným publikačním rozsahem. Redigovaný soukromý artefakt vyžaduje schválení přesné podoby a hashe. [Ověření projektů](../RELEASE-NOTES.md#project-evidence-2026-12-10)

Historický ledger 247 kritérií není povinný nový audit. Řešíme konkrétní doložené vady a otevřené limity výše; staré neexistující cesty byly odkazy ve zrušených historických dokumentech, nikoli nové aplikační závady. CI pro PR/master a skutečné release, obsahové a deployment kontroly zůstávají beze změn; další administrativní schválení nebo branch rules nejsou nutnou podmínkou běžné práce.

## Pravidlo aktualizace

V každém commitu, který mění požadavky, implementaci nebo blokery, aktualizuj tento plán a dotčený technický návod/obsah ve stejném commitu. Hotovou položku po ověření odstraň; nevytvářej další datovaný plán, handoff či paralelní auditní checklist. Výsledky vydání patří do [RELEASE-NOTES.md](../RELEASE-NOTES.md), nikoli do backlogu. Historická implementační dokumentace a detailní evidence zůstávají dohledatelné v [původním stavu před sjednocením](https://github.com/Harfusha/harfusha/blob/8cea79505e5fcb6252f5740e26294a9af5216791/docs/PROJECT-STATUS.md) a Git historii, ne v kopiích v checkoutu.
