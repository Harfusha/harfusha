# Deploying Harfusha Lab

Use a production archive built from the revision you intend to publish. The builder requires a clean tracked worktree and Git, packages a pinned commit snapshot, rejects untracked or changed shippable inputs, and needs Python 3.12+ for safe archive extraction. The production PHP minimum is 8.5.12. Apache's application-root routing requires mod_rewrite; without it the root is denied. The [release guide](RELEASE.md) covers its checks and packaging; this guide covers the target host. Historical deployment notes describe their recorded revision, not the current contents of `master`.

## Runtime requirements

- **PHP 8.5.12 or newer within the 8.5 branch**, for both CLI and the web worker. `DeploymentPolicy` rejects other branches in production.
- PHP extensions `intl`, `mbstring`, `pdo`, `pdo_mysql`, `simplexml`, `json` and `openssl`; the locked runtime dependencies also require `iconv` and standard core extensions. Verify the complete installed production set with `composer check-platform-reqs --no-dev` on the build machine and check the target host matches it.
- MySQL; the checked-in CI and development Compose configuration use **MySQL 8.4**. There is no MariaDB validation job in this repository.
- HTTPS and Apache rewrite/header support, or equivalent rules maintained for the chosen server.
- Writable private `tmp/`, `tmp/cache/` and `logs/` directories.

Composer, Node.js and the browser test tools belong on the build machine. The deployed PHP application does not need a Node service or a browser CDN.

## Choose the hosting layout

### Preferred: document root is `webroot/`

Keep the application in a private directory, for example `/home/account/harfusha-lab`, and set the domain document root to its `webroot/` subdirectory. `src/`, `config/`, `data/`, `templates/`, `vendor/`, `.env`, `tmp/` and `logs/` then stay outside the HTTP document root. This matches the checked-in `config/paths.php`, `config/app.php` and `webroot/index.php` without modification.

### Fixed `public_html` with private sibling directories

If the host requires `/home/account/public_html`, place the **contents** of `webroot/` there, with `src/`, `config/`, `vendor/` and the other application directories directly beside it under `/home/account`.

This adaptation requires both paths to be updated in the deployed configuration:

- `WWW_ROOT` in `config/paths.php`: `ROOT . DS . 'public_html' . DS`.
- `App.webroot` in `config/app.php`: `public_html`.

`webroot/index.php` resolves the application root with `dirname(__DIR__)`, so this layout requires `public_html` to be a direct sibling of the application directories. A different directory structure needs a matching bootstrap/path adaptation and staging verification.

### Existing hosts using the project root

The repository also contains a root [`.htaccess`](../.htaccess) for hosts that point at the whole application directory. It forwards public requests into `webroot/`, including `/assets/`, `robots.txt` and `manifest.webmanifest`, and denies direct requests to other existing files and directories. Keep it together with [`webroot/.htaccess`](../webroot/.htaccess); this layout depends on Apache honoring those rules. Prefer the private application layout when the host supports it.

Both rewrite files contain a canonical HTTPS/non-www redirect for **adam-halfar.cz**. Adapt those domain-specific rules when using another domain, and configure its `APP_URL` consistently. PHP's built-in development server ignores `.htaccess`, so its successful smoke test does not establish that shared-host rewrites work.

### Fingerprinted assets

The release packager copies CSS and JavaScript to filenames containing their content hash, such as `app.<12-hex-digits>.css`. Those physical copies let Apache serve the URLs emitted by the templates. Upload the complete packaged `webroot/assets/` tree; copying only the source checkout can leave generated asset URLs missing. The development router has separate support for these URLs.

After upload, inspect the CSS/JS URLs referenced by the page and confirm they return the expected content type and file contents, not an HTML fallback. Preserve the packaged `.htaccess` files when uploading hidden files.

## Configure the private environment

Start from [`.env.example`](../.env.example) in the source checkout. Neither `.env` nor `.env.example` is included in the production archive. Create `.env` in the application root with restricted filesystem permissions.

| Setting | Production value |
| --- | --- |
| `APP_ENV` | `production` |
| `DEBUG` | `false` |
| `APP_URL` | The bare canonical HTTPS origin, for example `https://adam-halfar.cz`; no trailing slash, path, query, fragment or credentials |
| `SECURITY_SALT` | Random 64–128 hexadecimal characters; generate 64 with `php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'` |
| `DB_TRANSPORT` | `tcp` (default, certificate-verified) or `unix_socket` (explicit host-local IPC only) |
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` | The target database and a dedicated application account; socket mode requires `DB_HOST=localhost` |
| `DB_SSL_CA` | TCP mode only: absolute trusted MySQL CA path outside webroot and the release archive |
| `DB_SOCKET` | Socket mode only: absolute host-local MySQL Unix socket path, outside webroot |
| `ADMIN_PASSWORD_HASH` | A supported `password_hash()` result, single-quoted in `.env` so its dollar signs are preserved |
| `CRON_SECRET` | Optional independent secret of at least 32 characters for HTTP GitHub sync; leave unset/empty if unused |
| `GITHUB_LOGIN` | Public GitHub account to import; default `Harfusha` |
| `TRUSTED_PROXY_IPS` | Optional comma-separated **exact IP addresses** of trusted reverse proxies; omit for direct hosting |
| `PUBLIC_GITHUB_TTL_HOURS` | Optional dynamic GitHub publication limit in hours; an integer at least 48, default 720 (30 days) |

The sample environment includes a password-hash generation command that preserves the password's exact bytes. Production TCP mode is the default and requires `DB_SSL_CA`; CakePHP verifies the server certificate and the configured TCP hostname. If the provider offers no MySQL certificate, use `DB_TRANSPORT=unix_socket`, `DB_HOST=localhost` and an explicit absolute `DB_SOCKET`. That mode uses local operating-system IPC, not network TCP or TLS. It is safe only when the PHP worker and database server share a trusted host boundary and socket permissions restrict access; it does not protect against a compromised host or local privileged user. Socket mode rejects CA settings and remote host overrides. Both modes reject datasource `url` overrides; there is no fallback between transports. `TRUSTED_PROXY_IPS` and `PUBLIC_GITHUB_TTL_HOURS` are implemented options not listed in the sample. `TrustedProxy` reads the proxy setting. It accepts IPs, not CIDR ranges or hostnames. Only an allowlisted direct peer may supply forwarded client/protocol information; see [authentication throttling](SECURITY.md#authentication-throttling).

Keep salts and credentials separate between development, testing and production. Confirm the web worker can read `.env` and write the runtime directories without making the whole checkout world-writable.

## Initialize or upgrade the database

Back up the database before an upgrade. Stop old application workers and scheduled writers, enable maintenance mode and apply the versioned migrations from the private application directory. Clear persisted schema metadata before starting the matching new application:

```sh
php bin/cake.php migrations migrate
php bin/cake.php schema_cache clear
```

For the journal search index migration `20261202000300`, old writers lack the editorial lock and do not update the new field; use the [operations guide](OPERATIONS.md) for its recovery procedure if migration fails. Resume traffic only after successful migration, cache clear and deployment checks.

[`config/Migrations/`](../config/Migrations/) is the installation and upgrade source of truth. `db/schema.sql` is a reference snapshot; importing it does not register migration history and is not a substitute for the migration command. Readiness checks inspect required columns and migration history as well as connectivity.

The current Harfusha host has no shell or CLI and will not gain one. The 2026-12-11 staging release required no migrations because the database already had all seven. A future release requiring schema changes needs a reviewed and owner-approved temporary PHP-FPM migration route; until that route exists and is verified, keep deployment blocked. Do not request host CLI or introduce a public installer.

## Check the deployed application

When a host CLI is available, run on the configured host:

```sh
php scripts/preflight.php
php bin/cake.php lab_health
```

Preflight checks the PHP branch/extensions, installed Composer files, `.env`, production settings, admin hash and filesystem permissions. TCP mode requires a readable `DB_SSL_CA`, PDO MySQL certificate verification and a non-local TCP host. Socket mode requires `DB_HOST=localhost` plus an absolute `DB_SOCKET`, and rejects TCP/CA overrides. These are configuration checks; a separate authenticated PHP-FPM check must establish the actual selected transport and database connectivity. Preflight requires a private `.env` file even when some values come from process environment variables; it does not prove database connectivity or the web worker's PHP version.

This host has no PHP CLI and will not gain one. Do not request it. On 2026-12-11, a short-lived authenticated PHP-FPM check ran the then-current preflight on PHP 8.5.13 and passed; the check was removed and its URL returned 404. A later temporary probe confirmed PDO's explicit `unix_socket` connection and `SELECT 1` work on the host. The current source supports this explicit host-local mode without a CA; TCP still requires certificate and hostname verification. Preflight validates configuration but does not open a database connection. For every release, use only a reviewed, authenticated, short-lived FPM check with safe pass/fail output; remove it immediately and verify 404. Then verify an actual database-backed HTTPS route. Neither check proves host CLI availability or migrations.

`lab_health` also requires a complete schema and a GitHub snapshot no older than 48 hours. Before the first successful import, or when refreshes are deliberately manual, this can report `not-synced` or `stale` even while the static portfolio is available. See [operations](OPERATIONS.md) for the distinction between liveness and readiness.

From the source checkout, run the read-only HTTPS check against the staging origin:

```sh
python3 scripts/staging-smoke.py --base-url https://staging.example.com
```

It checks selected public CS/EN routes, JSON API shape/ETag presence, sitemap, RSS article permalinks, response headers, admin cache/indexing rules and denial of sensitive paths. It sends GET requests only; it does not log in, import GitHub data or edit records. After deployment, the same command can check the real HTTPS origin.

Also verify the target web PHP version/extensions, canonical HTTP/HTTPS/www redirects, generated assets, mobile/keyboard navigation, both languages and themes, and the currently available [interactive examples](PROJECT-README.md). Exercise authentication and editorial writes in the isolated staging environment. The automated checks do not establish the state of a host they have not contacted.

## GitHub refresh

The repository does **not** configure a cron schedule or scheduled GitHub Actions job. The normal manual command is:

```sh
php bin/cake.php github_sync
```

An optional authenticated `POST /cron/github` accepts `X-Cron-Token`. Installing a timer is a separate hosting decision; the endpoint's name does not mean one exists. The Windows helper `scripts/run-github-sync.ps1` calls the production endpoint with an existing DPAPI-protected token, but does not create its token or a scheduled task. See [operations](OPERATIONS.md#github-refresh) before using it.

## Rollback and backups

Retain the previous verified archive and a database backup from before schema changes. Record the release commit, archive hash, target runtime, migration state and restore point together. Replace release files atomically where the host supports it, preserving private configuration and runtime state. Database compatibility and rollback must be checked separately from swapping application files.

On FTPS-only hosting with directory rename support, upload to a sibling directory outside the served document root and verify every file against the archive. Prepare the private configuration and required runtime files before switching the directory names. Keep the previous directory available for rollback, and verify both directions over HTTPS on staging.

The repository's `scripts/verify-db-recovery.py` is a specific Docker recovery drill, not a general production restore command; follow the current [database backup and restore verification contract](OPERATIONS.md#database-backup-and-restore-verification) for disposable-container labeling, unique target names, confirmation variables and scope. It checks every migration in this checkout, critical columns and that the journal search index has no missing values. It reports restored row counts but does not compare them with source counts or verify every record. A successful restore drill does not itself switch a host to that backup.
