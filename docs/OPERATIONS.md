# Operating Harfusha Lab

## Liveness, configuration and readiness

| Check | What it reports |
| --- | --- |
| `GET /healthz` | Public liveness: plain `ok` and `Cache-Control: no-store`. It does not query MySQL. |
| `php scripts/preflight.php` | PHP branch/extensions, Composer files, private `.env`, production origin/secrets and writable runtime directories. |
| `php bin/cake.php lab_health` | Private database/schema, storage and GitHub-cache readiness; exits 0 only when all three are `ok`. |
| Authenticated `/admin` | The same coarse readiness information, plus editorial controls. |

Readiness requires a reachable database, representative columns for the required schema, all migration versions from the current `config/Migrations/` inventory recorded in `cake_migrations` (or `phinxlog`), writable `tmp/`, `tmp/cache/` and `logs/`, and a completed GitHub sync no older than 48 hours. The source owners are [`OperationsService`](../src/Service/OperationsService.php) and [`OperationsStatus`](../src/Domain/OperationsStatus.php).

Possible component states are `ok`, `not-configured`, `unreachable`, `schema-incomplete`, `unwritable`, `not-synced`, `invalid-timestamp`, `stale` and `unknown`. A sync time more than five minutes in the future is invalid; the small tolerated clock skew reports age zero. CLI output includes the coarse states and, when available, the GitHub age in hours, without database credentials or driver exceptions.

The public portfolio can still render reviewed static content with no configured database. Before a first sync, or more than 48 hours after a manual refresh, a nonzero readiness result is expected. Editorial writes depend on database/schema readiness; they are not disabled solely because GitHub data is stale.

Dynamic GitHub publication has a separate expiry: `PUBLIC_GITHUB_TTL_HOURS` defaults to 72 hours, accepts a decimal integer from 48 to 168, and otherwise falls back to that default. After expiry the public snapshot contains no imported activity or repositories. This does not change the 48-hour readiness threshold or erase the database cache.

## GitHub refresh

The repository has no configured periodic schedule. Run the import manually from the private application tree when a refresh is wanted:

```sh
php bin/cake.php github_sync
php bin/cake.php lab_health
```

The importer uses the unauthenticated public API, validates all responses before replacing its cache, and leaves the previous snapshot intact on failure. Success prints accepted public contribution/repository counts; failure exits nonzero and reports the exception class. See [import integrity](OPERATIONS.md#github-import-integrity) for page limits and freshness boundaries.

An optional `POST /cron/github` accepts an `X-Cron-Token` equal to a configured `CRON_SECRET` of at least 32 characters. A missing/invalid token returns 403; an import failure returns 502. The endpoint uses `no-store` and `noindex` headers. It does not create a cron job, and a token in the query string is not supported.

`scripts/run-github-sync.ps1` is a Windows helper for **https://adam-halfar.cz/cron/github**. It reads an already provisioned `%LOCALAPPDATA%/HarfushaGithubSync/token.dpapi`, decrypts it for the current Windows user and writes `last-run.json` in the same directory. It neither creates the token nor installs a scheduled task. Its token is the HTTP cron secret, not a GitHub access token.

## Diagnosing failures

| State or symptom | Check |
| --- | --- |
| `unreachable` | Private DB configuration, server reachability and account permissions. Keep production debugging disabled. |
| `schema-incomplete` | Apply pending migrations and inspect migration history; a successful `SELECT 1` is insufficient. Direct editor POSTs also reject unavailable storage. |
| `unwritable` | Directory ownership and capacity for the hosting account. Avoid recursively widening permissions. |
| `not-synced` / `stale` | Last intended refresh, outbound HTTPS and rate limits. Retry after the limit clears; adding an authenticated GitHub token changes the public-data boundary. |
| `invalid-timestamp` | Host/database UTC clocks and sync timestamps. |
| HTTP 429 during login | Throttle window, shard capacity, private filesystem permissions or corrupt state; see [authentication throttling](SECURITY.md#authentication-throttling). |
| HTML loads without CSS/JS | Full packaged assets, fingerprinted files, both `.htaccess` files and the actual document-root layout. |
| Redirect loop behind a proxy | `APP_URL`, host-level TLS rewrites and the exact `TRUSTED_PROXY_IPS` allowlist. |

Application logs are private `logs/error.log` and `logs/debug.log`; handled editorial/import failures record exception classes instead of submitted content or SQL values. The PHP/host error log may contain fallback messages when application logging fails. Keep logs outside public access.

## Runtime files and maintenance

Migration 20261202000100 adds editorial revisions and journal metadata. It checks each column and index before adding it, so if MySQL applied some DDL before an error, fix the underlying cause and rerun the pending migration; do not drop the columns or restore override text manually. Existing override text is retained and marked stale until reviewed against the current curated source. Existing public notes keep their known publication date, and an already backfilled date is not overwritten on a retry. The audit lookup compares journal IDs as binary strings, so it is not affected by differing text collations.

Migration 20261202000300 adds `journal_entries.search_text`, normalized by the immutable `JournalSearchTextV1` contract. Stop old application workers and scheduled writers, then enable maintenance mode before applying it: older writers do not take the editorial advisory lock or update this field. The migration takes the same lock as the new journal create/update paths, fills null rows in batches of 200, compares source fields byte-for-byte before each update, and makes the column non-null only after verifying no rows remain. Invalid UTF-8 or a changed source row aborts without skipping it; fix the source or stop remaining writers and rerun the pending migration. Partial columns and completed rows are retained and safely resumed. After migrations, clear CakePHP metadata with `php bin/cake.php schema_cache clear` before starting workers; persisted model schemas may otherwise omit the new column. Deploy the new writers only after migration and cache clear succeed; new create and content-edit transactions store content, normalized text, and audit receipt together. Readiness reports `schema-incomplete` if the column is missing or any null row remains.

Run migrations before exposing the new application. When the configured editorial database is unavailable, project-dependent pages return HTTP 503; curated-only mode is used only when no database is configured. The former filesystem override snapshot is no longer read or written and can be removed after deploying this change.

`tmp/auth/` contains active authentication data/lock files; testing uses `tmp/auth-test/`. Do not delete these while workers are handling login requests. `tmp/github-sync.lock` serializes imports with a nonblocking file lock; an existing pathname does not by itself mean an import is still running. GitHub success receipts are retained up to the latest 64 rows for that source; this is separate from editorial audit history.

The Harfusha host has no PHP CLI and will not gain one. On 2026-12-11, the then-current preflight passed through a temporary authenticated PHP-FPM check on PHP 8.5.13; the endpoint was removed and returned 404. A later temporary PHP-FPM probe verified the local MySQL Unix socket with a read-only `SELECT 1`; it too was removed and returned 404. Current preflight checks the explicit database transport configuration: TCP requires a trusted CA and certificate/hostname verification, while host-local socket mode requires `DB_HOST=localhost` and an absolute `DB_SOCKET`. Only a successful database-backed HTTPS request after deployment proves the app uses the selected transport. Use the read-only HTTPS smoke in [deployment](DEPLOYMENT.md) for public routes; neither that smoke nor preflight proves an end-to-end backup restore. Keep any schema migration blocked until its reviewed, authenticated PHP-FPM route has been verified. A liveness response alone proves none of these conditions.

## Database backup and restore verification

[`scripts/verify-db-recovery.py`](../scripts/verify-db-recovery.py) checks a supplied SQL backup by restoring it into a new database, then checking migration history, required columns, the journal search-text backfill and selected row counts. It reports the backup size, SHA-256, file modification time and SQL import duration. The import duration is one restore measurement; it is not an end-to-end recovery time.

Run it only against a dedicated, local, disposable MySQL container. The container must be running and carry the Docker label `org.harfusha.recovery-disposable=true`; this label is an operator assertion, not isolation by itself. Use a unique container name beginning `harfusha-recovery-` and a fresh database name beginning `harfusha_recovery_`. The script requires the selected pair to be confirmed exactly and refuses an existing database; it drops the recovery database only after all checks pass. A failed or interrupted run may leave that database behind. Inspect the selected container and database before any manual cleanup or retry. Never point it at development or production MySQL.

Set these process environment variables from the approved backup location and the credentials provisioned for that disposable container; do not read credentials from the repository's `.env`:

| Variable | Value |
| --- | --- |
| `HARFUSHA_RECOVERY_BACKUP_FILE` | Path to the SQL backup being exercised. |
| `HARFUSHA_RECOVERY_ROOT_PASSWORD` | Root password for the disposable container. |
| `HARFUSHA_RECOVERY_PASSWORD` | Password for the container's `lab_ci` user. |
| `HARFUSHA_RECOVERY_CONTAINER` | Unique `harfusha-recovery-*` container name. |
| `HARFUSHA_RECOVERY_DATABASE` | Fresh `harfusha_recovery_*` database name. |
| `HARFUSHA_RECOVERY_TARGET_CONFIRM` | Exact `<container>/<database>` pair above. |

For a PowerShell run, generate a unique matching pair before provisioning the labeled container:

```powershell
$run = [guid]::NewGuid().ToString('N')
$env:HARFUSHA_RECOVERY_CONTAINER = "harfusha-recovery-$run"
$env:HARFUSHA_RECOVERY_DATABASE = "harfusha_recovery_$run"
$env:HARFUSHA_RECOVERY_TARGET_CONFIRM = "$($env:HARFUSHA_RECOVERY_CONTAINER)/$($env:HARFUSHA_RECOVERY_DATABASE)"
```

Set the backup path and both passwords using the approved operator secret injection, then invoke `python scripts/verify-db-recovery.py`. Keep the script output with the exercise record, and clear the six variables from the process afterward. The verifier establishes SQL import and schema/content checks only. An application recovery exercise must additionally start the target application, pass `php bin/cake.php lab_health`, and complete the deployment smoke and rollback checks in [deployment](DEPLOYMENT.md).

No RPO or RTO objective or result is established by this repository procedure. For each real exercise, record the incident/start time, backup identity and timestamp, latest recovered committed-data timestamp, time the application first passed readiness and smoke checks, and any rollback result. Derive RPO from the latest recovered committed data and the incident point; measure RTO end to end through application readiness. Keep synthetic rehearsal results separate from real-backup and target-host evidence. `/healthz` is liveness only; it does not query MySQL or send alerts. `lab_health` provides private readiness state but does not itself configure monitoring or notification delivery.

## GitHub import integrity

The portfolio imports a cached view of a configured account's public work. [`GithubSyncService`](../src/Service/GithubSyncService.php) calls GitHub's unauthenticated API; neither a personal token nor browser-side GitHub access is part of this flow.

### Running the import

```sh
php bin/cake.php github_sync
```

The command requires the configured, migrated MySQL database and writable `tmp/`. The optional authenticated `POST /cron/github` uses the same service. Neither entry point creates a schedule; see [operations](OPERATIONS.md#github-refresh).

### Validation before replacement

1. `GithubSearchPageCollector` validates sequential pages, stable `total_count`, `incomplete_results=false`, canonical issue/PR URLs, descending creation timestamps and unique records. A short page is accepted only when it completes the stated total.
2. `GithubRepositoryPageCollector` validates sequential pages of at most 100 records, rejects duplicate repository names, and requires a final short page because that endpoint has no total count.
3. `GithubSnapshot` validates author, contribution kind and merge-state consistency, then excludes work authored against the account's own repositories from the external activity list.
4. `PublicRepository` validates public visibility, owner, canonical URL, XML-safe/UTF-8 description and UTC timestamp. Forks are excluded. An unexpected private repository or an empty resulting original-repository list rejects the refresh.
5. After all remote reads and validation succeed, a MySQL transaction replaces `github_activity` and `github_public_repos`, records the successful sync, and prunes GitHub receipts to the latest 64. Release checks and sync completion use the same MySQL UTC clock so PHP clock drift cannot make a current release appear newer than its sync receipt. Other sources' sync receipts are untouched.

A nonblocking `flock()` on `tmp/github-sync.lock` rejects overlapping CLI/HTTP imports. Failures preserve the previous committed database snapshot.

### Actual page and response limits

The service requests 100 records per page and uses narrower budgets than GitHub Search's general 1,000-result ceiling:

| Query | Current budget |
| --- | --- |
| Authored PRs | 10 pages per complete search window; oversized windows split into disjoint UTC intervals |
| Authored merged PRs | Same adaptive complete-window search |
| Authored issues | Same adaptive complete-window search |
| Owned repositories | Up to 20 pages with a required short terminal page |

The contribution limits apply **before** own-repository entries are excluded. If results exceed a budget, the import fails instead of publishing a partial history. Larger histories would need an implemented partition/merge strategy; that behavior is not currently present.

Requests use a 15-second timeout and no redirects. HTTP 429 and recognized HTTP 403 rate-limit responses fail the import. Each buffered response is limited to 8 MiB before JSON decoding; this bounds decoding, not the network transfer itself.

### Publication and freshness

Cache readers require a completed sync receipt before publishing database GitHub records. Stray rows without a receipt are not a verified snapshot. An unreadable provenance query suppresses GitHub data; a successfully imported empty external contribution list does not bring back the historical static selection.

The returned `imported`, `merged` and `issues` counts describe accepted external records, not raw Search totals. Repository counts describe accepted original public repositories. Canonical UTC event dates and XML-safe titles/descriptions are validated before writing.

The separate upstream queries are not one atomic GitHub snapshot. If their results disagree, synchronization fails and can be retried later. Transient network/5xx failures receive up to two bounded retries; a 90-second/60-request budget and explicit quota failure preserve the last complete generation. A repository made private after a successful import may remain visible until a subsequent complete refresh or public-cache expiry. `PUBLIC_GITHUB_TTL_HOURS` accepts an integer from 48 to 168 and defaults to 72 hours; expired dynamic activity/repositories are suppressed, with no static fallback. The 48-hour stale/readiness threshold is separate, and expiry does not delete the database cache. This is a cache with explicit freshness checks, not instantaneous revocation or live activity streaming.

### Checks

[`tests/Unit/GithubPaginationTest.php`](../tests/Unit/GithubPaginationTest.php), snapshot/record tests and [`GithubSyncIntegrationTest`](../tests/Unit/GithubSyncIntegrationTest.php) cover pagination, provenance and replacement behavior. Integration checks use disposable MySQL with mocked CakePHP HTTP responses, including failure cases; they do not contact live GitHub. Current test results and target-host connectivity must be established separately for the revision being released.
