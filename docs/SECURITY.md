# Security, privacy and source provenance

This document describes the controls present in the source. [Deployment](DEPLOYMENT.md) covers the host configuration they depend on; [testing](TESTING.md) lists the checks. Test results belong to the revision and environment in which they were obtained.

## Public content

Reviewed project records, diagrams, journal entries and evidence come from [`data/`](../data/). Some describe private projects. Empty source links do not make the remaining descriptions or screenshots private: everything rendered on a public page is a publication decision.

`PublicContentValidator` validates the curated records, including links and bounded text. The topology is an abstract reviewed graph; it has no live connection to home infrastructure. Keep internal addresses, credentials, administrative endpoints and personal records out of public datasets/assets.

Published evidence claims are filtered by `publication.state`. An evidence item's `visibility` label is metadata, not an access-control filter; treat all fields included in a published claim as public. `approved_content_hash` on a claim is also metadata, not a runtime hash check.

The automated privacy scanner is a heuristic. The production release process also requires a [content review receipt](CONTENT-APPROVAL.md) covering public JSON, templates, bundled assets and documentation screenshots. The receipt is a local review record, not a digital signature or a substitute for inspecting the material.

## GitHub boundary

`GithubSyncService` calls GitHub's **public, unauthenticated API**. Requests have no authorization token, disable redirects and use a fixed API origin. Owned repository records must be public and canonical; authored contributions to the owner's repositories are excluded from the external contribution list. Complete validated results replace the caches in one transaction.

Cache readers require a completed sync receipt before exposing database GitHub records. With no completed import, the reviewed static contribution selection can be used; unreadable provenance/cache data fails closed. A successful empty contribution snapshot is distinct from no import and does not resurrect historical entries. See [import integrity](GITHUB-IMPORT-INTEGRITY.md) for the precise boundaries and page budgets.

A cached public record is not withdrawn instantly when upstream visibility changes. Dynamic imports expire from public output after `PUBLIC_GITHUB_TTL_HOURS` (default 720 hours), independently of the 48-hour stale/readiness threshold. Mutable public HTML, API responses and RSS use `Cache-Control: no-store`; this reduces shared-cache persistence but does not make the local GitHub cache live.

## Origin, proxies and browser policy

- `DeploymentPolicy` requires an explicit environment. Production requires PHP 8.5.12+ within the 8.5 branch, disabled debug, a bare HTTPS origin and a non-repeated 64–128 character hexadecimal salt.
- `HostGuardMiddleware` checks host and port against `APP_URL`, rejects unexpected hosts, and redirects the configured www alias and HTTP requests to the canonical origin.
- Forwarded protocol/client headers are trusted only when the direct peer matches an exact IP in `TRUSTED_PROXY_IPS`; the default allowlist is empty. This is implemented by `TrustedProxy`, not arbitrary header trust.
- `SecurityHeadersMiddleware` sets CSP, frame, referrer, permissions, MIME and same-origin resource policies, plus HSTS for a configured HTTPS origin. Admin/cron responses are non-cacheable and non-indexable. `webroot/.htaccess` applies the shared static-file headers; host rewrites still need independent verification.
- PHP's development router serves an allowlisted set of static formats and routes hidden/source paths to the application. It does not replace Apache document-root/access rules.

## Authentication and editorial writes

Admin authentication uses `password_hash()`/`password_verify()` against `ADMIN_PASSWORD_HASH` in private configuration. Login renews the session; logout destroys it. The session cookie is HttpOnly, SameSite Strict, and Secure for an HTTPS origin. Authenticated sessions have a one-hour idle limit, an eight-hour absolute limit and a mandatory credential digest that invalidates established sessions after a password-hash change or removal. Sessions with missing or invalid timestamps or credential metadata must authenticate again. Editorial updates require a current revision token and serialize reads and writes with a database-scoped advisory lock.

`POST /admin/login` reserves a login attempt before checking credentials, using the [bounded file-backed limiter](AUTH-THROTTLE.md). Successful login clears its counter before creating the session. Failed reset returns 503. Limiter identities use HMAC-SHA-256 keyed with the configured `SECURITY_SALT` in the controller.

The CSRF middleware wrapper runs for `/admin` and `/admin/*`; public read-only pages do not get unnecessary CSRF cookies. Admin state changes require their configured POST routes. `POST /cron/github` is outside the admin CSRF wrapper and instead requires the independent `X-Cron-Token` secret. There is no public write API or anonymous file-upload endpoint.

`EditorialInput` rejects malformed/nested input, invalid IDs/statuses, oversized strings and invalid UTF-8 before ORM writes. Entities have explicit writable fields. Journal creation requires a draft/public choice, and public journal/feed output excludes drafts. Schema readiness is checked before writes; the write and its redacted audit receipt share a transaction.

The editor supplies revision tokens to detect stale form submissions. These checks describe the current editor flow; the educational database lab is not evidence that every depicted concurrency/idempotency mechanism is implemented in editorial persistence.

## Rendering and logs

Public text is escaped with `Html::escape`; embedded JSON uses the JSON hex-escaping flags. Editorial text is rendered as text rather than interpreted as HTML/templates. GitHub titles and descriptions must also be XML-safe for feeds. Database journal batches are validated before publication so a malformed row does not release a partial batch.

Handled administrative, public-content-read and import failures log exception classes rather than raw driver messages or submitted journal text. Editorial audit records store a content digest and metadata, not the full text. They are useful for tracing changes but are not an immutable or independently signed log.

## Release and hosting checks

The archive tools exclude private environment files, receipts, runtime caches and secret/key formats, reject unsafe ZIP entries and verify per-file hashes. Production packaging installs `--no-dev` dependencies into isolated staging and materializes fingerprinted CSS/JS assets. The pinned public Composer CA bundle is a specific verified exception to PEM exclusion.

Before deploying, verify the actual document root, HTTPS redirects, proxy trust, static assets, security headers, admin flows and database recovery in the intended environment. Browser tests over rendered fixtures cover interaction; server smoke covers CakePHP HTTP behavior; shared-host smoke covers the host it contacts. These checks establish different parts of the deployment.
