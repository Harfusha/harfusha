# Documentation

This repository has two roles: the [root README](../README.md) is Adam's GitHub profile, and the application serves the portfolio at [adam-halfar.cz](https://adam-halfar.cz). Start here for the application documentation.

## Current guides

The [project plan](PROJECT-STATUS.md) is the only live backlog; update it with the relevant guides in the same commit. Completed work and replaced audit/specification records remain in Git history.

| I want to… | Read |
| --- | --- |
| Run the application and understand its features | [Project guide](PROJECT-README.md) · [Český rychlý start](../START-CZ.md) |
| Make a change in the repository | [Agent and contributor instructions](../AGENTS.md) |
| Understand routes, content and application boundaries | [Architecture](ARCHITECTURE.md) |
| Use the public JSON endpoints | [API](API.md) |
| Work on the homelab's curated network paths | [Data paths](DATA-PATHS.md) |
| Run the appropriate checks | [Testing](TESTING.md) |
| Build and verify an archive | [Release process](RELEASE.md) |
| Configure Apache or shared hosting | [Deployment](DEPLOYMENT.md) |
| Check service health or refresh GitHub data | [Operations](OPERATIONS.md) · [GitHub import integrity](GITHUB-IMPORT-INTEGRITY.md) |
| Understand authentication and public-content controls | [Security](SECURITY.md) · [Login throttling](AUTH-THROTTLE.md) · [Content approval](CONTENT-APPROVAL.md) |

These guides describe the checked-in application. They do not establish what is deployed on a particular host. Use the commit's [GitHub Actions results](https://github.com/Harfusha/harfusha/actions) for CI and a deployment record for the exact archive and host.

## Where facts come from

When a guide and the implementation disagree, inspect the owner below and update the affected guide in the same change.

| Subject | Implementation or configuration |
| --- | --- |
| PHP/CakePHP dependencies and Composer commands | [`composer.json`](../composer.json), [`composer.lock`](../composer.lock) |
| Production runtime policy | [`DeploymentPolicy`](../src/Security/DeploymentPolicy.php), [`preflight.php`](../scripts/preflight.php) |
| Routes, aliases and sitemap inputs | [`config/routes.php`](../config/routes.php), [`PublicRouteRegistry`](../src/Domain/PublicRouteRegistry.php), [`PublicSitemap`](../src/Domain/PublicSitemap.php) |
| Project, journal and evidence content | [`data/`](../data/), [`ContentRepository`](../src/Service/ContentRepository.php), [`PublicContentValidator`](../src/Domain/PublicContentValidator.php) |
| Browser examples and visible controls | [`templates/`](../templates/), [`webroot/assets/js/`](../webroot/assets/js/) |
| Database changes | [`config/Migrations/`](../config/Migrations/) |
| Test configuration and CI requirements | [`composer.json`](../composer.json), [`tests/bootstrap.php`](../tests/bootstrap.php), [`ci.yml`](../.github/workflows/ci.yml) |
| Release contents and checks | [`build-release.py`](../scripts/build-release.py), [`release_package.py`](../scripts/release_package.py), [`verify_archive.py`](../scripts/verify_archive.py) |

Avoid copying live project versions, route totals or test counts into several guides. Route totals depend on the catalog and journal entries; test results belong to a dated run on a specific revision.

## Release and historical evidence

- [Release notes](../RELEASE-NOTES.md) and [release hardening](RELEASE-HARDENING-2026-11-14.md) record dated release/source verification, not current backlog or production authorization.
- Verification receipts: [initial](VERIFICATION-2026-11-13.md), [follow-up](VERIFICATION-CONTINUED-2026-11-13.md), [authentication](VERIFICATION-AUTH-2026-11-13.md), [data paths](VERIFICATION-2026-11-14.md), [GitHub import](VERIFICATION-IMPORT-2026-11-14.md), [hardening](VERIFICATION-HARDENING-2026-11-14.md), [archive/authentication](VERIFICATION-ARCHIVE-AUTH-2026-11-14.md).
- [Previous audit and plan reconciliation](https://github.com/Harfusha/harfusha/blob/8cea79505e5fcb6252f5740e26294a9af5216791/docs/PROJECT-STATUS.md), [original 247-item ledger](https://github.com/Harfusha/harfusha/blob/8cea79505e5fcb6252f5740e26294a9af5216791/docs/IMPLEMENTATION-AND-VERIFICATION.md) and [source tree](https://github.com/Harfusha/harfusha/tree/8cea79505e5fcb6252f5740e26294a9af5216791/docs) remain available at the immutable pre-consolidation commit. Do not use them as current instructions.
- [.local-ai-hub](../.local-ai-hub/README.md) preserves machine plan/task state; the project plan above is the human maintenance backlog.
