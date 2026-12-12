# Harfusha Lab — source candidate 2026-11-13

> **Historical record.** The scope, instructions and results below belong to the original task and recorded revisions. For new work, use the [current guides](docs/README.md) and [AGENTS.md](AGENTS.md); recheck the code before treating any item as open or complete.

## Verified CI milestone — 14 Nov 2026

All three GitHub Actions jobs passed on PHP 8.5 and MySQL 8.4 in [run #43648999069](https://github.com/Harfusha/harfusha/actions/runs/43648999069): application, static and browser-offline. The reproducible `composer.lock` is committed; PHPStan max + strict/CakeDC/ShipMonk, PHPUnit, CakePHP HTTP checks, real MySQL migrations, PHPCS and Chromium regressions passed. This is **CI verification only**, not authorization to deploy to shared hosting. Target-host staging, rollback/restore tests and human review of any private-project descriptions/screenshots remain release blockers.

## New in final follow-up (2026-11-13)

- **Type-safe read-only public JSON API**: `/api/v1/projects` and `/api/v1/projects/{slug}`, CS/EN, reviewed DTO fields, no private source URLs, conditional SHA-256 ETag/304, no auth or permissive CORS. Added unit tests and real HTTP smoke gate code (`docs/API.md`).
- **Fifth interactive demo — CakePHP Request Lab**: deterministic educational backend-request walkthrough with host, method, CSRF, authentication, validation and response paths. 3 new deterministic JS regression tests (13 total), tested in Chromium.
- SVG selected-node keyboard focus preserved after DOM redraw, role/button/ARIA state for homelab; ARIA tab arrow-key navigation.
- ASCII STL parsing memory reduced through two bounded scans; maintains file/triangle limits.
- New reviewed `PublicSitemap` builder with cs/en/x-default alternates and path validation, plus unit/standalone tests.
- Release builder now requires disposable MySQL DB name and **actually runs migrations** before PHPUnit and PHPStan gates. Staging/production deployment still unverified.
- Real browser screenshots of the new module under `docs/screenshots/`.

## New in this iteration

- PHP 8.5 production configuration hardened by `DeploymentPolicy`: explicit environment, patched PHP, valid HTTPS canonical origin, debug off and random hex salt.
- **Engineering Decisions:** seven bilingual, evidence-conscious technical design notes and trade-offs with a native `<details>` explorer, filter and project links.
- **Editorial audit:** third Phinx/Cake migration; admin mutations write atomic SHA-256 receipts without full text. Drafts receive their public timestamp on first publication.
- **GitHub import hardening:** validates all public repository records, canonical ownership/URLs, visibility and timestamps *before* deleting the previous snapshot. Bad/empty/duplicate listings abort.
- **Tests:** 141 standalone PHP assertions, 13 deterministic JS tests, PHP syntax pass on 86 files, 48 offline rendered pages, and 50 actual Chromium checks across 320/390/768/1365/1920px.
- **Actual runtime gates prepared:** PHPUnit CakePHP HTTP integration tests, `scripts/http-smoke.py`, and a lockfile-only CI. These cannot be executed here without Composer/CakePHP/PHP 8.5/MySQL.
- Fixed a real mobile layout bug in the Open Source page at 320px.
- Added real desktop/mobile screenshots of the Engineering Decisions page, updated architecture and release documentation, retained the detailed [then-current master plan](https://github.com/Harfusha/harfusha/blob/8cea79505e5fcb6252f5740e26294a9af5216791/docs/MASTER_PLAN.md).

## Executed successfully in the authoring container

`php scripts/syntax-check.php`; `php tests/standalone.php`; `node --test tests/Client/lab-core.test.cjs`; `node --check`; TypeScript 5.8.3 `--checkJs --strict` of the browser core; `python3 scripts/audit-public.py`; `python3 scripts/audit-rendered.py`; `python3 tests/Browser/smoke.py --chromium /usr/bin/chromium`.

## Not verified — mandatory before public deployment

- Real PHP 8.5 runtime; locally available PHP is 8.4 without the required extensions.
- Composer resolution / `composer.lock` / installed CakePHP dependencies.
- PHPStan max, CakeDC, ShipMonk, PHPUnit, Cake ORM/MySQL migrations, transactional save and audit; configured but **not run**.
- Real CakePHP HTTP runtime (including auth, CSRF, cron, cookies, XML and security headers). The new smoke test is **code, not a PASS**.
- Staging on the actual shared host, backup/restore and rollback, authenticated admin operation and real GitHub cron.
- Manual privacy review of descriptions of private projects, source images, proof-backed benchmark metrics and project-level visual assets.

**Classification: FULL SOURCE CANDIDATE; NOT PRODUCTION-VERIFIED.** The ZIP is not a runnable vendor-inclusive build. The [then-current master plan](https://github.com/Harfusha/harfusha/blob/8cea79505e5fcb6252f5740e26294a9af5216791/docs/MASTER_PLAN.md) recorded the outstanding release blockers; use the [live project plan](docs/PROJECT-STATUS.md) today.

## Additional iteration — private operational readiness and persistence coverage

- Implemented safe private operational status (`OperationsStatus`, `OperationsService`),
  a gated CLI health check (`bin/cake.php lab_health`), and an authenticated admin
  status panel. The public `/healthz` is explicitly **liveness only**, now
  `Cache-Control: no-store`.
- Added deterministic standalone and PHPUnit tests for fresh, stale, missing,
  future and inaccessible GitHub sync signals.
- Added actual MySQL/CakePHP integration test source for project overrides,
  transactional audit receipts, journal draft → publish → unpublish and escaped
  untrusted HTML. These integration tests are **not verified** in this environment.
- See `docs/OPERATIONS.md` for deployment checks and incident guidance.

- Fixed a real login boundary bug: passwords retain significant leading/trailing whitespace. A dedicated typed credential verifier rejects invalid form types and excessive input sizes without normalization.

- Hardened `scripts/preflight.php`: flags absent lockfile, invalid admin password hashes, weak configured cron token, production debug mode and world-accessible `.env` permissions. These checks require target runtime verification.

## Continuation — bounded concurrent login security (2026-11-13)

- Replaced one-file-per-IP `LoginLimiter::allow()/fail()` with atomic
  `consume()/clear()` under 32 fixed, locked shards; maximum 512 active
  identities/shard and 256 KiB/shard; 15-minute five-attempt sliding window.
- Rejects corrupted/full/unwritable state and clock rollback rather than
  silently allowing authentication. Admin 429 includes `Retry-After: 900`.
- Added deterministic unit/standalone cases and a real process concurrency
  regression (`pcntl_fork` when available).
- Added `docs/AUTH-THROTTLE.md` and optional manual lockfile resolution workflow
  to help address the existing Composer blocker without fabricating a lockfile.
- Full CakePHP/Composer/PHPStan/MySQL gates remain UNVERIFIED in this container.

## Additional iteration — Data Paths Explorer (2026-11-14)

- Added four safe, bilingual, explicitly **conceptual** scenarios to the Home Lab topology: media playback, remote access, network printing and service backup. They are not packet captures or statements of actual network addressing.
- Typed `App\Domain\NetworkFlow` validates step counts, topology adjacency, identifiers and bilingual descriptions. The curated boundary now accepts `flows.json` with strict schema checks.
- `lab-core.js` exposes `traceFlow()` (deterministic, dependency-aware, no remote access), driving the graphical highlighted links, trace explanations and outage state. The simulation does not probe machines.
- Added pure PHPUnit tests, standalone regression assertions, Node tests and Chromium interactive tests; CSS reduces animation on user preference.
- Added `docs/DATA-PATHS.md`, this release record, and desktop/mobile screenshots.
- PHP 8.5 + CakePHP/Composer/PHPStan/MySQL gates **remain unverified**; do not call this a production build.

## Iteration 2026-11-14 — public data integrity and publication approval

- Refactored `GithubSyncService` to use `GithubSearchPageCollector` and `GithubRepositoryPageCollector`. Search pagination now checks duplicates, total count drift, missing/malformed URLs, incomplete page bodies and the 1,000-result API ceiling. Repository pagination detects duplicates across pages, malformed pages and incomplete end of listing. The transactional DB update remains unchanged and only begins after successful validation.
- Added `tests/Unit/GithubPaginationTest.php`, independent regression assertions and documentation `docs/GITHUB-IMPORT-INTEGRITY.md`.
- Added `scripts/review-public-content.py` and tested manual publication gate. `scripts/build-release.py` now requires a matching private, non-packaged, human-approved SHA-256 receipt. This avoids treating a code audit as permission to publish private-derived case studies.
- **Limits:** no Composer lockfile, vendor dependencies or PHP 8.5 runtime were resolved in this environment, so PHPStan/real CakePHP/MySQL checks remain blocked. No private content has been approved on the user's behalf.

## Iteration — 14 November 2026, clean release & test DB hardening

- `TestDatabaseGuard` prevents CakePHP PHPUnit from touching a non-disposable MySQL database unless the environment, schema name, database host, unprivileged user and exact confirmation all pass. Guard runs before any framework/fixture initialization; CI exports `LAB_TEST_DB_CONFIRM`.
- `build-release.py` now installs production-only Composer dependencies in isolated temporary staging rather than altering the source's development `vendor/` tree. Dedicated `release_package.py` creates a deterministic SHA-256-verified production ZIP, excludes private files/symlinks and includes `scripts/preflight.php`.
- Added six Python archive/staging tests, PHPUnit guard test with data provider and six standalone guard assertions. Updated deployment and release documentation.
- Executed checks: 99 PHP syntax, 198 standalone assertions, 15 Python unit tests, 15 Node client tests, strict JS JSDoc/type checks, 48 HTML pages and 50 real Chromium offline checks. **Composer, PHPStan, MySQL, CakePHP/PHPUnit and production hosting still unverified.**

Detailed execution record: [historical verification](https://github.com/Harfusha/harfusha/blob/0489b011b52ee61b728e87af9439b6bdfe2d2521/docs/VERIFICATION-HARDENING-2026-11-14.md). This is a source candidate, not a validated production build.


## 2026-11-14 — HTTP auth integration assertions and independent package checks

- Extended the actual CakePHP HTTP smoke to exercise login, CSRF, HTTP cookies,
  session renewal, editor validation, logout and access revocation. CI generates
  an ephemeral hash rather than testing with any real administrator credentials.
- Added independent `verify_archive.py` coverage for SHA-256 manifests, ZIP
  path traversal, duplicate entries, symbolic links, missing dependencies and
  private config filenames. Both archive builders now verify their own results.
- Added 12 Python regression cases for the archive validator and smoke harness,
  plus an automated source ZIP integrity check in CI.
- PHP 8.5 / Composer / MySQL remain unavailable in this container. These changes
  must still pass the actual framework and static analysis gates on PHP 8.5.12+.

## 2026-11-18 to 20 — historical production release receipts

- 18 November: approved content snapshot `00da4212b880ee7c528acd69d12d0de2b11f4b5cd3538a6592d1884f96558fe1`; production archive SHA-256 `bb0d784db9990b41382125e197f6084b5a58505cb19932bb26aecba0152d8616` (1,450 hashed files), package independently verified. Pre-deployment restore of 1,457 files and seven database tables was recorded; SQL backup SHA-256 `ab6f2a7a6af56106d25c0d27c0de7c920b0a882554e0b528ab9325e324724f6b`. FTPS hashes matched, four migrations including the GitHub timestamps migration were recorded, 45 read-only HTTPS checks passed, and one authorized import returned 127 activities in three public repositories. PHP-FPM 8.5.12 was observed. TLS encryption was verified, but DB certificate hostname validation was not established.
- The subsequent 1,460-entry production archive `579ab10f0ed091aded15287ff390e6a4c3e9b2bb9e6c2b76c900b28c1542dc9b` was verified on PHP 8.5.12 and deployed with 40 updated file hashes matched; its preimage backup contained 1,461 files and DB dump SHA-256 `8f15fa85053f94c4962c57f39ef6687e91398baaf50000e7c9a181aa61ca40c6`. Recorded restore matched all seven table counts; 46 HTTPS checks and an authorized import were successful.
- 20 November: production archive `9981cc2483849ea325b3c36ac168ee410da297458f0d970af13e734ede0094ba` (1,460 entries), pre-deployment backup of 1,470 files and DB dump `f79f9bce9e38a1939e25bdf56c44ffdc6b9aab0224db1eb98201443495a1a396`; 14 changed files verified via FTPS, private configuration preserved, staging smoke and 46/46 HTTPS GET checks passed. Authorized import reported 127 activities and three repositories.

The [historical release record](https://github.com/Harfusha/harfusha/blob/8cea79505e5fcb6252f5740e26294a9af5216791/docs/MASTER_PLAN.md) contains detailed original receipts. These events are not evidence of the current deployed revision or approval for another release.

## 2026-12-02 to 04 — exact-source verification receipts (no new production deployment)

- PR #3 `044453f791d0615013fc2b9fb68ac0285823f4ff` passed six PR/push CI jobs; merge `d3713758ec6cb376e2a419b232995bcae07ab0ec` passed all three master jobs. Source-only archive of `12df9ee4cccfdb79f5640caafd4bdca10eced432` had 353 files and identical SHA-256 in two builds: `4867b02d37f856d146933678ed8294ab6f7ded93a11b4be21c94b2101dba7cd5`. This was not a deployable archive.
- PR #10 candidate `dfd719a2e12f7d18f0b9090d7097421ffbca776e` verified dump/restore of test project override, journal draft and first publication into another disposable CI schema; no production database restore was performed.
- PR #20 candidate `7079fc209a4500c54fb3c9da2a39965d1f104de1` passed six CI jobs; merge `d95ed56a6f50cb891c9256254211592144376cf9` passed [three checks](https://github.com/Harfusha/harfusha/actions/runs/47088227026).
- PR #21 candidate `67194ff9de461c68eaa02974a48a47a28496104c` passed six CI jobs; merge `4405d331b40dc8f715429aec9f66efe4181f036e` passed [three checks](https://github.com/Harfusha/harfusha/actions/runs/47103057697). Its local evidence included 176 rendered pages, 418 browser checks, axe across both themes, 79 Python tests (5 skipped), eight Node checks and PHP syntax. The local PHP version was below the production minimum.
- `5c9ed74f55c30de13277b493cc5505d1bbeb5a15` updated the portfolio to MutaUI v9.8.0 based on the public release API. Offline browser smoke checked 422 combinations/behaviors; [hosted CI](https://github.com/Harfusha/harfusha/actions/runs/47240850660) failed one obsolete hardcoded release-tag assertion. `8cea79505e5fcb6252f5740e26294a9af5216791` streamlined CI; [its application job](https://github.com/Harfusha/harfusha/actions/runs/47319235066) independently reproduced that assertion failure after successful MySQL backup/restore, actual server browser smoke, and PHPStan. These are not green final-release receipts.

Detailed preceding source/audit results, local browser and performance method/limits, and the historical release checks are preserved at the [immutable preceding status and evidence snapshot](https://github.com/Harfusha/harfusha/blob/8cea79505e5fcb6252f5740e26294a9af5216791/docs/PROJECT-STATUS.md). The current [project plan](docs/PROJECT-STATUS.md) tracks remaining acceptance.

## Local release archive for staging 2026-12-10

- Built `harfusha-lab-deploy-2f1189d.zip` from commit `2f1189d084c3538794a3b39268a7688354c85180` on PHP 8.5.13 with disposable MySQL 8.4. Its SHA-256 is `421c486cd811df337bf5fe21cbd9283f3a4a44b35aa6f072764c8abdf58a4489` and its size is 5,426,037 bytes. Public-content approval covered manifest `f8c9ee96a91134209a429fa5decd395fa75bb5b9bec29165dbf1d07b6823899d`.
- The release builder passed HTTP and browser checks, 426 offline browser checks, and accessibility checks on 180 routes in both themes. PHPUnit reported 244 tests with nine skips. Python reported 83 tests with five skips.
- The independent production verifier checked 1,516 payload files. The archive matched all 179 allowlisted source files, all 11 generated asset fingerprints, and all 25 production Composer packages. The extracted ZIP passed five loopback HTTP route checks and six fingerprinted asset checks.
- The same archive passed [staging acceptance](#staging-acceptance-2026-12-10).
- This archive contains the exact public snapshot approved as `f8c9ee96a91134209a429fa5decd395fa75bb5b9bec29165dbf1d07b6823899d`. The later MutaUI evidence and journal copy in the current worktree are not in this archive. Their current 157-file manifest is `2128e7c69b073d32300f7660314c607293148e03a41b58363e9dd4b8edae3251`; the owner approved this manifest on 2026-12-11. No replacement archive had been built at the time of this record.

## Local release archive 2026-12-11

- Before any deployment of this archive, the read-only `scripts/staging-smoke.py` HTTPS checks passed against the existing staging site on 2026-12-11. This result describes the previously deployed site, not the new archive.
- Source comparison against the previously deployed `2f1189d` found no changes in migrations, the lockfile, routes, application configuration or preflight; the public data changes are limited to evidence and journal content. This comparison does not establish current host configuration or replace rollback verification.
- On 2026-12-11, after explicit owner authorization, uploaded the archive to staging over certificate-verified FTPS and compared all 1,517 ZIP files by SHA-256 after readback. Preserved private configuration and runtime files; no database migration was run. The deployed PHP-FPM 8.5.13 preflight passed. The authenticated temporary check was removed and its URL returned 404; the read-only staging HTTPS smoke passed. At the owner’s request, removed the immediately preceding cutover directory and the identified `.harfusha-rollback-1ac909b6b764` directory after preserving their private error logs. Verified both named directories absent and the active directory present; HTTPS smoke passed again afterward. At that point, other historical backup directories and local release archives still existed; their later cleanup is recorded below.
- Inventoried twelve further historical host copies: all manifest entries were present, but inventory alone did not establish byte integrity. For `adam-halfar.cz-backup-029ddbe` and `adam-halfar.cz-backup-f05adfe`, separately read back and matched all 1,449 manifest files, preserved the private logs, confirmed their environment files matched the active one, and removed the two directories. Ten historical copies remain; some contain additional work or private configuration requiring preservation before removal.
- Subsequently verified all 1,466 manifest files in `adam-halfar.cz-backup-3f5ace4`, preserved its private log, and removed that directory. Nine inventoried historical copies remain.
- Verified all 1,466 manifest files in `adam-halfar.cz-backup-ff00f49`, preserved its private log and removed the directory; the active site directory remained present. Eight inventoried historical copies remain.
- Verified all 1,466 manifest files in `adam-halfar.cz-backup-f87e34e`, preserved its private log and removed the directory; the active site directory remained present. Seven inventoried historical copies remain.
- Verified all 1,466 manifest files in `adam-halfar.cz-backup-7997b0a`, preserved its private log and removed the directory; the active site directory remained present. Six inventoried historical copies remain.
- Verified all 1,466 manifest files in `adam-halfar.cz-backup-2fca378`, preserved its private log and removed the directory; the active site directory remained present. Five inventoried historical copies remain.
- Verified all 1,469 manifest files in `adam-halfar.cz-backup-pre-3b70ce7`. Preserved its private log and four unmanifested PHP templates; confirmed no manifest changes and removed the directory. Four inventoried historical copies remain.
- Verified all 1,488 manifest files in `rollback-production-d188c0ce-20261126`, preserved its private log and removed the directory. The active site remained present. Three inventoried historical copies remain.
- Built and independently verified `harfusha-lab-deploy-d0e893e.zip` from commit `d0e893e22836e55e7db7f71efff4d2d9ac43dc5b`, with the approved public-content manifest `2128e7c69b073d32300f7660314c607293148e03a41b58363e9dd4b8edae3251`. Archive SHA-256: `aa91a6d90670f7361e9c2f74698038ba8f32ecbc8af83ba0bb27123cca50020d`. The independent verifier checked 1,516 payload files.
- Release gates passed with PHP 8.5.12 and disposable MySQL 8.4: PHPStan, 244 PHPUnit tests (9 skipped), 83 Python tests (5 skipped), HTTP and browser smoke, public-content and accessibility audits. This archive was deployed to the staging target on 2026-12-11 after owner approval; live checks and cleanup are recorded in this section.

- After deployment, the owner requested removal of old host copies. Verified and removed all twelve inventoried backup/rollback app copies and two named rollback directories; each outer manifest matched, and private non-cache extras were preserved locally. The nested staging tree in `adam-halfar.cz-backup-002406f` had 92 mismatches against its own older manifest but no missing or unlisted paths; the complete subtree was preserved before removal. Removed `staging.adam-halfar.cz.release-d188c0c` only after confirming it contained 20 empty directories and no files. The final FTPS root scan had no backup, rollback, or release directories; active `adam-halfar.cz` and `staging.adam-halfar.cz` remained. Both HTTPS roots returned 200 with TLS verification. The local verified ZIP remains as a recovery artifact; no database operation was run.

- Source-only TLS hardening follow-up: production datasource configuration now requires a private readable `DB_SSL_CA`, enables PDO MySQL server-certificate verification, and rejects local socket and datasource URL overrides even after private configuration loads. Preflight loads the effective default datasource, including `app_local.php`, validates the same TLS policy, and does not open a database connection. The focused PHP test passed (8 tests, 31 assertions), deployment-policy tests passed (9 tests, 28 assertions), PHPStan reported no errors for the guard, PHPCS passed on the new source and tests, and the standalone suite passed 197 checks with one platform skip. This source change has not been packaged or deployed. PHP 8.5.12 is available locally, but the full release gate has not run because no disposable MySQL schema is available; staging still needs the provider's trusted CA/hostname, a live database-backed HTTPS check, and approval for the changed public-content manifest and archive.

## Staging recheck 2026-12-11

- The read-only `scripts/staging-smoke.py --base-url https://adam-halfar.cz` check passed. It sends GET requests only and describes the existing staging site, not the current source candidate.
- FTPS authentication succeeded after connecting with certificate verification to the provider host identified by the FTP certificate. The active application directory and private `.env` were present. No files were uploaded or removed.
- Separate MySQL TLS handshakes sent no credentials and issued no SQL, including one using the exact private staging `DB_HOST` as SNI. The server presented an automatically generated certificate without a DNS subject alternative name; default trust and explicit hostname-identity checks both failed. The private staging configuration has no `DB_SSL_CA`.
- A later authenticated, temporary PHP-FPM probe connected with the same database credentials over the host-local MySQL Unix socket, confirmed `PDO::ATTR_CONNECTION_STATUS` named the socket transport, and ran `SELECT 1` through both `localhost` and an explicit `unix_socket` DSN. The script was removed and its HTTPS URL returned 404. No SQL changes were issued. This verifies socket availability on the existing host, not the current release candidate.
- The source now provides an explicit `DB_TRANSPORT=unix_socket` mode requiring `DB_HOST=localhost` and an absolute `DB_SOCKET`; it strips CA and peer-verification options in this mode and does not fall back to TCP. The default TCP mode remains fail-closed with a readable CA and server/hostname verification. The new source is not deployed; PHP-FPM preflight and database-backed HTTPS still need to run against its eventual approved archive.
- The current public review map contains 157 files and has canonical JSON SHA-256 `90c8aa6cb135becce67db95b15a782fd594aa1144047a1bde5bbe099cc586eaf` (sorted path-to-file-digest map, compact UTF-8 JSON). `scripts/review-public-content.py --verify` reports that the saved editorial receipt is stale. The approved `2128e7c69b073d32300f7660314c607293148e03a41b58363e9dd4b8edae3251` snapshot is not this current map. No replacement ZIP was built or deployed; the new source has not received a PHP-FPM preflight or DB-backed HTTPS check.
- The review command now prints this canonical fingerprint directly; it still does not create approval. The focused review tests and the complete Python test suite pass (84 tests, 5 platform skips).

## Staging acceptance 2026-12-10

The checks below apply to the previously approved ZIP listed above, with public-content manifest `f8c9ee96a91134209a429fa5decd395fa75bb5b9bec29165dbf1d07b6823899d`. They do not verify the later snapshot with manifest `2128e7c69b073d32300f7660314c607293148e03a41b58363e9dd4b8edae3251`; its separate deployment and checks are recorded above.

- Deployed the approved `2f1189d` ZIP to [staging](https://adam-halfar.cz). Read back all 1,517 archive files over certificate-verified FTPS and matched their bytes by SHA-256. Preserved the private environment and writable runtime state, and started with fresh application caches. The staging database already had all seven migrations, so the cutover required no migration.
- Verified HTTPS before the switchover, on the new revision, during the rollback drill, and after reactivation. The previous staging directory was available for rollback during that drill; it was removed on 2026-12-11 at the owner’s request. The new journal entry returned 200 on the candidate and 404 on the previous revision. Five fingerprinted CSS and JavaScript files matched the ZIP byte for byte.
- Restored the pre-cutover staging SQL export into an isolated MySQL 8.4 container. All seven migration versions, required columns and six application table counts matched. SQL import took 5.654 s. A separate local editorial rehearsal verified draft visibility, revision and publication metadata, and the expected loss of a write made after backup. Import through HTTP readiness took 8.25 s with a pre-provisioned database in that local rehearsal.
- Started the exact release with the real pre-cutover SQL export on isolated local MySQL 8.4. Six application table counts matched. Initial readiness showed a stale GitHub snapshot. The normal public GitHub import restored readiness, and `lab_health` and four loopback routes passed in 88.5 s, including container startup, SQL import, and GitHub refresh. This is a local recovery measurement.
- Refreshed the stale staging GitHub cache through its authenticated import endpoint. The transaction accepted 127 public activities and four repositories. Both language versions of the recent changes page showed the fresh import timestamp and the staging HTTPS smoke passed.
- The shipped `scripts/preflight.php` passed on the target PHP-FPM 8.5.13 worker. Required extensions were present, and OPcache was disabled at runtime. Both temporary authenticated checks were removed and their URLs returned 404.
- [PageSpeed Insights](https://pagespeed.web.dev/analysis/https-adam-halfar-cz/zcx1mri70dd4o7hbqzzxyy?form_factor=mobile) reported no Chrome UX Report data for the Czech landing page on mobile or desktop. One Lighthouse 13.7.0 lab run per form factor scored 100/100 for performance, with LCP about 1.35 s on simulated mobile and 0.43 s on simulated desktop. No field INP was available.
- A direct unauthenticated MySQL TLS check from this Windows workstation against the supplied staging database alias found no DNS SAN matching that alias; Windows also rejected its certificate chain (OpenSSL code 19). GigaServer's [remote-database guidance](https://kb.gigaserver.cz/je-povolen-vzdaleny-pristup-do-databazi/) says external clients must use the exact `WHxx.farma.gigaserver.cz` server listed in the domain administration; scripts running on the hosting use `localhost`. A no-auth TLS attempt from this workstation at a reverse-DNS candidate in the documented format still failed chain trust with a self-signed certificate (code 19); hostname matching for that candidate was not established. These workstation checks do not establish that the staging application's own database connection fails. Keep TLS verification enabled.
- The host has no CLI or CI. PHP-FPM preflight and staging smoke passed for this archive; host CLI verification is unavailable. End-to-end recovery timing on hosting and delivery of operational alerts remain open in the [project plan](docs/PROJECT-STATUS.md). The hosting environment serves as staging; there is no separate production environment.

## Project evidence 2026-12-10

- The MutaUI v9.8.0 Windows x64 portable ZIP matched the published SHA-256 `7c407e2d3dcddaa73ecf0421b749986c3a85aa83bc5b3888ee96eaebd73165c5` and launched on Windows. In a separate synthetic demo, Overview and Sync were displayed with session actions disabled. A real local run used an isolated Mutagen 0.18.1 daemon and two temporary folders on the same computer. A CLI-created one-way-safe session and explicit flush copied the test file byte for byte, with matching source and destination SHA-256. The native MutaUI Overview showed that same live session as `watching`. Remote synchronization and other target systems remain unverified. [Portable release](https://github.com/Harfusha/MutaUI/releases/expanded_assets/v9.8.0) · [Release CI](https://github.com/Harfusha/MutaUI/actions/runs/47202634119)
- The pinned Scan2CAD record documents synthetic STEP round-trip tests. Its scanned workpiece example remained open-surface with zero solids and no certification. The physical CMM acceptance count was 0/15. Independent validation still needs an accessible export and a linked physical measurement record. [Completion plan](https://github.com/Harfusha/mesh2cad-studio/blob/9a827414cc3f678dde37b61912efd221a748260b/docs/SCAN2CAD_COMPLETION_PLAN.md) · [Release evidence](https://github.com/Harfusha/mesh2cad-studio/blob/9a827414cc3f678dde37b61912efd221a748260b/docs/RELEASE_EVIDENCE.md)

## Staging acceptance 2026-12-11

The owner-designated `https://adam-halfar.cz` host is staging; no separate production environment exists.

- The public-content approval matched manifest `e0a0d6b3fe99db4387f229ebc837c275d9bed9662794aeca23128c1117fbf28e`. The release package was built from source commit `5e3667a0b1e8822e02c381aa879d6ba4fb3a694d`; its SHA-256 is `7b7ca7388e745de52550fbd6d8bf8bf753973bcc3ffc5ca484c356aa6151632a`. The local archive verifier accepted 1,517 manifest entries and safe paths.
- FTPS used normal certificate and hostname validation. All 1,517 payload files were read back from the isolated candidate directory and matched `SHA256SUMS`; the 1,518th package file was the manifest itself. Only the staging database transport settings in `.env` were changed: `DB_TRANSPORT=unix_socket`, `DB_HOST=localhost`, and the host-local `DB_SOCKET`. No certificate was added. Network TCP still requires a trusted CA and server-identity verification.
- Before switching directories, authenticated HTTPS requests executed the candidate under PHP-FPM 8.5.13. `scripts/preflight.php` reported zero issues; CakePHP's configured datasource returned `SELECT 1` and `@@socket` matched `DB_SOCKET`. Both temporary probe files were removed and their HTTPS URLs returned 404.
- The old application directory was retained as the staging rollback. After the directory swap, HTTPS `/` and `/healthz` returned 200, and `python scripts/staging-smoke.py --base-url https://adam-halfar.cz` passed. A post-swap PHP-FPM preflight and CakePHP socket query also passed. No migrations or SQL writes were run.
- A predeployment staging database export was restored in an isolated local MySQL 8.4 instance and verified at 7 tables and 141 rows. The private backup remains outside Git. Its restore was not run against the hosting database.
- The local archive verifier passed before upload; the full release validation suite was not run before that upload. The hosting account has no CLI or CI. These results describe staging checks only, not production release acceptance.

## Staging rerun — 11 Dec 2026

- The approved package was switched to the staging web root, but the post-switch HTTPS smoke found HTTP 500 responses on routes that read the curated journal. `/healthz` and the public projects API still returned 200. PHP-FPM logging identified a journal entry that omitted optional `source_url`, while the validator treated the field as required.
- Restored the previous verified application directory and retained the failed candidate and both rollback copies. HTTPS smoke passed again after restoration.
- Fixed journal validation so an absent optional source URL is treated as empty; explicit values still use the existing validation. PHP syntax checks and direct validation of all eight curated data sets passed. PHPUnit could not start because its bootstrap requires `APP_ENV=testing` and a dedicated disposable database configuration.
- A fresh archive, its exact public-content approval, and PHP-FPM plus HTTPS verification remain pending.

## Staging acceptance — 12 Dec 2026

The owner-designated `https://adam-halfar.cz` host is staging; no separate production environment exists.

- The approved public-content manifest was `d659623df2588a6dc414b782eea6d08d80efc8344afb22220d3e5d1e239c15eb`. Candidate source was commit `7d4d2f9e69d35e970e945a893c58cc217c5c0daa`. The production-dependency candidate ZIP was 5,436,373 bytes with SHA-256 `0ff072a25ed0a63fa93bb020d2053420d7def446f7cf714a2871f2819487e9da`; its local verifier accepted all 1,517 `SHA256SUMS` entries and safe paths. The candidate builder does not run the full quality suite.
- FTPS retained normal certificate and hostname validation. Before cutover, the isolated hosting candidate's 1,517 payload files were read back and matched `SHA256SUMS`. The archive did not contain `.env`; the existing staging settings were retained and use the configured MySQL Unix socket. No CA certificate was added.
- Authenticated HTTPS probes ran through PHP-FPM 8.5.13 before cutover: `scripts/preflight.php` returned HTTP 200 with zero issues, CakePHP's configured datasource returned `SELECT 1`, and the schema contained 7 migrations. After cutover, `/`, `/healthz`, and the non-mutating `python scripts/staging-smoke.py --base-url https://adam-halfar.cz` checks passed. Temporary PHP-FPM probe files were removed and their URLs returned 404.
- The previous live application remains at `/adam-halfar.cz.rollback-pre-7d4d2f9`; the older rollback and failed candidate were also retained. The candidate's HTTPS and PHP-FPM checks passed, but PHPUnit/full release validation was not run; its bootstrap requires `APP_ENV=testing` and a dedicated disposable database. The hosting account has no CLI or CI.

## Scan2CAD public scan import and STEP readback — 12 Dec 2026

- Scan2CAD `38043fe8310cb71a0e63142f1757b22c18ccd36f` reimported all 18 original Dame de Brassempouy sweeps via `load_scan(kind='asc')`. The archive SHA-256 `639910f01807ae6289c91264d024759a6b297a197384a7ae0b6110abdb2d0520`, all sweep hashes, the coordinate bounds and 319,220 finite XYZ rows in millimeters matched the import receipt. [Farman Institute dataset and attribution](https://www.ipol.im/pub/art/2011/dalmm_ps/).
- The 4,096 points nearest the coordinate-wise median in sweep `farman_brassempouy_a45_bm22_5` (SHA-256 `7156d4feec0fc23218150de31335bb9c9eca7d5fa13bd573820c5a7845aaf236`) produced a `PARTIAL_OPEN_SURFACE`. Scan2CAD exported the 2,507 vertices and 4,466 triangles to `farman-observed-surface.step` (327,541 bytes, SHA-256 `545d7a78e4a318ca0c69a3d2e2410a8a2d621d65c088d6650e5da9f7e31cbd9d`). A separate OpenCASCADE process read the AP242 file and confirmed one face, all 4,466 triangles and zero solids. The STEP and CC BY 3.0 attribution are stored outside Git.
- The STEP covers one subset of an observed surface. No contact probe or independent physical dimensions were available for the CMM acceptance, which remains `NOT_RUN` at 0/15.
- A follow-up on the same commit processed all 18 sweeps in the calibrated common coordinate frame supplied by IPOL. The checked-in text copies had different line endings, so the import used the unchanged source archive and verified all 18 original sweep digests. Both balanced samples of the complete set returned zero safe triangles at 18,000 and 36,000 points. The denser run checked 32 pivot radii and reported `PARTIAL_OPEN_SURFACE` with `no_safe_triangle_candidate`.
- A local overlap test used the original 4,096-point crop and points from three additional sweeps within 0.35 mm of that crop. Four sweeps from three scanner orientations contributed vertices to the result. A separate OpenCASCADE process matched all 8,205 referenced vertices and all 14,278 oriented triangles of one open tessellated face. The 1,083,781-byte STEP has SHA-256 `7a4e26bad1810d257078730d931bd634186a59c448ebbfa73184544c81d73e70`. The STEP, receipt and attribution are stored outside Git. The 0.35 mm threshold defines the crop neighborhood. It is not a measured tolerance of the figurine.
- A separate check on the later `244001c43b95260fbf65441d41dd83eb07018e78` uploaded the four overlapping crops through Studio's local API, confirmed the publisher's coordinates and started the reconstruction job. The source and candidate identities matched, and six artifacts were recorded. The job still ended `FAILED_TERMINAL` at `CANDIDATE_PROVENANCE_MISMATCH`. The result used `supported_planar_patches`, while the review-only SMART provenance check accepted only `ball_pivoting` for that open-surface branch.
- A one-line change in an isolated source copy admitted `supported_planar_patches` under the same provenance, geometry and review checks. The four input file hashes matched the baseline. The job reached `COMPLETED` and returned `CANDIDATE_REQUIRES_REVIEW`. OpenCASCADE read back a STEP with 14,278 faces and zero solids. The STEP SHA-256 is `ae6544d11325dbcdef1ca5bb3a74099bf5080de37b2a487c98fdbd23b7aca3fd`. The patch and both test receipts are stored outside Git.
- An independent regression on isolated `d489d3ea3502efa9141b806ec7c018e713500789` reproduced the mismatch before the fix and passed afterward. It also checked that an unknown algorithm and a mismatched source hash still fail. The Scan2CAD owner committed the fix and a regression in `bb38a6e9d52e53c9a8c4bd94af08258ff9d796bf` on `master`. The exact committed regression passed all three cases from a fresh source export, accepting `ball_pivoting` and `supported_planar_patches` and rejecting an unrecognized method. The owner's separate Chromium upload and STEP download on a patched working tree from `d489d3ea` produced an open surface that still required review and had zero solids.
- A separate source export of `63fe3f05a83ba1ff7b4db4c9da515a469a2f5762` passed all 16 focused Windows tests for candidate truth and publication rollback. The test uses a synthetic reconstruction engine with the real project store. Failed readback leaves the revision, source and published files unchanged. A retry with the supported planar method succeeds at the same expected revision. The first run had four setup errors because the source export lacks the ignored Studio bundle. The passing backend run used the existing bundle from the same Studio sources. The public [Scan2CAD master](https://github.com/Harfusha/mesh2cad-studio/tree/master) was still `e2c0a15` and GitHub returned zero push workflow runs for `63fe3f05`.
- A fresh export of `259f76ed10b24254b07c7e5d6d7da5c8f4b34e63` passed all 36 focused Ollama identity, digest and routing tests on Windows Python 3.11.9. The mocked responses verify that generation is accepted only with a matching backend-reported model and loaded digest. The exact-commit run used simulated runtime responses. GitHub returned zero push workflow runs for this commit.
- The offline frontend build from the same commit passed. Two independent Studio browser tests passed in Chrome for Testing 158.0.8127.18 with SwiftShader. They exercised the real WebGL context-loss extension and verified scan rendering after restoration, Czech and English captions, reset view, and fit to visible geometry with a keyboard hint. This browser run used software rendering.
- The physical gate specifies seven four-hole plates, five coaxial sleeves and three L-brackets, with calibrated inputs, independent measurements and an operator-trusted Ed25519 signature. The Farman figurine provides a common scanner coordinate frame. The ceramic benchmark covers one artefact, and the traceable digital-twin paper provides raw data by request. The public sources reviewed supply no signed evidence package for these 15 cases. [Farman data](https://www.ipol.im/pub/art/2011/dalmm_ps/) · [Ceramic benchmark](https://www.mdpi.com/1424-8220/22/22/8596) · [Digital-twin paper and data availability](https://www.mdpi.com/2673-8244/6/4/88).

## Local PHP verification of the deployed application — 12 Dec 2026

- The first focused run on PHP 8.5.13 exposed an error in the journal regression test: it asserted a nonempty return value from a `void` validator. Commit `3a310027dd8104e08af3f803b006ac072525050e` tests the real contract by calling validation and letting any exception fail the test. The omitted `source_url` case is still covered. The corrected focused run passed 39 tests and 106 assertions.
- The committed source at `3a31002` was tested in the local PHP 8.5.13 image with the Composer lock verified against all 69 installed production and development packages. Fresh migrations completed against a disposable MySQL 8.4 schema on a container network with loopback only. PHPUnit passed all 265 tests and 2,182 assertions. PHP syntax passed for 166 files, standalone checks passed 212/212, and PHPStan and PHPCS passed. All eight client tests, the public content audit and verification of the approved editorial receipt also passed.
- The application code, templates, assets, data, Composer lock and executable scripts match the staging source commit `7d4d2f9`. The later revision changes the test and documentation. These local runs were performed after deployment and cover the PHP quality checks and listed client checks. The browser matrix and the complete release builder were outside this run.

## Local HTTP and browser verification — 12 Dec 2026

- Tested the application at `3a310027dd8104e08af3f803b006ac072525050e` with PHP 8.5.13 and a disposable MySQL 8.4.13 schema. The HTTP server was only exposed to the workstation on loopback. `scripts/http-smoke.py` passed checks for 11 pages, XML, response headers, cron authorization, CSRF, cookies, administrator login, session renewal, validation and logout.
- Playwright 1.56.0 passed the server smoke in Chromium, Firefox and WebKit. Checks covered journal filters across a language switch, Homelab deep links, the labs, theme preference, fingerprinted assets, RSS entry IDs and public navigation without JavaScript at a 390 px viewport. Chromium also verified a rejected editor save and preservation of search state, using ephemeral credentials.
- The first launch omitted `APP_ENV=testing` from the process running the host-side checks. The HTTP test and Chromium editor test stopped at their safety prerequisites. Both passed after exporting the setting and using a fresh disposable database. Firefox and WebKit passed on the first run. The temporary server, database and network were removed.

## MutaUI packaged Windows hook verification — 12 Dec 2026

- Built a Windows portable folder from the committed source at `49de3838d8b0e9184c7fc077f45f093e996b248e` with Python 3.12.10, PyInstaller 6.22.3 and PySide6 Essentials 6.8.3. `MutagenControl.exe` had SHA-256 `a19e79eeb71649364b76f382a4a6166ca220b9e2d7ad3482d97993819eb3ffc7`. The packaged self-test passed with clean shutdown.
- The portable GUI opened a temporary project against an isolated Mutagen 0.18.1 daemon. Execution remained disabled with only the action checkbox selected. After separate shell consent and the typed project confirmation, the GUI reported `Project state verified`. It created the hook marker, transferred a matching file and wrote a completed action to its audit. The successful fixture SHA-256 was `6e6a826ca0e3f83f7dcbacd641ada0241e6470b75f9ea1e308abf8b0b431c4cd`.
- An earlier fixture failed in the Windows shell because the test command added unnecessary quotes. It left both the hook marker and sessions absent. The corrected fixture used Python's Windows argument quoting. Targeted CLI cleanup ran the termination hook, confirmed an empty session list and stopped the test app and daemon. This verification used the portable Windows package. Acceptance through the installer and exact-commit hosted CI remain open.

## Staging HTTPS asset readback — 12 Dec 2026

- Verified the deployed public files against the approved archive SHA-256 `0ff072a25ed0a63fa93bb020d2053420d7def446f7cf714a2871f2819487e9da`. The 50 public static `webroot/` files each matched the packaged `SHA256SUMS` entry and the byte count when retrieved from the staging origin over HTTPS. The check used normal certificate validation, HTTP 200 on the exact requested URL and identity encoding.
- The read-only `python scripts/staging-smoke.py --base-url https://adam-halfar.cz` check also passed on the same host. This adds a post-deployment check for the public assets and routes to the earlier file checks before the directory switch.

## MutaUI Windows installer payload verification — 12 Dec 2026

- Compiled the standard installer recipe for source `49de3838d8b0e9184c7fc077f45f093e996b248e` in Inno Setup 7.1.0, using the same portable Windows payload that passed the live hook check above. The unsigned installer `MutagenControl-9.8.0-windows-x64-setup.exe` is 35,335,569 bytes with SHA-256 `52d1c287dd826b81442153c90e50d1c9e43561dc6f8b775e6662d66cf3dd4f60`.
- Independent extraction matched every one of the 284 portable payload files and all four license and notice files by path and SHA-256. The extracted application passed the packaged self-test and closed normally. The installer, checksum and build evidence are stored together outside Git. [Independent archive reader and release](https://github.com/jrathlev/InnoUnpacker-Windows-GUI/releases/tag/ui_2_2_14).
- The remaining installer check is to install, upgrade and remove the candidate in disposable Windows. Windows Sandbox was disabled on this workstation and access to Hyper-V management was denied.

## Shpotify live asset identity — 12 Dec 2026

- An unauthenticated HTTPS request to the entry page returned 14 same-origin static references under release ID `1498c10fb27ff69bce3a80dcdf8649a9c9e282f5d0f0ee10203b68fac881fc98`. The committed Shpotify plan records that release ID in an earlier deployment readback. The fresh check identifies the public asset bundle linked by the current page.
- All 14 responses matched the asset files at remote `main` `c9846ec4e3be2d1ee3e8deff02773a2ac577483e` after normalizing line endings. Four files differed from local `main` `9d83d9ed4f862a52c6ed7729c057acb232aecdf4`: `app.js`, `app.css`, `player-visualization.css` and `manifest.webmanifest`. The GETs establish the linked browser asset identity; server source and historical playback require their own provenance.
- Playback acceptance for local `9d83d9e` requires an authorized instance running that candidate and a dedicated Spotify room. This check made no room requests.

## Shpotify authenticated room test — 12 Dec 2026

- Exported only the committed files from `9d83d9ed4f862a52c6ed7729c057acb232aecdf4`. Applied 123 migrations to a disposable MySQL 8.4.11 container exposed on loopback. `AuthenticatedRoomE2eTest` passed 2/2 with locked Playwright 1.65.1 and PHP 8.5.6. Chromium exercised login, responsive room and library controls, keyboard dialog and search, queue removal and undo across two clients, and tenant separation using fixture accounts. The test fenced browser requests to the local origin.
- The 24 selected client playback test files ran 316 checks with locked Playwright. Three failures expected earlier Czech copy in `playback-progress.test.mjs` and `playback-setup.test.mjs`. The Zen browser test timed out waiting for an earlier saved-state toast. The other 312 passed. The owning Shpotify checkout has uncommitted changes in these same test files. The reported counts cover the exact committed candidate. Signed-in Spotify playback and progress on that candidate remain open.
- An isolated replay of the two text-related files against `9d83d9ed4f862a52c6ed7729c057acb232aecdf4` produced 60 passes and the same three failures. Substituting only the owner's uncommitted test files yielded 63 passes. The passing expectations cover stale SDK evidence, stale provider state and pending-command instructions in Czech. The committed application remained identical in both runs.
- The updated Zen test by itself still timed out waiting for the manual-refresh response against the committed application. It passed with locked Playwright 1.65.1 after copying the owner's 51 changed application and browser fixture paths into a fresh export of the same commit. The loopback preview verified manual refresh, focus restoration after closing Zen and access to visual settings at 320 px. Snapshot SHA-256 `ec90cea02bfe578d0cd252db0f6abd79b21f1a9f59143ff7865b13ffc661d6f0` identifies the path and content-hash map. Integration of the owner changes and playback with the actual provider remain open.
- The broad PHP follow-up exceeded its 120-second limit. Its remaining child process was stopped, and removal of the owned MySQL container and temporary source directory was verified. Four focused PHP test files then passed 33/33 on the same commit, covering playback policy, source start, provider metadata and the natural-end contract.

## Narrow journal layout — 12 Dec 2026

- Chromium expanded the Czech and English staging journal from a 387 px emulated viewport to 438 px. The new server smoke assertion also reproduced horizontal overflow in Czech with JavaScript disabled at 390 px (407 px document width).
- Long identifiers and hashes now wrap within journal cards. Chromium 141, Firefox 142 and WebKit 26 all fit the first two archive pages at 320, 387 and 1426 px in both languages when Playwright served the candidate stylesheet to the staging pages locally. The progressive-enhancement check passed with JavaScript disabled in all three engines. A separate offline audit rendered and checked all 206 candidate pages.
- The approved public manifest `cad7cba1ee1d1d90081ccee6b4dccf4be13ce26d6c94f803b264b7923d8e8384` was packaged from `e711a56e31d09a52ee35c7a991b1392aa300fc7b` with production Composer dependencies on PHP 8.5.13. The 5,436,727-byte ZIP `harfusha-lab-e711a56.zip` has SHA-256 `19d2fce375b98529c51f89997fbd1bd6fa62d40a9f34cbfdf913ec9d25599457`. All 129 shipped reviewed source files matched the approved hashes byte for byte. All 1,517 payload files passed independent archive and hosting SHA-256 checks.
- The public-content audit, 212 standalone PHP checks and 13 focused content-validation tests passed. The Python suite ran 84 tests with five skips. The ZIP was validated with the packaging primitives and targeted gates for this change.
- PHP-FPM 8.5.13 passed preflight and the CakePHP datasource returned `SELECT 1` over the configured MySQL Unix socket before and after the staging switch. Seven migrations were already present. The first switch was restored because the checker expected HTTP 200 on `/`. The corrected check verified the normal HTTPS locale redirect and its HTTP 200 destination, then accepted the same verified ZIP. Authenticated probes were removed and their URLs returned 404.
- All 50 public static files matched the ZIP by byte count and SHA-256 over HTTPS. The read-only staging smoke passed. Live Chromium verified the first two journal pages in Czech and English at 320, 387 and 1426 px and passed filtering and pagination without JavaScript. Firefox and WebKit also verified the two live journal pages in both languages at 387 and 1426 px. At both widths the home, about and two project pages fit in Chromium, and keyboard language switching on the Local AI Hub detail preserved the selected theme. The preceding staging copy was retained for recovery.

## Outgoing history review for MutaUI and Scan2CAD — 12 Dec 2026

- Reviewed objects reachable from the verified candidates and absent from the respective public bases. The MutaUI range `697e228..49de383` contains 149 commits and 320 distinct file versions. The Scan2CAD range `e2c0a15..38043fe` contains 98 commits and 503 distinct file versions. All versions fit the text scan and no file object exceeded 5 MiB. The checks found no private-key headers, common provider-token formats or credentials embedded in HTTP URLs within these ranges.
- MutaUI has one historical version of its plan with a private absolute project path that is absent from the candidate tip. Scan2CAD has user-profile paths in 81 distinct file versions across `docs/RELEASE_EVIDENCE.md` and `scan2cad_recovery/release_gate.py`. Workspace paths appeared in 150 versions across `docs/PLAN.md` and `docs/RELEASE_EVIDENCE.md`. Some matches overlap. Affected files are present at `38043fe`, so a final-tree check alone misses additional history. Publishing either range requires an explicit decision about that public history.

## Woodbound source export and Player receipt checks — 12 Dec 2026

- The [hosted source-export run](https://github.com/Harfusha/woodtycoon/actions/runs/48877738115) for `550d8563ae634a231e1dae695e7b8152fb906e91` has two failed jobs, zero runner steps and zero artifacts. An isolated Windows export of that exact commit contained 17,749 tracked files. The workflow's `generate_source_export_manifest.py --check` failed under Python 3.13.2 because the stored inventory has 17,130 entries and the recomputed inventory has 17,170. Seven paths in the stored inventory were missing, 47 paths were added and 1,370 shared records differed. A path-only comparison against the committed Git tree independently reproduced the seven missing and 47 added paths.
- `Test-P07PlayerBuildIdentity.Tests.ps1` and `Test-P07PlayerBuildReceipt.Tests.ps1` both passed on their fixture payloads from the same commit. The candidate still needs a source-bound Player build and interactive performance capture. Available host RAM was 2.7 GiB against the documented 9 GiB threshold. The temporary source export was removed after verification.
- The committed exporter regenerated the 17,170-entry inventory for the frozen `550d856` source. The workflow's `--check` command accepted the replacement on Windows with Python 3.13.2 and in an isolated Linux container with Python 3.13.18. The first Linux check exceeded the time limit while reading the Windows-mounted tree. Streaming the same pinned source and manifest to the container's own filesystem completed the check. The replacement and verification receipt are stored outside Git, with manifest SHA-256 `ccf65c7841bd80920dab427cdc7292994c2827c226a767e4d2a83dc71a9f269e`. The Woodbound checkout retains the original commit and its unfinished changes.
- Checked five locally cached Windows build identities against `550d8563ae634a231e1dae695e7b8152fb906e91`. Each identifies a different source commit. The current P07 validator also rejected the separate `p07-host-plus-four` Player because its required build report was missing. The latest lookup of [run 48877738115](https://github.com/Harfusha/woodtycoon/actions/runs/48877738115) still returned two failed jobs and zero artifacts. An interactive acceptance run remains open for a Player built from the current source.

## MutaUI Linux package replacement — 12 Dec 2026

- Independently verified the DEB and AppImage SHA-256 values for the existing MutaUI packages from `49de3838d8b0e9184c7fc077f45f093e996b248e` and `f48b5ef9bb9a4010ab0e936845eb20a831cd22f5`. An isolated, network-disabled Ubuntu 24.04 container installed the earlier DEB and replaced it with the later build of package version `9.8.0`. After each install, all 339 regular files and 18 symbolic links matched the package, and the packaged Qt self-test passed as an unprivileged user. The container used a dedicated self-test path and included the package's documentation in its `dpkg` checks.
- The earlier AppImage created the Nautilus, Dolphin and Nemo actions with a v4 ownership manifest. Replacing it at the same path with the later AppImage preserved all three action hashes and the manifest. The later AppImage passed its unprivileged extraction-mode self-test, then removed all three managed actions and the manifest. DEB purge removed the installed launcher and payload. The user profile marker survived both operations. Native Windows installer acceptance remains open.

## Verification of the expanded journal — 12 Dec 2026

- The journal on `13c32b74f71e12d78f7b8739d4640112e656a6d4` has 87 entries, including four new entries in both Czech and English. The public content audit, 212 standalone checks and rendering of 214 pages passed. Chromium, Firefox and WebKit verified the new journal links and their language targets with JavaScript disabled at 320 and 1426 px.
- PHPUnit on PHP 8.5.13 passed all 265 tests and 2,192 assertions without skips. A fresh MySQL 8.4 test schema ran all seven migrations. The journal SHA-256 for this run is `ff9fbdf072cca882a4d663dae8d4aa8f89ee18a4f45ec7e3e1cc5ab94936ef44`.
- The same commit passed the full local HTTP smoke for 11 pages, XML, headers, denied cron access and the authenticated administrator flow. The server browser smoke passed in Chromium, Firefox and WebKit, including the rejected editor save in Chromium. These checks used PHP 8.5.6 on Windows over loopback and a fresh MySQL 8.4 schema. The PHP 8.5.13 Docker HTTP run hit a client timeout while Windows attempted IPv6 before each IPv4 connection. The test server, schema and container network were removed.
- The existing `e711a56` archive still matched its recorded SHA-256, all 1,517 files passed manifest verification again, and the HTTPS staging smoke passed. All three stylesheets linked from the live English journal matched the archive over HTTPS. The four newer entries still await approval for public manifest `6e3d03d1c7782d31deed5bdf8fa68c0afa2dd2a3f7b6152502db5b90fdaebde8`.

## MutaUI Windows source and Linux packaged GUI receipts — 12 Dec 2026

- Verified the exact Windows local-observation manifest from `1f7e81fd34c5efddc19581579c70a87e3c055790` and all five associated artifact hashes. The JUnit file records 4,074 passing tests, 86 skips and zero failures or errors. It includes a passing project Start and Terminate case with the real Mutagen binary and an isolated daemon. Manifest SHA-256 `f65fad5f8575325c64ac230e4be3274bd2a5ec137b4070bd0f05f6337e85c4d9`. Installation, update and removal in clean native Windows remain open.
- Verified all 42 files listed in the English and Czech Ubuntu AppImage receipts for `f48b5ef9bb9a4010ab0e936845eb20a831cd22f5`. The saved Mutagen snapshots in each locale show creation and termination of the exact project session while preserving the unrelated session. Both hook markers and the English transfer hashes match. The Czech run exited 0. The English run exited 1 in the final harness assertion because it used the wrong case for the JSON key `identifier`. Its saved session and file evidence passed independent readback. The manifest hashes are `f09462d78e467fca0889752a4e0a7e64256d916c376d988eeb851c9e7ee78c93` and `1ed1a39de948405ac2cbb69ac1d4dfbd7b94242428de859946b2c6dbb1a32163`.
- Verified the Fedora 45 manifest and 18 artifact hashes for Nemo, Nautilus and Dolphin on the same AppImage. All three isolated Xvfb extraction-mode runs exited 0. Manifest SHA-256 `99c04a651134e4b4a9d049783597f13174adeeb3f666a21e4e95132993b23206`. The public [MutaUI master](https://github.com/Harfusha/MutaUI/tree/master) was still `697e228`. GitHub returned zero push workflow runs for Windows source pin `1f7e81f` and zero manual workflow runs for package pin `f48b5ef`.

## MutaUI WSLg AppImage mount and Fontconfig — 12 Dec 2026

- Verified the WSL2/WSLg receipt and all 19 referenced file hashes for AppImage `f48b5ef9bb9a4010ab0e936845eb20a831cd22f5`. As UID 65534, Ubuntu 24.04 and Fedora 45 both ran the payload from a read-only FUSE mount and released the mount after a passing self-test. The extracted payload with the host Fontconfig configuration passed on both distributions. Fedora reported 45 Fontconfig warnings with the bundled library and zero with the host library. Manifest SHA-256 `474fe0e9dd8c7d3538dd817fa676aea84c2dd370f1cb35b2ad7f2cd92e605fcf`. The WSLg host evidence covers the older AppImage and its isolated Fontconfig probe.
- The MutaUI owner rebuilt the AppImage and DEB at `46b2dad248158824d7beb57fbc3c89cb0325ff55` with the verified `f48b5ef` application bundle. Verified both actual package hashes, the 20 files in the build receipt and all 36 files in the six Ubuntu and Fedora menu receipts. The AppImage SHA-256 is `eba69578d804844d2d4c5e0f725186be374351ec972b3c2070400b3328988278` and the DEB SHA-256 is `b9c28530cadfa0a787dc22b090b6ab107cef97e54d83a34b3454cfbb80d8e717`. The new Fedora loader trace identifies the distribution Fontconfig library. Direct WSLg replays on Fedora and Ubuntu rendered the UI, passed the project hook consent check with zero Fontconfig warnings and released their FUSE mounts. Fedora WSL reported that the `nobody` systemd user session could not start. Both isolated app tests exited 0. Directly installed Linux still needs clean-user desktop and FUSE checks. GitHub returned zero push workflow runs for `46b2dad`.
- Independent SquashFS and DEB content inspection found no bundled Fontconfig in either rebuilt package. The DEB declares `libfontconfig1`. The executable inside both the original and rebuilt AppImages has the same SHA-256 as the Linux bundle recorded by the rebuild. The original AppImage's Fontconfig file also matches the recorded bundle hash. Both rebuilt packages retain their launcher and legal files.
