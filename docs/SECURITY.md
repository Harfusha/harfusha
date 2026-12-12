# Security, privacy and source provenance

This document describes the controls present in the source. [Deployment](DEPLOYMENT.md) covers the host configuration they depend on; [testing](TESTING.md) lists the checks. Test results belong to the revision and environment in which they were obtained.

## Public content

Reviewed project records, diagrams, journal entries and evidence come from [`data/`](../data/). Some describe private projects. Empty source links do not make the remaining descriptions or screenshots private: everything rendered on a public page is a publication decision.

`PublicContentValidator` validates the curated records, including links and bounded text. The topology is an abstract reviewed graph; it has no live connection to home infrastructure. Keep internal addresses, credentials, administrative endpoints and personal records out of public datasets/assets.

Published evidence claims are filtered by `publication.state`. An evidence item's `visibility` label is metadata, not an access-control filter; treat all fields included in a published claim as public. `approved_content_hash` on a claim is also metadata, not a runtime hash check.

The automated privacy scanner is a heuristic, not a publication approval. Public pages expose their rendered content, so keep credentials, internal addresses, private records and unpublished private source links out of curated data and assets.

## GitHub boundary

`GithubSyncService` calls GitHub's **public, unauthenticated API**. Requests have no authorization token, disable redirects and use a fixed API origin. Owned repository records must be public and canonical; authored contributions to the owner's repositories are excluded from the external contribution list. Complete validated results replace the caches in one transaction.

Cache readers require a completed sync receipt before exposing database GitHub records. With no completed import, the reviewed static contribution selection can be used; unreadable provenance/cache data fails closed. A successful empty contribution snapshot is distinct from no import and does not resurrect historical entries. See [import integrity](OPERATIONS.md#github-import-integrity) for the precise boundaries and page budgets.

A cached public record is not withdrawn instantly when upstream visibility changes. Dynamic imports expire from public output after `PUBLIC_GITHUB_TTL_HOURS` (default 720 hours), independently of the 48-hour stale/readiness threshold. Mutable public HTML, API responses and RSS use `Cache-Control: no-store`; this reduces shared-cache persistence but does not make the local GitHub cache live.

## Origin, proxies and browser policy

- `DeploymentPolicy` requires an explicit environment. Production requires PHP 8.5.12+ within the 8.5 branch, disabled debug, a bare HTTPS origin and a non-repeated 64–128 character hexadecimal salt.
- `HostGuardMiddleware` checks host and port against `APP_URL`, rejects unexpected hosts, and redirects the configured www alias and HTTP requests to the canonical origin.
- Forwarded protocol/client headers are trusted only when the direct peer matches an exact IP in `TRUSTED_PROXY_IPS`; the default allowlist is empty. This is implemented by `TrustedProxy`, not arbitrary header trust.
- `SecurityHeadersMiddleware` sets CSP, frame, referrer, permissions, MIME and same-origin resource policies, plus HSTS for a configured HTTPS origin. Admin/cron responses are non-cacheable and non-indexable. `webroot/.htaccess` applies the shared static-file headers; host rewrites still need independent verification.
- PHP's development router serves an allowlisted set of static formats and routes hidden/source paths to the application. It does not replace Apache document-root/access rules.

## Authentication and editorial writes

Admin authentication uses `password_hash()`/`password_verify()` against `ADMIN_PASSWORD_HASH` in private configuration. Login renews the session; logout destroys it. The session cookie is HttpOnly, SameSite Strict, and Secure for an HTTPS origin. Authenticated sessions have a one-hour idle limit, an eight-hour absolute limit and a mandatory credential digest that invalidates established sessions after a password-hash change or removal. Sessions with missing or invalid timestamps or credential metadata must authenticate again. Editorial updates require a current revision token and serialize reads and writes with a database-scoped advisory lock.

`POST /admin/login` reserves a login attempt before checking credentials, using the [bounded file-backed limiter](SECURITY.md#authentication-throttling). Successful login clears its counter before creating the session. Failed reset returns 503. Limiter identities use HMAC-SHA-256 keyed with the configured `SECURITY_SALT` in the controller.

The CSRF middleware wrapper runs for `/admin` and `/admin/*`; public read-only pages do not get unnecessary CSRF cookies. Admin state changes require their configured POST routes. `POST /cron/github` is outside the admin CSRF wrapper and instead requires the independent `X-Cron-Token` secret. There is no public write API or anonymous file-upload endpoint.

`EditorialInput` rejects malformed/nested input, invalid IDs/statuses, oversized strings and invalid UTF-8 before ORM writes. Entities have explicit writable fields. Journal creation requires a draft/public choice, and public journal/feed output excludes drafts. Schema readiness is checked before writes; the write and its redacted audit receipt share a transaction.

The editor supplies revision tokens to detect stale form submissions. These checks describe the current editor flow; the educational database lab is not evidence that every depicted concurrency/idempotency mechanism is implemented in editorial persistence.

## Rendering and logs

Public text is escaped with `Html::escape`; embedded JSON uses the JSON hex-escaping flags. Editorial text is rendered as text rather than interpreted as HTML/templates. GitHub titles and descriptions must also be XML-safe for feeds. Database journal batches are validated before publication so a malformed row does not release a partial batch.

Handled administrative, public-content-read and import failures log exception classes rather than raw driver messages or submitted journal text. Editorial audit records store a content digest and metadata, not the full text. They are useful for tracing changes but are not an immutable or independently signed log.

## Release and hosting

The normal release is a package for the single staging host. The builder uses the committed Composer lock and production dependencies. Tests, exact-content approval, archive-hash receipts and backup/restore checks are not package-build prerequisites; tests and backup restore remain opt-in when Adam asks. See [release](RELEASE.md) and [deployment](DEPLOYMENT.md) for the GUI/FTP route.

Keep `.env`, database credentials, admin secrets, private keys and internal addresses outside Git and the public document root. TCP MySQL requires trusted CA verification. When the host has no CA and PHP/MySQL share a trusted host, the explicit Unix socket mode is available; it does not use network TCP or TLS.

## Authentication throttling

`POST /admin/login` reserves an attempt **before** checking the submitted password. A successful password check clears that counter before creating the admin session; a failed clear returns 503. Invalid credentials consume an attempt. Throttling or storage failure returns HTTP 429 with `Retry-After: 900`.

Source owners: [`LoginLimiter`](../src/Security/LoginLimiter.php), [`AdminController::login()`](../src/Controller/AdminController.php) and [`TrustedProxy`](../src/Security/TrustedProxy.php).

### Storage and limits

| Property | Current behavior |
| --- | --- |
| Window | At most five attempts per resolved client identity in a rolling 900-second window; success clears that identity |
| Directory | `tmp/auth/`; `tmp/auth-test/` when `APP_ENV=testing` |
| Stable files | Up to 32 `login-<n>.json` data shards and 32 separate `login-<n>.lock` files |
| Shard capacity | Up to 512 active identity digests and 256 KiB of JSON per shard |
| Identity | HMAC-SHA-256 using `SECURITY_SALT` when constructed by the controller; the class also supports unkeyed SHA-256 when no key is supplied |
| Permissions | Private directory/files; on POSIX, 0700 for the directory and 0600 for persistent files |

The persistent data bound is 8 MiB across 32 shards, excluding lock files and temporary-write overhead. A temporary `login-<n>.tmp.<random>` file is created while replacing a shard.

An exclusive lock covers reading, validation, pruning expired attempts, reserving/resetting the identity and writing. Writes go to a new private temporary file, are flushed, then renamed over the data file. Locking a separate stable file keeps concurrent writers serialized across that rename.

Missing data files represent initial empty state. Existing empty/corrupt files, invalid timestamp data, excessive size/identity counts, symlinks, unsafe permissions and I/O failures deny the attempt. The limiter does not evict active lockouts to free space: a full shard also denies unrelated new identities assigned to it.

These identifiers remain pseudonymous security state, not anonymous data. Keep them private. Rotating the HMAC key changes address digests and therefore the identity used for an existing counter.

### Reverse proxies

By default, `TrustedProxy` uses the direct transport peer and ignores `X-Forwarded-For`. Set `TRUSTED_PROXY_IPS` only for the exact IP addresses of proxies operated as part of the deployment. It is a comma-separated IP allowlist, with no CIDR or hostname support.

For a trusted direct peer, the resolver walks `X-Forwarded-For` from right to left, skips trusted proxy addresses and returns the first valid untrusted address. A malformed processed entry falls back to the direct peer. The same trust policy controls `X-Forwarded-Proto` for HTTPS handling. If the edge is not configured, users behind it may share one counter; accepting arbitrary forwarded headers would let callers choose their own counter.

### Maintenance

Keep both the JSON data and their `.lock` files intact while workers are active. Removing lock files during traffic can let processes lock different inodes. A normal failed write removes its temporary file; a process crash can leave an orphan. Inspect and remove orphan temporary files only after the relevant workers have stopped.

Older installations may contain `auth-<64-hex-digest>.json` files from the retired per-address layout. Current code does not read them. After old workers have stopped, they can be removed as a one-time cleanup without deleting current `login-*` files. Do not clear the active auth directory merely to dismiss a 429 response.

### Verification

[`tests/Unit/LoginLimiterTest.php`](../tests/Unit/LoginLimiterTest.php) and [`tests/standalone.php`](../tests/standalone.php) cover isolation, expiration, reset, malformed/corrupt storage, clock rollback and capacity limits. The standalone checks also use `pcntl_fork`, when available, to verify that 16 simultaneous attempts for one identity produce exactly five accepted reservations. Controller/security tests cover the HTTP boundary separately.

These are the available checks, not a claim that they ran for every revision. Follow [testing](TESTING.md) and record the revision/environment when reporting a result.

## Public copy

Treat every rendered page, dataset field, screenshot and bundled example as public. Some project records describe private work; omit confidential details, private source links and anything Adam does not want published. The scanner and schema validators can help find mistakes, but they do not prove content is appropriate. No approval receipt or human sign-off is required by the normal staging package workflow.
