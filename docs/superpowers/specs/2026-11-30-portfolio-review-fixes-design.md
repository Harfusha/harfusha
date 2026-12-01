# Portfolio review fixes — design

> **Historical record.** The scope, instructions and results below belong to the original task and recorded revisions. For new work, use the [current guides](../../README.md) and [AGENTS.md](../../../AGENTS.md); recheck the code before treating any item as open or complete.

## Goal

Close the open findings and regressions in the 2026-11-30 Harfusha portfolio review. Keep public claims source-backed, make the project pages usable on desktop and mobile, and prove the release works through both supported web roots.

## Decisions

- Separate the short project introduction from the long project overview and evidence. The title, summary, and primary action must fit in the first viewport; the overview and evidence continue below without clipping.
- Put language and theme controls in the mobile menu. Keep one working behavior for every desktop and mobile control, even though the controls are duplicated in the DOM.
- Add Czech evidence methods and limitations to the evidence data model. Remove the two-record template special case and translate the remaining records rather than weakening their claims.
- Name each dynamically rendered Context code region from its visible file path.
- Generate asset URLs for the actual document root: `/assets/...` when `webroot/` is the root, `/webroot/assets/...` when the repository root is the root. Keep fingerprinted files physically present in the offline preview and make the audit check the exact fingerprinted path.
- Exercise the rendered HTML's real CSS/JS requests in the server browser smoke and run that smoke in both CI and release builds.
- Fix all recovery-checker Docker argument lists to place `-e MYSQL_PWD` before the container. Report the file's actual modification time, not a hard-coded backup point-in-time. Unit tests must mock Docker; never use production data.
- Narrow the SQLite journal claim to the cited commit, change the Discord bot stack to Python based on its systemd unit, distinguish the portfolio fixture demo from Local AI Hub itself, sharpen the About copy around the actual work and decisions, and correct the Laya reservation claim to match the cited cleanup behavior.

## Acceptance

- At 1707×817, Local AI Hub and MutaUI show the project title, summary, and primary action in the first viewport. Overview content and sidebars are fully visible when scrolled, in light and dark themes.
- At 390px, language and theme controls are visible and operate from the mobile menu. All duplicated controls stay synchronized and keyboard accessible.
- All 14 reviewed technical evidence items have accurate Czech methods and limitations; unsupported SQLite, Discord, and Laya details are removed or corrected.
- Context code regions keep a useful accessible name after switching to either scenario and back.
- Both documented document-root layouts and the offline preview serve the exact fingerprinted files named by rendered HTML. The server smoke verifies status, MIME type, and bytes and runs in CI and release builds.
- Recovery verifier argument tests prove Docker option order and dynamic file-modified time without contacting any database.
- Targeted tests, full CI, release verification, staging, and production smoke pass before closing the work.

## Constraints

- Do not alter or restore a production database.
- Add no runtime dependency.
- Preserve the existing public route and content safety rules.
- R15 is already verified; do not change its behavior.

## Follow-up live review — 2026-11-30

Fix the additional visual and editorial findings reproduced on the live site after the previous release.

### Decisions

- Let short homepage contribution cards and detailed open-source cards size to their content. Keep text, code, and links together; remove forced desktop height and auto-distributed gaps.
- Give the text-only Local AI Hub preview one readable column. Keep MutaUI's text-and-image preview two-column.
- Put Context Playground and CAD Explorer headings and controls across the available width. Use shorter bilingual headings and reduce nested padding/frames on mobile.
- Keep one visible CAD stage number: the numbered badge. Preserve meaningful button names.
- Replace public SQLite/Laya rebuttal wording and defensive decision-copy with concise descriptions of the implemented choice, scope, and remaining limits in both languages. Do not invent personal experience or claim unverified results.
- Use two columns for the two experience records; leave the following three-card section unchanged.

### Acceptance

- `.featured-contribution-card` has no 785px minimum or `space-between` gaps; all six detailed cards and three homepage cards keep content grouped.
- The Hub text preview has no empty second column; MutaUI retains image beside copy.
- Both playgrounds use full-width layout on desktop, fit available width on mobile, and retain scenario controls, disclaimer, accessibility, and CAD visual behavior.
- CAD stage numbers appear once visually.
- Public Czech/English journal and decisions copy reads as portfolio authorship, with source-backed limits intact.
- About experience renders two columns; the three-card work section remains three columns.

### Scope boundaries

- No new dependency or feature.
- No unverified personal claims.
- Public-content edits require fresh approval before release; old approval was bound to the previous snapshot.
- Do not deploy or alter production data as part of local implementation.
