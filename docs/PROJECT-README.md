# Harfusha Lab — project guide

Harfusha Lab is the CakePHP application behind [adam-halfar.cz](https://adam-halfar.cz). It brings together Adam’s projects, open-source contributions, development journal and a few interactive explanations of the work.

The repository-root [README](../README.md) is also the GitHub profile. This guide covers the application; the [documentation index](README.md) links to development, operations and historical records.

## What is in the application

- Server-rendered Czech and English pages under `/cs/` and `/en/`, with project case studies, connections between projects, architecture decisions, a maker overview and an about page.
- A development journal with search and filters, permanent article URLs and a feed for each language. `/now` shows recent journal entries and repository activity.
- Interactive examples embedded in the relevant pages: HTTP request scenarios and database concurrency in the Harfusha Lab case study, code-context fixtures in Local AI Hub, a conceptual mesh-to-CAD walkthrough in Scan2CAD, an infrastructure dependency model in Homelab and a typing example in Open Source.
- A password-protected editor for project text and journal entries, including drafts, publication controls and an editorial audit trail.
- Public JSON endpoints for projects and evidence, an importer of public GitHub data and private operational checks.

The interactive examples use prepared data. They do not run Local AI Hub, reconstruct an uploaded scan, observe this application’s live HTTP traffic or connect to the home network. The old standalone `/playground` route redirects to `/homelab`.

## Stack and requirements

| Component | Current contract |
| --- | --- |
| PHP | Use PHP 8.5.12+ within the 8.5 branch. Composer declares `^8.5`; production startup enforces the narrower range in [`DeploymentPolicy`](../src/Security/DeploymentPolicy.php). |
| Framework | CakePHP `5.4.*`, with exact dependencies recorded in [`composer.lock`](../composer.lock). |
| PHP extensions | `intl`, `mbstring`, PDO with `pdo_mysql`, `simplexml`, `json`, `openssl` and `iconv`, plus the standard extensions required by the lockfile. Development tools also need DOM and XMLWriter. `composer check-platform-reqs` checks the complete installed set. |
| Database | MySQL 8.4 is used by Compose and CI. Editorial data and GitHub snapshots use MySQL; the reviewed JSON catalogue can also render without a database. |
| Dependency installation | Composer 2; use `composer install` for the committed dependency snapshot. |
| Development checks | Python 3.13 and Node.js 22 match CI. TypeScript 5.8.3 and Playwright 1.56.0 are validation tools, not hosting services. |

Hosting runs PHP and MySQL. Templates use local CSS and vanilla JavaScript; there is no Node backend or frontend build step required to serve the site. See [architecture](ARCHITECTURE.md) for the request flow and storage boundaries.

## Run locally

### Docker Compose

Install Docker with Compose, then run from the repository root:

```sh
docker compose -f compose.dev.yml up --build
```

The app container installs Composer dependencies into the mounted checkout, runs migrations after MySQL becomes healthy and starts the PHP development server. Open [localhost:8765/cs/](http://localhost:8765/cs/) or [localhost:8765/en/](http://localhost:8765/en/).

Compose supplies development configuration and a MySQL `harfusha_lab_dev` database. Its credentials are local examples. The database persists in the `dev_mysql` volume; `docker compose -f compose.dev.yml down` stops the stack without deleting that volume. This development database is not the disposable test database used by PHPUnit.

### Native PHP and MySQL

The following shell examples use Bash. On Windows, Docker Compose is the shortest setup; native installations need the equivalent environment settings in PowerShell.

1. Install the runtime and extensions listed above. Create a local MySQL database and an application account with privileges only on that database.
2. Copy the configuration template:

   ```sh
   cp .env.example .env
   ```

3. Edit the private `.env`. The template starts in production mode, so change these values for local development and fill in your database password:

   ```dotenv
   APP_ENV=development
   DEBUG=true
   APP_URL=http://localhost:8765
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_NAME=harfusha_lab_dev
   DB_USER=lab_dev
   DB_PASS=your-local-database-password
   ```

   Generate a salt with `php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'` and put the result in `SECURITY_SALT`. Keep `.env` private. The editor needs an `ADMIN_PASSWORD_HASH`; see [environment configuration](DEPLOYMENT.md#configure-the-private-environment) for that setting, while keeping local `APP_ENV=development`.
4. Install the locked dependencies, apply migrations and start the server:

   ```sh
   composer install --no-interaction --prefer-dist
   php bin/cake.php migrations migrate
   php bin/cake.php server -p 8765
   ```

For a content-only preview, set `DB_NAME=` in the development configuration and omit migrations. Reviewed JSON content remains available; persistent editing and GitHub import require a configured, migrated database. This mode does not exercise database-backed behavior.

## Where to change things

| Task | Source |
| --- | --- |
| Project summaries, case studies and stages | [`data/projects.json`](../data/projects.json) |
| Claim sources, scope and verification details | [`data/evidence.json`](../data/evidence.json) |
| Journal articles | [`data/journal.json`](../data/journal.json), or authenticated `/admin` for database entries |
| Selected upstream contributions | [`data/contributions.json`](../data/contributions.json); database import supplies the activity snapshot after a successful sync |
| Visible project groups | [`templates/Pages/connections.php`](../templates/Pages/connections.php), using records from `data/projects.json` |
| Related-project edges and design decisions | [`data/connections.json`](../data/connections.json) (currently empty), [`data/decisions.json`](../data/decisions.json) |
| Visible Maker cards and copy | [`templates/Pages/maker.php`](../templates/Pages/maker.php); the retained [`data/maker.json`](../data/maker.json) dataset is currently empty and does not populate this page |
| Infrastructure model and example paths | [`data/topology.json`](../data/topology.json), [`data/flows.json`](../data/flows.json) |
| Page structure and copy | [`templates/`](../templates/) |
| Styles and browser interactions | [`webroot/assets/`](../webroot/assets/) |
| Routes | [`config/routes.php`](../config/routes.php), [`PublicRouteRegistry`](../src/Domain/PublicRouteRegistry.php) |
| Schema changes | [`config/Migrations/`](../config/Migrations/); apply migrations rather than importing `db/schema.sql` |

Maintain Czech and English content together. Use the existing domain validators for curated data and keep imported activity distinct from manually written project descriptions. The admin editor stores plain text, which templates escape when rendering; it is not an arbitrary HTML editor. Its project reset restores the current curated values, retains the audit trail and advances the editorial revision. As with other project edits, an outdated form receives a conflict response.

GitHub refresh is explicit: run `php bin/cake.php github_sync` against the intended application database, or call the token-protected `POST /cron/github` endpoint. The repository provides a Windows helper in `scripts/run-github-sync.ps1`, but does not install a scheduler. See [operations](OPERATIONS.md) and [import behavior](OPERATIONS.md#github-import-integrity).

## Public routes

Paths in the first three rows exist under both `/cs` and `/en`.

| Route | Purpose |
| --- | --- |
| `/`, `/projects`, `/projects/{slug}` | Homepage, project catalogue and case studies |
| `/connections`, `/decisions`, `/homelab`, `/maker`, `/open-source`, `/now`, `/about` | Thematic views, examples, recent work and profile |
| `/journal`, `/journal/{entryId}`, `/feed.xml` | Searchable journal, permanent articles and RSS |
| `/api/v1/projects`, `/api/v1/projects/{slug}`, `/api/v1/evidence` | Read-only JSON; see [API reference](API.md) |
| `/healthz` | Public liveness check; database readiness is checked separately |
| `/sitemap.xml`, `/robots.txt` | Discovery metadata; `robots.txt` is a static webroot file |

The bare root `/` redirects to the Czech homepage. Public read routes accept GET and HEAD. Admin writes and GitHub sync use explicit POST routes; there are no automatic controller fallback routes.

## Checks and releases

For a fast source/content check:

```sh
composer syntax
composer standalone
python3 scripts/audit-public.py
python3 scripts/audit-rendered.py
node --test tests/Client/*.test.cjs
```

The full suite needs Composer development dependencies, browser tools and a disposable MySQL database. Follow [testing](TESTING.md), including the environment setup before `composer test` or `composer quality`. `composer quality` runs syntax, standalone checks, PHPStan, PHPUnit and coding standards; it does not include every Python or browser check from CI.

[`ci.yml`](../.github/workflows/ci.yml) defines `application`, `static` and `browser-offline` jobs. Use the [Actions history](https://github.com/Harfusha/harfusha/actions) for the result of the commit being reviewed. Dated verification documents describe their recorded revisions, not the current branch or deployment.

For distribution, use the supported [release process](RELEASE.md): a source ZIP omits `vendor/`; a production ZIP includes production dependencies and requires the release checks and public-content review. The PR and `master` push workflow validates code without publishing a release; topic-only pushes are checkpoints. Shared-host layouts, fingerprinted assets and post-deployment checks are covered in [deployment](DEPLOYMENT.md).

## More documentation

[Documentation index](README.md) · [Czech quick start](../START-CZ.md) · [Agent instructions](../AGENTS.md) · [Architecture](ARCHITECTURE.md) · [Testing](TESTING.md) · [Operations](OPERATIONS.md) · [Security](SECURITY.md) · [Release notes](../RELEASE-NOTES.md)
