# Aktuální plán Harfusha Lab

Jediný živý backlog portfolia. Obsahuje pouze otevřenou práci a skutečné blokery; dokončené položky odstraňujeme. Provozní návody, veřejný vývojový deník v `data/journal.json` a release evidence jsou samostatné, nikoli další plány. Portfolio běží na [adam-halfar.cz](https://adam-halfar.cz/).

## Otevřená práce

- Source `fb92d3a` improves accessible permalink copy feedback; `98c08e1` exposes GitHub in mobile navigation. These are locally checked source/synthetic changes, not newly verified production behavior.
- Project groups search now matches separate words in any order (including accent-free Czech), like the main catalog; both localized offline browser flows verified match, empty results and reset/focus. Production still unverified.
- Mobile keyboard navigation now dismisses the menu when Tab moves focus out of it without stealing focus. Offline Chromium checks in both languages also preserved internal focus, Escape and desktop-resize recovery. No new deployment.
- Journal archive retains the selected project/year even when the current facet list is incomplete or empty, and distinguishes unavailable notes from a verified empty selection. Synthetic PHP render checked both languages; production unverified.
- Remaining: verify deployed revision and, after separately authorized deployment, test actual desktop/mobile navigation, keyboard focus, and copy feedback. The production screenshot review from 20 Dec is not evidence for the newer source.
- Keep CZ/EN concise, consistent, and credible. Add only verified public contributions and project facts, not invented achievements, synthetic test counts or private details. No further redesign without a concrete deficiency.
## Pravidlo aktualizace

Plán drž krátký: zapisuj skutečnou otevřenou práci a odstraň hotové body. Výsledky nasazení patří stručně do [RELEASE-NOTES.md](../RELEASE-NOTES.md). Nevytvářej paralelní checklisty ani handoffy.
