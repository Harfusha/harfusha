# Building and verifying a release

A source archive, a packaging candidate and a checked production release serve different purposes. Their filenames or SHA-256 manifests do not establish that a deployment has happened.

## Available builders

| Command | Output and checks |
| --- | --- |
| `python3 scripts/build-source.py --output ../harfusha-lab-source.zip` | Source without Composer `vendor/`; runs standalone, privacy, Python, rendered HTML and client checks, then verifies the archive. It is not a runnable production package. |
| `python3 scripts/build-release.py --output ../harfusha-lab-deploy.zip` | Runs the release gates below and installs production dependencies in isolated staging before packaging. Requires public-content review. |
| `python3 scripts/build-candidate.py --output ../harfusha-lab-candidate.zip` | Packaging helper using the pre-existing local Docker image `harfusha-php85-ci:20261118`. Installs production dependencies and verifies archive integrity, but does **not** run the full quality suite or require a content-approval receipt. Treat its output as a candidate for review. |

Output paths must be outside the source tree. `build-source.py --skip-tests` skips its test phase; CI uses it after running separate checks. An archive made with that switch is not proof those checks ran locally.

## Prepare a production build

Use the exact checkout and reviewed `composer.lock` intended for release. Production targets require **PHP 8.5.12+ within the 8.5 branch**; see [deployment](DEPLOYMENT.md). The builder enforces that minimum, but it does not verify the target web worker’s PHP version.

The build machine needs Composer 2, required PHP extensions, Python, Node.js, TypeScript 5.8.3, Playwright 1.56.0 with Chromium, Firefox and WebKit. Install the development Composer packages with `composer install`, then use the [isolated Python environment from TESTING.md](TESTING.md#tools) to prepare the client tools:

```sh
npm install --no-save --ignore-scripts --no-package-lock typescript@5.8.3
python -m pip install playwright==1.56.0
python -m playwright install --with-deps chromium firefox webkit
```

The accessibility script fetches axe-core 4.10.2 if `tmp/axe.min.js` is absent. Allow that build-time download or provision the same file in advance. These tools are not dependencies of the hosted application.

Configure the **process environment**, not only `.env`, for a disposable MySQL database:

```sh
export APP_ENV=testing
export DEBUG=false
export APP_URL=http://localhost:8765
export SECURITY_SALT="$(php -r 'echo bin2hex(random_bytes(32));')"
export DB_HOST=127.0.0.1
export DB_PORT=3306
export DB_NAME=harfusha_lab_ci
export DB_USER=lab_ci
export LAB_TEST_DB_CONFIRM=harfusha_lab_ci
# Set DB_PASS privately for the dedicated disposable database account.
```

Create that database/account before running the builder. The DB name must end in `_test`, `_testing` or `_ci`; confirmation must match exactly; host must be `localhost`, `127.0.0.1`, `::1` or `db`; and the user must not be empty, `root`, `admin` or `administrator`. Port 8765 must be free for the temporary HTTP server. The development Compose database is not the disposable test database.

On Windows, set `COMPOSER_PHAR` to the installed `composer.phar`; the builder invokes it through PHP. See [testing](TESTING.md) for the component checks and environment setup.

Review the public snapshot using [the content-approval workflow](SECURITY.md#reviewing-public-content-for-a-release), then run:

```sh
python3 scripts/build-release.py --output ../harfusha-lab-deploy.zip
python3 scripts/verify_archive.py ../harfusha-lab-deploy.zip --variant production
```

## What the release builder runs

[`scripts/build-release.py`](../scripts/build-release.py) performs these steps in order:

1. Check installed Composer files, PHP branch/extensions and build tools; validate Composer metadata and audit the locked dependencies.
2. Require the disposable local test database, apply its migrations and run `composer quality` (syntax, standalone checks, PHPStan, PHPUnit and PHPCS). Production worker shutdown, maintenance mode and schema-cache refresh are separate deployment steps in [DEPLOYMENT.md](DEPLOYMENT.md#initialize-or-upgrade-the-database).
3. Start a temporary CakePHP HTTP server with ephemeral admin credentials; run HTTP/session/CSRF smoke, all three server browser engines, and a local-only rejected-editor-save regression, then stop the server.
4. Run the public-data audit and Python tests; verify the content receipt; run offline HTML and accessibility audits.
5. Run syntax and strict JSDoc/TypeScript checks for every JavaScript module in `webroot/assets/js`, every client test and offline browser smoke. The TypeScript CLI runs through Node on all platforms.
6. Verify the content receipt again, copy allowlisted application files into a temporary staging directory, generate physical fingerprinted CSS/JS copies, and install Composer dependencies with `--no-dev` **in that directory**.
7. Check production platform requirements and write the ZIP with `SHA256SUMS`; the packager verifies the archive before returning its file count and SHA-256 hash.

The builder checks the review receipt twice after the initial application tests; it does not create the receipt. Neither its test database nor its ephemeral smoke credentials belong on the production host.

The archive includes the runtime application, production `vendor/`, `scripts/preflight.php`, `docs/PROJECT-README.md` and empty runtime directory placeholders. It excludes private `.env` files, `.env.example`, approval receipts, tests, Node packages and runtime caches/logs. The source checkout remains the place to read the complete operational documentation and run deployment smoke scripts.

The locked `composer/ca-bundle` public CA file is an explicit exception to the archive's PEM exclusion. `scripts/verify_archive.py` checks that exact path and pinned hash; updating that dependency also requires reviewing the verifier's expected bundle.

## CI and release evidence

[`.github/workflows/ci.yml`](../.github/workflows/ci.yml) verifies PRs and pushes to `master`; topic branch pushes can preserve unfinished checkpoints. Ordinary runs include staged production-dependency verification but never build a deployable archive.

A manual `workflow_dispatch` with the exact public-content approval input runs `build-release.py` in the application job and uploads its verified artifact. The builder already runs the full quality, client, browser, Python and packaging checks; CI does not repeat them. The unique CI-only outage, MySQL backup/restore, Python syntax and source archive checks still run. Require the complete run to succeed before treating that revision as a release candidate. This never deploys to hosting.

Record the source commit, [Actions run](https://github.com/Harfusha/harfusha/actions), archive SHA-256, content review, target-host checks and rollback point for each release. `SHA256SUMS` binds packaged files; it does not embed a CI result or prove a live rollout. Older verification documents remain evidence for their stated revision only.

## Before enabling traffic

Follow [deployment](DEPLOYMENT.md) for document-root layouts, environment settings, migrations and fingerprinted assets. Validate the archive on an isolated HTTPS staging host, run its preflight and the read-only staging smoke, inspect both language versions/themes and current interactions, and verify backup restoration. Authentication/editor tests that modify data belong in staging. For hosts without a MySQL certificate, the documented explicit Unix socket mode is allowed only when PHP and MySQL share the same trusted host boundary; never replace it with unverified network TCP. A source-only edit or successful CI run does not change hosting automatically.
