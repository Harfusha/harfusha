# Optional checks

Harfusha is a personal app maintained by one owner. Tests and audits are optional troubleshooting tools; they are not part of the normal edit or release flow. Run them only when Adam requests a check or when a specific bug needs diagnosis.

The PHP suite may need development dependencies and a disposable local database. Never point it at the live site. A skipped check is simply unrun.

## Focused native acceptance of journal, sitemap and progressive labs

Only run these checks for the requested native acceptance. They do not form
a mandatory release gate. Use the committed Composer lock, PHP 8.5.12+ in
the 8.5 branch and the installed development extensions. The offline checks
do not need a database or the real site:

```powershell
php -v
composer check-platform-reqs
composer standalone
```

For the actual CakePHP/MySQL assertions, an existing, intentionally disposable
MySQL 8.4 schema and dedicated account are required. The commands below use
a loopback example; choose the **verified local test** port and dedicated
account. Obtain its password privately, never from production. Do not start
or provision a database implicitly.

```powershell
$env:APP_ENV = 'testing'
$env:DEBUG = 'false'
$env:APP_URL = 'http://127.0.0.1:8765'
$env:SECURITY_SALT = '0123456789abcdef' * 4
$env:DB_HOST = '127.0.0.1'
$env:DB_PORT = '3307'
$env:DB_NAME = 'harfusha_lab_ci'
$env:DB_USER = 'lab_ci'
$env:DB_TRANSPORT = 'tcp'
$env:DB_SOCKET = ''
$env:LAB_TEST_DB_CONFIRM = $env:DB_NAME
$env:LAB_TEST_DB_REMOTE_CONFIRM = ''
# Set DB_PASS through the existing private disposable-test environment first.
composer test -- --filter 'TestDatabaseGuardTest|JournalArchiveTest|JournalDatabaseReadTest|EditorialPersistenceTest|PagesControllerTest|PublicRoutesTest|PublicSitemapTest|JournalFilterTemplateTest|TypeSafetyProgressiveTemplateTest'
```

The test bootstrap confirms the process target, then rechecks the effective
CakePHP datasource after configuration loading and again before aliases and
migrations. A mismatch or unexpected datasource, routing option, driver,
port or socket is a hard stop, not an instruction to weaken the guard.
For TCP use an unambiguous host such as `127.0.0.1`, not `localhost`
(which can use the platform's default socket and ignore the TCP port). A
local Unix socket must be its explicitly confirmed absolute path.
`JournalArchiveTest` performs disposable synthetic inserts/deletes and checks
mixed SQL/curated pagination and recent limits 1/30/60/100.
`EditorialPersistenceTest` checks the canonical sitemap despite corrupt
unrelated editorial rows; `PublicRoutesTest` and `PagesControllerTest`
cover public sitemap, feeds and recent notes. Never point PHPUnit at an
existing content database.

For visual and ordinary JS checks, use an already installed local
Playwright/Chromium. Set a new ignored preview directory (the offline renderer
owns that directory only):

```powershell
$env:HAFRUSHA_PREVIEW_DIR = "tmp/acceptance-preview-$([Guid]::NewGuid().ToString('N'))"
python tests/Browser/smoke.py
```

This renders real templates offline, not real CakePHP HTTP or MySQL. For the
local HTTP browser check only, use the same verified disposable configuration
and unchanged environment as the successful PHPUnit bootstrap. The development
server does **not** run the test guard itself; do not start it if effective
local configuration or datasource ownership is unknown. In a separate
terminal using that same local-only setup:

```powershell
php bin/cake.php server -H 127.0.0.1 -p 8765
```

Then, in another terminal:

```powershell
python tests/Browser/server_smoke.py --base-url http://127.0.0.1:8765 --browser chromium
```

Do not substitute the hosted address and do not pass
`--check-editor-errors`. In addition to the automated scope, use the local
browser to check CS and EN project pages for Local AI Hub and Scan2CAD with
JavaScript disabled or the labs script blocked: `[data-context-fallback]`
and `[data-cad-fallback]` are readable, and the respective
`[data-context-interactive]` / `[data-cad-interactive]` remain hidden.
With scripts enabled, the interactive view becomes visible, its fallback
is hidden, and the existing scenario/stage controls work via keyboard and
click without reopening the fallback or leaving dead controls. Repeat at
390 px and desktop width. The server smoke already tests the normal
interactive scenarios, journal pagination without JS, filtering and
language changes; it does not itself establish the blocked-labs-script
fallback.

Record the actual outcomes separately: standalone/fixture tests, native
MySQL, offline browser, and local HTTP browser. No result here is evidence
of a hosted deployment.
