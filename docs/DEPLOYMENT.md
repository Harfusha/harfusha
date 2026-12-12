# Deploying to staging

Harfusha has one hosted target and no host CLI. Build the package with [the release command](RELEASE.md), then upload and extract it using the hosting file manager or FTP client.

## Host setup

Place the application, `vendor/`, `.env`, `tmp/` and `logs/` outside the public document root. Publish only `webroot/` as the document root. Keep the complete `webroot/assets/` tree and `.htaccess` files. Set the private `.env` to `APP_ENV=production`, `DEBUG=false`, the canonical HTTPS `APP_URL`, a random `SECURITY_SALT`, an admin password hash and database settings. Never put `.env` or credentials in Git or the public directory.

For MySQL over TCP, configure a trusted CA and keep certificate/hostname verification enabled. This host has no MySQL CA. When PHP and MySQL share the host, use its local socket:

```dotenv
DB_TRANSPORT=unix_socket
DB_HOST=localhost
DB_SOCKET=/absolute/path/to/mysql.sock
```

## Update

Upload the ZIP and extract it into the application directory. Preserve `.env`; a clean application reinstall and loss of staging database content are acceptable for this personal-use app. There is no required backup, rollback copy, CI run, application test suite, content receipt or archive hash receipt.

If useful, check the public page over HTTPS:

```sh
python scripts/staging-smoke.py --base-url https://adam-halfar.cz
```

The hosting account has no CLI. A web request confirms the page response; it does not identify the PHP-FPM process or version. Do not record a check that was not run.
