# GitHub import integrity

The portfolio imports a cached view of a configured account's public work. [`GithubSyncService`](../src/Service/GithubSyncService.php) calls GitHub's unauthenticated API; neither a personal token nor browser-side GitHub access is part of this flow.

## Running the import

```sh
php bin/cake.php github_sync
```

The command requires the configured, migrated MySQL database and writable `tmp/`. The optional authenticated `POST /cron/github` uses the same service. Neither entry point creates a schedule; see [operations](OPERATIONS.md#github-refresh).

## Validation before replacement

1. `GithubSearchPageCollector` validates sequential pages, stable `total_count`, `incomplete_results=false`, canonical issue/PR URLs, descending creation timestamps and unique records. A short page is accepted only when it completes the stated total.
2. `GithubRepositoryPageCollector` validates sequential pages of at most 100 records, rejects duplicate repository names, and requires a final short page because that endpoint has no total count.
3. `GithubSnapshot` validates author, contribution kind and merge-state consistency, then excludes work authored against the account's own repositories from the external activity list.
4. `PublicRepository` validates public visibility, owner, canonical URL, XML-safe/UTF-8 description and UTC timestamp. Forks are excluded. An unexpected private repository or an empty resulting original-repository list rejects the refresh.
5. After all remote reads and validation succeed, a MySQL transaction replaces `github_activity` and `github_public_repos`, records the successful sync, and prunes GitHub receipts to the latest 64. Other sources' sync receipts are untouched.

A nonblocking `flock()` on `tmp/github-sync.lock` rejects overlapping CLI/HTTP imports. Failures preserve the previous committed database snapshot.

## Actual page and response limits

The service requests 100 records per page and uses narrower budgets than GitHub Search's general 1,000-result ceiling:

| Query | Current budget |
| --- | --- |
| Authored PRs | 10 pages per complete search window; oversized windows split into disjoint UTC intervals |
| Authored merged PRs | Same adaptive complete-window search |
| Authored issues | Same adaptive complete-window search |
| Owned repositories | Up to 20 pages with a required short terminal page |

The contribution limits apply **before** own-repository entries are excluded. If results exceed a budget, the import fails instead of publishing a partial history. Larger histories would need an implemented partition/merge strategy; that behavior is not currently present.

Requests use a 15-second timeout and no redirects. HTTP 429 and recognized HTTP 403 rate-limit responses fail the import. Each buffered response is limited to 8 MiB before JSON decoding; this bounds decoding, not the network transfer itself.

## Publication and freshness

Cache readers require a completed sync receipt before publishing database GitHub records. Stray rows without a receipt are not a verified snapshot. An unreadable provenance query suppresses GitHub data; a successfully imported empty external contribution list does not bring back the historical static selection.

The returned `imported`, `merged` and `issues` counts describe accepted external records, not raw Search totals. Repository counts describe accepted original public repositories. Canonical UTC event dates and XML-safe titles/descriptions are validated before writing.

The separate upstream queries are not one atomic GitHub snapshot. If their results disagree, synchronization fails and can be retried later. Transient network/5xx failures receive up to two bounded retries; a 90-second/60-request budget and explicit quota failure preserve the last complete generation. A repository made private after a successful import may remain visible until a subsequent complete refresh or public-cache expiry. `PUBLIC_GITHUB_TTL_HOURS` accepts an integer from 48 to 168 and defaults to 72 hours; expired dynamic activity/repositories are suppressed, with no static fallback. The 48-hour stale/readiness threshold is separate, and expiry does not delete the database cache. This is a cache with explicit freshness checks, not instantaneous revocation or live activity streaming.

## Checks

[`tests/Unit/GithubPaginationTest.php`](../tests/Unit/GithubPaginationTest.php), snapshot/record tests and [`GithubSyncIntegrationTest`](../tests/Unit/GithubSyncIntegrationTest.php) cover pagination, provenance and replacement behavior. Integration checks use disposable MySQL with mocked CakePHP HTTP responses, including failure cases; they do not contact live GitHub. Current test results and target-host connectivity must be established separately for the revision being released.
