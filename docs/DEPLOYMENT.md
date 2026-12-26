# Deploying to adam-halfar.cz

Harfusha's hosted target is [adam-halfar.cz](https://adam-halfar.cz/). The hosting account has no CLI. Build the package with [the release command](RELEASE.md), then upload and extract it through the existing FTPS route.

## Host setup

Place the application, `vendor/`, `.env`, `tmp/` and `logs/` outside the public document root. Publish only `webroot/` as the document root. Keep the complete `webroot/assets/` tree and `.htaccess` files. Set the private `.env` to `APP_ENV=production`, `DEBUG=false`, the canonical HTTPS `APP_URL`, a random `SECURITY_SALT`, an admin password hash and database settings. Never put `.env` or credentials in Git or the public directory.

For MySQL over TCP, configure a trusted CA and keep certificate/hostname verification enabled. This host has no MySQL CA. When PHP and MySQL share the host, use its local socket:

```dotenv
DB_TRANSPORT=unix_socket
DB_HOST=localhost
DB_SOCKET=/absolute/path/to/mysql.sock
```

## Update

Upload the ZIP and extract it into the application directory. Preserve `.env`, `tmp/` and `logs/`; the ZIP does not contain private configuration or runtime state. No backup, rollback copy, CI run, application test suite, content receipt or archive hash receipt is required for this personal-use app.

For an incremental FTPS update, compare the **built ZIP** with the hosted release. Git alone omits generated files. Upload new fingerprinted CSS and JavaScript files before changing the corresponding source assets or application code. Publish the matching private `config/asset-urls.generated.json` last, and retain the previous fingerprints for cached pages. The production package uses that generated routing map for immutable asset URLs; development ignores it, and older or incomplete packages fall back to current-source fingerprints. A same-size edit of a mutable CSS or JavaScript file outside the supported release workflow does not update the production routing map; build and publish the matching package instead. Open the live site in a fresh browser and check the stylesheet and script responses as well as a visible interaction such as the project stage filter.

If useful, check the hosted page over HTTPS:

```sh
curl --head --fail https://adam-halfar.cz/
```

The hosting account has no CLI. A web request confirms the page response; it does not identify the PHP-FPM process or version. Do not record a check that was not run.
