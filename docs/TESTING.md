# Testing

Run checks from the repository root. This guide describes the current test setup in [`ci.yml`](../.github/workflows/ci.yml), [`composer.json`](../composer.json) and the test scripts. Results belong to the commit and environment that ran them; use the [Actions history](https://github.com/Harfusha/harfusha/actions) for current CI evidence.

## Tools

- PHP 8.5 with `intl`, `mbstring`, `pdo_mysql`, `simplexml`, `openssl` and `iconv`, plus Composer 2 and the installed development dependencies. PHPUnit/PHPCS also require DOM, XMLWriter and the standard tokenizer/libxml/Phar extensions. Use PHP 8.5.12+ to match the production policy and PHPStan configuration.
- MySQL 8.4 with a separate disposable schema and an account limited to that schema for PHPUnit and real HTTP tests.
- Python 3.13 and Node.js 22 match the CI jobs.
- TypeScript 5.8.3 for strict JSDoc checking of every browser JavaScript module; Playwright 1.56.0 and Chromium, Firefox and WebKit for browser tests.

Install the committed Composer snapshot:

```sh
composer install --no-interaction --prefer-dist
composer check-platform-reqs
composer validate --strict
composer audit --locked
```

For browser tooling, use a Python environment outside the repository so its files cannot enter a source archive. These examples use Bash:

```sh
python3 -m venv ../harfusha-test-tools
. ../harfusha-test-tools/bin/activate
python -m pip install playwright==1.56.0
python -m playwright install --with-deps chromium firefox webkit
npm install --no-save --ignore-scripts --no-package-lock typescript@5.8.3
```

On Windows, activate the environment through its `Scripts/Activate.ps1` and set process environment variables in PowerShell. The checked-in CI and the command blocks below use Bash syntax.

## Checks that do not need MySQL

```sh
composer syntax
composer standalone
composer stan
composer cs-check
python3 scripts/audit-public.py
python3 -m unittest discover -s tests/Python -v
python3 scripts/audit-rendered.py
for asset in webroot/assets/js/*.js; do node --check "$asset"; done
node --test tests/Client/*.test.cjs
npx --no-install tsc --noEmit --allowJs --checkJs --strict --target ES2022 --lib ES2022,DOM,DOM.Iterable webroot/assets/js/*.js
```

`tests/standalone.php` uses its own application autoloader and checks domain rules, content and selected templates without booting CakePHP. `audit-rendered.py` invokes the offline PHP renderer and checks the generated pages, links, fragments, RSS permalinks, metadata and assets. Neither exercises the actual HTTP middleware or MySQL.

The Node tests cover the deterministic client core, including topology dependencies and network paths. The current browser examples do not include the retired STL upload, sync-conflict or world-generation playgrounds.

PHPStan runs at `max` with CakeDC, strict rules, ShipMonk, PHPUnit and deprecation extensions. Preserve this configuration and resolve violations in their owning code; do not add a baseline to hide them.

## PHPUnit and real HTTP integration

Create a local disposable database named `harfusha_lab_ci` and a dedicated account such as `lab_ci`, with privileges only on that schema. The example below assumes they already exist. Set `DB_PASS` to that test account’s password. Stop any development server occupying port 8765 first.

[`tests/bootstrap.php`](../tests/bootstrap.php) validates the target **before loading `.env` or CakePHP**. The guard variables must be exported in the process environment. The bootstrap then configures the `test` datasource and runs the CakePHP migration test support. Tests may write, delete or replace rows and must not use development or production data.

`JournalArchiveTest` inserts 1,005 records and checks normalized SQL search, literal `!%_`, counts, and pagination. `AddJournalSearchTextMigrationTest` uses connection-local temporary tables to verify UTF-8 backfill, failure on malformed bytes, partial rerun, lock release, idempotency, and rollback without touching the shared journal table.

The CI `application` job also runs `tests/Python/backup_round_trip.py` after migrations. It inserts a uniquely named project override, a journal draft, and a published journal row with `first_published_at` into `harfusha_lab_ci`, runs `mysqldump`, restores the dump into a separately named `harfusha_recovery_ci` schema on that job's disposable MySQL service, and compares the stored values. The script requires the GitHub Actions flag, that job's MySQL service container ID, the fixed test schema confirmation, and the `lab_ci` account; it refuses to target an existing recovery schema. It drops only the schema it created in a `finally` cleanup. This verifies a real database dump/import and selected editorial data on the CI commit; it is not a production backup, restore, or deployment proof.

```sh
(
  set -e
  export APP_ENV=testing DEBUG=false APP_URL=http://localhost:8765
  export SECURITY_SALT="$(php -r 'echo bin2hex(random_bytes(32));')"
  export DB_HOST=127.0.0.1 DB_PORT=3306
  export DB_NAME=harfusha_lab_ci DB_USER=lab_ci
  export DB_PASS=your-disposable-database-password
  export LAB_TEST_DB_CONFIRM=harfusha_lab_ci
  export GITHUB_LOGIN=Harfusha

  php bin/cake.php migrations migrate
  composer quality

  export LAB_SMOKE_ADMIN_PASSWORD="$(python3 -c 'import secrets; print(secrets.token_urlsafe(36))')"
  export ADMIN_PASSWORD_HASH="$(php -r 'echo password_hash(getenv("LAB_SMOKE_ADMIN_PASSWORD"), PASSWORD_DEFAULT);')"
  php -S 127.0.0.1:8765 -t webroot webroot/index.php > tmp/http-smoke.log 2>&1 &
  lab_http_pid=$!
  trap 'kill "$lab_http_pid" 2>/dev/null || true' EXIT
  python3 scripts/http-smoke.py
  python3 tests/Browser/server_smoke.py --base-url http://localhost:8765 --browser chromium --check-editor-errors
  python3 tests/Browser/server_smoke.py --base-url http://localhost:8765 --browser firefox
  python3 tests/Browser/server_smoke.py --base-url http://localhost:8765 --browser webkit
)
```

The subshell keeps test settings and temporary admin credentials out of the next development-server session. `http-smoke.py` waits for the local server, exercises cookies, CSRF, login/logout and rejected writes, and checks public routes and API responses. Its base URL is fixed to `http://localhost:8765`. `server_smoke.py` then checks browser behavior against real server-rendered pages, including locale/filter preservation, Homelab fragments, context/CAD initial state fingerprinted asset responses, persisted/system theme and no-JavaScript public navigation. Chromium also checks a deliberately rejected editor submission without publishing its text; that probe is limited to ephemeral local credentials and testing mode.

`composer quality` expands to syntax, standalone checks, PHPStan, PHPUnit and PHPCS. Use `composer test` for the PHPUnit portion alone, with the same exported database settings. The default PHPUnit suite includes both `tests/Unit` and `tests/TestCase`; a test’s placement under `Unit` does not imply that it avoids MySQL. Skipping the normal bootstrap is not a substitute for the full suite.

The application CI job also runs `python3 tests/Browser/outage_smoke.py`. It starts CakePHP with an isolated testing environment and a reserved, non-listening local database port, then checks that Czech and English 503 recovery links return HTTP 200 and that ordinary 404 pages retain their project-catalog and home destinations. It does not start or connect to MySQL. The script refuses to run when `config/app_local.php` exists because bootstrap loads that override after the test environment.

### Database guard rules

[`TestDatabaseGuard`](../src/Security/TestDatabaseGuard.php) requires `APP_ENV=testing`, explicit host/database settings and a non-administrative database user. For local/container hosts (`localhost`, `127.0.0.1`, `::1`, `db`), the schema must satisfy its lowercase-name rule and end in `_test`, `_testing` or `_ci`, with `LAB_TEST_DB_CONFIRM` equal to `DB_NAME`.

A remote disposable schema uses the separate `LAB_TEST_DB_REMOTE_CONFIRM=DB_HOST/DB_NAME` opt-in. The release builder is stricter: it only accepts a local/container host and still requires matching `LAB_TEST_DB_CONFIRM`. These checks do not inspect MySQL grants; scope the account to the disposable schema yourself.

## Browser layout and accessibility

With Playwright and Chromium installed:

```sh
python3 tests/Browser/smoke.py
python3 scripts/audit-a11y.py
```

The offline browser suite renders the current public pages, loads local assets, and checks layout, images, keyboard interaction, filtering and illustrative labs. It uses viewports defined in the script, covering narrow mobile through desktop sizes. Optional screenshots go to an ignored directory:

```sh
python3 tests/Browser/smoke.py --screenshots --screenshot-dir tmp/browser-qa
```

`smoke.py --chromium /path/to/chromium` can select a browser executable. `audit-a11y.py` uses Playwright’s installed Chromium, while `server_smoke.py --browser` selects Chromium, Firefox or WebKit. A system-browser override for offline smoke does not replace those installations.

The accessibility audit evaluates generated pages in light and dark themes with axe-core 4.10.2. If `tmp/axe.min.js` is missing, the script downloads it. It fails on critical, serious or moderate violations; an exit code of zero is not a claim that every accessibility rule passed or that a manual screen-reader review occurred. The scripts discover generated pages at runtime, including journal articles, so use their output for actual page counts.

## What CI runs

| Job | Main checks |
| --- | --- |
| `application` | Locked Composer install and audit; PHP syntax, standalone and rendered-content checks; isolated database-outage recovery smoke; MySQL migrations and backup/restore; real HTTP/auth and server-browser smoke; PHPStan, PHPUnit and PHPCS; JS syntax and strict typing; isolated production-dependency installation |
| `static` | Node client tests, public-data audit, Python syntax/test suite, source archive creation and independent manifest verification |
| `browser-offline` | Offline DOM/layout/keyboard smoke and axe accessibility audit |

Topic branch pushes are checkpoints; use a PR to trigger the full check matrix. Pushes to `master` always verify the integrated revision. Neither event packages a deployable release. A manual workflow run calls the release builder once, which runs all of the quality gates listed in [RELEASE.md](RELEASE.md); the CI-only outage/backup tests and source archive checks still run. It does not deploy. No need to repeat the full local suite for a documentation-only change or checkpoint; report what you actually verified.

The static job creates the source ZIP with `--skip-tests` because checks run in the surrounding workflow. That flag bypasses the source builder’s test stage; it does not represent a successful standalone validation run.

## Archive and deployment checks

To build and independently verify a source archive:

```sh
python3 scripts/build-source.py --output ../harfusha-lab-source.zip
python3 scripts/verify_archive.py ../harfusha-lab-source.zip --variant source
```

The source builder runs its source/content checks by default and excludes installed dependencies. For a production archive, follow [RELEASE.md](RELEASE.md), including browser tooling, a disposable MySQL target and the reviewed-content receipt. The release builder starts its own test server, runs the release checks, then installs production Composer dependencies into a temporary staging directory.

Archive verification checks file integrity and package structure. Target-host behavior is checked separately with `scripts/staging-smoke.py`; the read-only hosted-browser smoke is also distinct from `http-smoke.py`, which performs local authenticated probes. See [deployment](DEPLOYMENT.md) for the supported hosting checks, and [operations](OPERATIONS.md) for readiness and database recovery.

## Recording results

For a change, record the commit or working-tree state, commands run, outcome and any missing environment requirement. A failed or skipped integration run must remain visible; it is not an expected success because smaller offline checks passed. Dated verification reports remain useful history, but do not establish that a later revision or the current live site has passed.
