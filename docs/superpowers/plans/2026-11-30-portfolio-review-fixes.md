# Harfusha portfolio review fixes — implementation plan

> **Historical record.** The scope, instructions and results below belong to the original task and recorded revisions. For new work, use the [current guides](../../README.md) and [AGENTS.md](../../../AGENTS.md); recheck the code before treating any item as open or complete.

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox syntax for tracking.

**Goal:** Close and verify the open findings in the 2026-11-30 portfolio audit.

**Architecture:** Keep existing CakePHP, JSON content, browser smoke, and release packaging layers. Make public URL selection depend on the active document root, keep preview copies and generated URLs aligned, and cover user-visible behavior with the existing tests.

**Tech Stack:** PHP 8.5, CakePHP 5, Python 3, JavaScript, Playwright, GitHub Actions.

**Spec:** [2026-11-30-portfolio-review-fixes-design.md](../specs/2026-11-30-portfolio-review-fixes-design.md)

## Global constraints

- Never read, write, or restore a production database.
- No new runtime dependencies.
- Keep public content claims tied to cited source evidence.
- Preserve R15 behavior; it is already verified.

Pre-fix behavior uses the attached audit's direct reproductions and source evidence. The old commit was not restored to manufacture failing tests.

## Task 1 — Project detail layout (R18)

Files: `templates/Pages/project.php`, `webroot/assets/css/app.css`, `tests/Browser/smoke.py`.

- [x] Add browser assertions for Local AI Hub and MutaUI at 1707×817: title, summary, and primary action are visible in the first viewport; no overview/sidebar clipping.
- [x] Use the attached audit's 1707×817 measurements as pre-fix evidence; do not restore the old commit just to force a red run.
- [x] Separate the short introduction from the long overview/evidence and remove the stretching/clipping cause.
- [x] Re-run the focused check in light and dark themes and the existing browser suite (310 viewport checks passed).

## Task 2 — Mobile controls and Context accessibility (R19, R22)

Files: `templates/layout/default.php`, `webroot/assets/css/app.css`, `webroot/assets/js/app.js`, `tests/Browser/smoke.py`.

- [x] Add browser assertions for language and theme controls at 390px and for named Context code regions after scenario changes and return.
- [x] Use the attached audit's 390px reproduction as pre-fix evidence.
- [x] Add the controls to the mobile menu; update every matching control; label generated code regions with their visible paths.
- [x] Verify mouse and keyboard behavior, both themes, and return transitions.

## Task 3 — Evidence and editorial accuracy (R20, R21, R08)

Files: `data/evidence.json`, `src/Domain/EngineeringEvidence.php`, `src/Domain/PublicContentValidator.php`, `templates/Pages/project.php`, `data/projects.json`, `data/journal.json`, `templates/Pages/about.php`, relevant unit tests.

- [x] Add a test that requires complete, non-empty Czech methods and limitations for the 14 reviewed records.
- [x] Use the audit's 12/14 untranslated records as the red baseline; add localized fields and render them through the evidence model. Browser checks cover every claim in both locales.
- [x] Verify the cited Local AI Hub commits; narrow the SQLite journal claim and correct the Laya claim to those changes.
- [x] Correct the Discord bot stack from the cited systemd unit; clarify the Local AI Hub portfolio demo and revise the About introduction to foreground work, problem, and decisions.
- [x] Run content validation and both-locale browser checks.

## Task 4 — Fingerprinted asset contract and real server smoke (R23)

Files: `src/Support/Html.php`, `webroot/index.php`, `scripts/render-public-preview.php`, `scripts/audit-rendered.py`, `scripts/build-release.py`, `.github/workflows/ci.yml`, existing package/browser tests.

- [x] Add tests for both document-root URL forms and exact fingerprint files in the offline preview. The pre-fix rendered audit reported missing `/webroot/assets` files.
- [x] Make the URL helper match the active document root; copy exact hashed assets into preview; have the audit reject missing fingerprint files.
- [x] Run `tests/Browser/server_smoke.py` against CakePHP with disposable MySQL in GitHub CI; rendered CSS/JS references returned 200 with correct MIME and matching SHA-256 fingerprints. Local MySQL was unavailable.
- [x] Wire the server smoke into normal CI and release builds; keep start/stop cleanup in `finally`.

## Task 5 — Recovery verifier (R24)

Files: `scripts/verify-db-recovery.py`, `tests/Python/test_verify_db_recovery.py`.

- [x] Add mocked-subprocess tests for all three Docker command builders and a temporary backup file's reported modification time.
- [x] Confirm behavior using mocks only; no Docker or database was touched.
- [x] Move `-e MYSQL_PWD` before the container and report the actual file-modified timestamp in UTC.
- [x] Run the isolated unit test and Python suite (56 tests passed; 3 platform-dependent skips).

## Task 6 — Full verification and release

- [x] Review the complete diff against the spec and run all locally available targeted checks.
- [x] Run full GitHub Actions CI on `d6190c8`; application, static, and browser-offline jobs passed.
- [ ] Build the production archive after fresh approval of the changed public-content snapshot.
- [ ] Verify archive contents and rollback preimages; update staging and check real asset responses plus browser smoke.
- [ ] Deploy only the exact verified archive; check production routes, rendered assets, and browser smoke; leave the production database untouched.
- [x] Commit and push the clean, locally verified result.
- [ ] Close Hub plan tasks with their evidence; the exposed plan read/update action returned 404, so closure remains unverified.

## Review focus

- Desktop overview/sidebar clipping and mobile control visibility, not only viewport width.
- Context accessible names after dynamic state changes, not only initial HTML.
- Asset URLs copied from live HTML under each document root; exact bytes and MIME type, not only path strings.
- Recovery command argument order captured from calls; no real database operations.
- Evidence citations and Czech claims remain paired after translation.

## Follow-up tasks — live visual and editorial review

### Task 7 — Content-sized contribution cards

Files: `webroot/assets/css/portfolio.css`, `templates/Pages/home.php`, `templates/Pages/open_source.php`.

- [ ] Remove forced card height, `min-height: 785px`, and `space-between`; remove nested flex spacers that separate the code and metadata.
- [ ] Keep card content in normal reading order with natural gaps on desktop and mobile.

### Task 8 — Preview and playground proportions

Files: `templates/Pages/project.php`, `templates/element/lab_context.php`, `templates/element/lab_mesh2cad.php`, `webroot/assets/css/app.css`, `webroot/assets/css/portfolio.css`.

- [ ] Give the text-only Hub preview one column without changing MutaUI's image preview.
- [ ] Shorten both playground headings and put headers and controls across the available width.
- [ ] Reduce nested mobile padding/frames while preserving controls, disclaimer, accessible names, and CAD visualization.
- [ ] Remove duplicate visible numbers from CAD stage labels; retain the badges.

### Task 9 — Public copy and About grid

Files: `data/journal.json`, `templates/Pages/decisions.php`, `templates/Pages/about.php`, `webroot/assets/css/app.css`.

- [ ] Rewrite SQLite/Laya journal entries in Czech and English as concise descriptions of actual behavior.
- [ ] Rewrite defensive decision scopes in the same author voice; keep prototype, evidence, and metrology limits clear.
- [ ] Use two columns only for the two experience records; preserve the next three-card grid.
- [ ] Do not add personal history or outcomes absent from supplied sources.

### Task 10 — Review and approval boundary

- [ ] Review changed diff and current public strings in both languages.
- [ ] Do not add or run tests unless explicitly requested; report skipped verification.
- [ ] Request fresh approval for the exact new public-content snapshot before any release.
