# Aktuální plán Harfusha Lab

Jediný živý backlog portfolia. Obsahuje pouze otevřenou práci a skutečné blokery; dokončené položky odstraňujeme. Provozní návody, veřejný vývojový deník v `data/journal.json` a release evidence jsou samostatné, nikoli další plány. Dodaný hosting slouží jako staging. Samostatné produkční prostředí neexistuje.

## P0 — ověření a další vydání

- [ ] **Stagingové ověření.** U dříve nasazeného ZIPu s manifestem `f8c9ee96a91134209a429fa5decd395fa75bb5b9bec29165dbf1d07b6823899d` prošel přibalený preflight pod PHP-FPM 8.5.13; požadovaná rozšíření byla dostupná, OPcache vypnutá a stagingový smoke prošel. Aktuální obsah s manifestem `2128e7c69b073d32300f7660314c607293148e03a41b58363e9dd4b8edae3251` na stagingu ověřen nebyl; nový ZIP byl lokálně sestaven a ověřen. Hosting neposkytuje CI ani CLI. Preflight proběhl přes PHP-FPM; ověření CLI na hostingu není dostupné. Samostatné TLS pokusy z Windows proti vzdálenému DB endpointu nedokládají chybu připojení aplikace na hostingu. Pokud PHP na hostingu skutečně používá vzdálený DB endpoint, musí provozovatel potvrdit přesný server a certifikační řetězec; GigaServer pro skripty na hostingu uvádí `localhost`. [Přejímka hostingu](DEPLOYMENT.md#check-the-deployed-application) · [Výsledky stagingu](../RELEASE-NOTES.md#staging-acceptance-2026-12-10)

## P1 — UX a provoz

- [ ] **Uživatelský výkon.** PageSpeed Insights při kontrole stagingu 10. 12. 2026 neměl dostupná data CrUX pro mobilní ani desktopové zobrazení českého úvodu. Po získání reprezentativního vzorku vyhodnotit skutečné Core Web Vitals včetně INP. [Výsledky stagingu](../RELEASE-NOTES.md#staging-acceptance-2026-12-10)
- [ ] **Obnova a dohled.** Schválený ZIP se spustil s obnovenou zálohou stagingové DB v místním izolovaném prostředí. Po obnově importu z GitHubu prošel `lab_health` i čtyři HTTP kontroly. K měření RPO a RTO na hostingu je potřeba oddělená cílová DB. Zkouška výpadku a obnovy vyžaduje nastavené doručování provozních upozornění. [Evidence stagingu](../RELEASE-NOTES.md#staging-acceptance-2026-12-10) · [Postup obnovy a evidence](OPERATIONS.md#database-backup-and-restore-verification)

## P2 — obsah a údržba

- [ ] **Důkazy projektů a obsahu.** U MutaUI v9.8.0 jsme na Windows ověřili přenos souboru v reálné lokální relaci Mutagen 0.18.1 a shodu SHA-256. Obrazovku Sync jsme prošli zvlášť v syntetické ukázce. Otevřená je přejímka vzdálené synchronizace a dalších cílových systémů. Pro Scan2CAD chybí nezávisle čitelný export svázaný s výsledky fyzického měření. Woodbound potřebuje doklad běžící hry, Shpotify doklad skutečného přehrávání. Zdrojovou evidenci a deník jsme doplnili o výsledek MutaUI na Windows. Manifest `2128e7c69b073d32300f7660314c607293148e03a41b58363e9dd4b8edae3251` byl schválen 11. 12. 2026; staré schválení `f8c9ee96a91134209a429fa5decd395fa75bb5b9bec29165dbf1d07b6823899d` pokrývá jen dříve sestavený ZIP. Redigovaný soukromý artefakt stále vyžaduje schválení přesné podoby a hashe. [Ověření projektů](../RELEASE-NOTES.md#project-evidence-2026-12-10)

Historický ledger 247 kritérií není povinný nový audit. Řešíme konkrétní doložené vady a otevřené limity výše; staré neexistující cesty byly odkazy ve zrušených historických dokumentech, nikoli nové aplikační závady. GitHub Actions CI pro PR/master zůstává; hosting sám CI neposkytuje. Obsahová kontrola, balení ZIPu a nasazení na staging jsou samostatné kroky. Další administrativní schválení ani branch rules nejsou nutnou podmínkou běžné práce.

## Pravidlo aktualizace

V každém commitu, který mění požadavky, implementaci nebo blokery, aktualizuj tento plán a dotčený technický návod/obsah ve stejném commitu. Hotovou položku po ověření odstraň; nevytvářej další datovaný plán, handoff či paralelní auditní checklist. Výsledky vydání patří do [RELEASE-NOTES.md](../RELEASE-NOTES.md), nikoli do backlogu. Historická implementační dokumentace a detailní evidence zůstávají dohledatelné v [původním stavu před sjednocením](https://github.com/Harfusha/harfusha/blob/8cea79505e5fcb6252f5740e26294a9af5216791/docs/PROJECT-STATUS.md) a Git historii, ne v kopiích v checkoutu.
