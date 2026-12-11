# Aktuální plán Harfusha Lab

Jediný živý backlog portfolia. Obsahuje pouze otevřenou práci a skutečné blokery; dokončené položky odstraňujeme. Provozní návody, veřejný vývojový deník v `data/journal.json` a release evidence jsou samostatné, nikoli další plány. Dodaný hosting slouží jako staging. Samostatné produkční prostředí neexistuje.

## P2 — obsah a údržba

- [ ] **Přijímací důkazy čtyř projektů.** Stav ověřen 11. 12. 2026 pouze čtením přes lokální checkouty a GitHub API.
  - **MutaUI:** lokální `master` `87911ac64dfe9d045a41d610761da38702306468` je 138 commitů před veřejným `master` `697e22829be3f7786c98224e1a85087613987a1d`; pracovní strom má dvě změny (`.local-ai-hub/plans/plan_3633c4195d5e.plan.json`, `docs/roadmap.md`), zachovány. GitHub pro přesný HEAD nezná commit (`422`), runs/checks jsou prázdné. Run [#422](https://github.com/Harfusha/MutaUI/actions/runs/48603965664) prošel pouze na předku `697e228`; známých 35/35 cílených testů se váže k revizi `327194da`, ne k současnému HEAD. Vydání zůstává v9.8.0.
  - **Scan2CAD:** lokální `master` `679299b4998dd76dbb6d105c1cbc27e1dcb3334a` je 94 commitů před veřejným `master` `e2c0a158aeec025c0236a706c9cc49fb2ca7b66e`; pracovní strom má upravený plán a odstraněný archiv Farman, obojí zachováno. Přesný HEAD nemá hosted commit/run/check. Dříve publikované 5/5 patří `tests/test_smart_solid_worker.py` a `tests/test_run_cli_smart_worker.py` na `7fc60abd3564001465402e00ea5e0c59c970fb4f`; není to STEP exportní test. Nezávislé CMM chybí: přejímka je `NOT_RUN`, 0/15 a fyzické měření neprovedeno. Starší [run #487660](https://github.com/Harfusha/mesh2cad-studio/actions/runs/48766035506) se týká veřejného předka `e2c0a15`, nikoli lokálního kandidáta.
  - **Woodbound:** lokální a veřejný `master` `550d8563ae634a231e1dae695e7b8152fb906e91`; aktuální lokální strom má 119 dirty položek, ponecháno bez zásahu. Přesný běh [#48877738115](https://github.com/Harfusha/woodtycoon/actions/runs/48877738115) skončil chybou před startem obou runnerů kvůli účtování / limitu výdajů; build ani test neběžel. Player přejímka chybí. Unity nebylo spuštěno; poslední zaznamenaná volná RAM byla 3,59 GiB při guardu 9 GiB.
  - **Shpotify:** lokální dirty checkout `fix/audit-ux-runtime-2026-12-02` na `6a269f824e3274a72a85073ee660dd38db898d9c` zůstal nedotčen. Veřejný `main` je `c9846ec4e3be2d1ee3e8deff02773a2ac577483e`. Všechny tři Actions běhy a čtyři checky lokální revize skončily chybou; veřejný `main` zatím nemá běhy ani checky. Žádný výsledek nedokládá přehrávání či pozici skladby.
  - **Další krok:** hosted kontrola MutaUI/Scan2CAD vyžaduje publikaci lokálních kandidátů; bez výslovného souhlasu je neposílat. Woodbound blokuje GitHub billing; Scan2CAD vyžaduje nezávislé CMM; Shpotify vyžaduje kandidátově vázaný běh a skutečný důkaz přehrávání.

## P2 — nasazení stagingu

- [ ] **Opakovat ověření staging kandidáta.** Dne 11. 12. 2026 byl nasazen schválený kandidát, jehož HTTPS smoke odhalil chybu 500 na stránkách čtoucích deník: nový zápisek vynechal nepovinný `source_url`, který validátor mylně vyžadoval. Předchozí ověřená verze byla obnovena; vadná verze zůstala zachována pro audit. Validátor nyní vynechaný odkaz přijímá a všech osm kurátorovaných datových souborů prošlo přímou PHP validací. Zbývá získat souhlas pro přesný veřejný manifest `be19950593bb2d5963d184aea8e000e92df28c9a496af31502a34b1d3aa34adb`, sestavit nový archiv a ověřit jej přes PHP-FPM a HTTPS.

GitHub Actions CI pro PR/master zůstává; hosting sám CI neposkytuje. Obsahová kontrola, balení ZIPu a nasazení na staging jsou samostatné kroky.

## Pravidlo aktualizace

V každém commitu, který mění požadavky, implementaci nebo blokery, aktualizuj tento plán a dotčený technický návod/obsah ve stejném commitu. Hotovou položku po ověření odstraň; nevytvářej další datovaný plán, handoff či paralelní auditní checklist. Výsledky vydání patří do [RELEASE-NOTES.md](../RELEASE-NOTES.md), nikoli do backlogu. Historická implementační dokumentace a detailní evidence zůstávají dohledatelné v [původním stavu před sjednocením](https://github.com/Harfusha/harfusha/blob/8cea79505e5fcb6252f5740e26294a9af5216791/docs/PROJECT-STATUS.md) a Git historii, ne v kopiích v checkoutu.
