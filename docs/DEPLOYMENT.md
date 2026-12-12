# Deploying to staging

Harfusha uses one hosted target: the staging site. No separate production host or host CLI exists. Build the package as described in [RELEASE.md](RELEASE.md), then deploy it through the hosting provider's existing file-manager/FTP interface.

## Package and files

The release ZIP contains the CakePHP application, production `vendor/` dependencies and fingerprinted CSS/JavaScript assets. Extract the package into the application's private directory and publish the contents of `webroot/` as the web document root. Keep `src/`, `config/`, `data/`, `templates/`, `vendor/`, `.env`, `tmp/` and `logs/` outside that document root. Preserve the packaged `.htaccess` files and the complete `webroot/assets/` tree.

The host runs PHP 8.5 with the extensions required by CakePHP and the locked dependencies, HTTPS, MySQL and writable private `tmp/`, `tmp/cache/` and `logs/` directories. Configure HTTPS and application routing in the hosting GUI. The host has no CLI; deployment does not use a shell command or public installer.

## Private configuration and database

Create `.env` in the private application directory with restricted access. Never upload or expose credentials in the public document root. Set `APP_ENV=production`, `DEBUG=false`, the canonical HTTPS `APP_URL`, a random 64–128 character hexadecimal `SECURITY_SALT`, an admin password hash and the staging database settings. Use a dedicated application database account. Keep `.env`, passwords, salts, private keys and internal addresses out of the archive and Git.

For MySQL over TCP, configure a trusted CA with `DB_TRANSPORT=tcp` and `DB_SSL_CA`; certificate and hostname verification remain required. If the provider supplies no MySQL CA and PHP and MySQL share the same trusted host, use explicit host-local socket transport instead:

```dotenv
DB_TRANSPORT=unix_socket
DB_HOST=localhost
DB_SOCKET=/absolute/path/to/mysql.sock
```

Socket mode uses local operating-system IPC, not network TCP or TLS. It requires restrictive socket permissions and does not protect a compromised host. Do not silently fall back to unverified TCP. Keep the application private configuration and `DB_SOCKET` outside `webroot/`.

## Upload and check

Use the hosting file manager or FTP client to upload the generated ZIP or its extracted contents, then extract/update the private application directory and public `webroot/` files. Set directory permissions so the web worker can read the application and write only the required private runtime directories. This is a staging update; existing staging data can be lost during a clean reinstall, which is acceptable for this personal-use app.

An optional read-only smoke can check selected public HTTPS routes after upload:

```sh
python scripts/staging-smoke.py --base-url https://adam-halfar.cz
```

When a temporary authenticated PHP-FPM check is useful, keep its output limited to safe pass/fail information and remove it afterward. The host has no CLI; do not describe an optional smoke as a completed check unless it actually ran. Tests and database backup/restore checks are opt-in when Adam asks for them.
