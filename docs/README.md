# Documentation

This repository has two roles: the [root README](../README.md) is Adam's GitHub profile, and the application serves the portfolio at [adam-halfar.cz](https://adam-halfar.cz). Start here for the application documentation.

## Current guides

The single current reconciliation of project plans, specifications, audits and handoffs is [Project status](PROJECT-STATUS.md). Dated source records remain below as historical evidence; they are not parallel current backlogs.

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

## Historical records

The documents below are retained to explain earlier decisions and observations. They are not current setup instructions, a standing task assignment, or proof that the present revision is complete. An unchecked task may have been implemented later; a checked task only records its original scope and evidence. Recheck the relevant code before continuing any of these tasks.

### Audits and implementation records

- [Portfolio audit, 24 November](AUDIT-PORTFOLIA-2026-11-24.md) and [full audit](AUDIT-PORTFOLIA-KOMPLETNI-2026-11-24.md).
- [Original audit implementation matrix](REALIZACE-AUDITU-PORTFOLIA.md) and [follow-up implementation/verification ledger](IMPLEMENTATION-AND-VERIFICATION.md). Their recorded statuses refer to the revisions identified in each document.
- [Original Gemini task prompt](PROMPT-PRO-GEMINI-HARFUSHA.md). Its Windows paths, audit IDs and workflow instructions belong to that assignment. Current instructions are in [AGENTS.md](../AGENTS.md).
- [Earlier master plan and release snapshots](MASTER_PLAN.md), [17 November handoff](HANDOFF-REMAINING-WORK-2026-11-17.md), and [historical release notes](../RELEASE-NOTES.md).

The dated audit files keep their original content so the audit hashes recorded in the old prompt and implementation matrix remain meaningful.

### Research and design

- [Project research](PROJECT-RESEARCH-2026-11-16.md), [source reconciliation](PROJECT-EVIDENCE-RECONCILIATION-2026-11-16.md), [alternatives research](PROJECT-ALTERNATIVES-RESEARCH-2026-11-16.md), and [project experience specification](PROJECT-EXPERIENCE-SPEC-2026-11-16.md), all from 16 November.
- [Personal portfolio design](DESIGN-OSOBITEJSI-WEB.md) and [its implementation plan](superpowers/plans/2026-11-16-osobitejsi-web.md).
- [Engineering-depth redesign plan](superpowers/plans/2026-11-20-engineering-depth-redesign.md), [portfolio credibility design](superpowers/specs/portfolio-credibility-design.md), and [credibility plan](superpowers/plans/2026-11-20-portfolio-credibility.md).
- [30 November review design](superpowers/specs/2026-11-30-portfolio-review-fixes-design.md) and [implementation plan](superpowers/plans/2026-11-30-portfolio-review-fixes.md).
- [Repository-owned Hub workspace](../.local-ai-hub/README.md), containing task and plan records from earlier work.

### Verification snapshots

- 13 November: [initial checks](VERIFICATION-2026-11-13.md), [follow-up](VERIFICATION-CONTINUED-2026-11-13.md), [authentication](VERIFICATION-AUTH-2026-11-13.md).
- 14 November: [data paths](VERIFICATION-2026-11-14.md), [GitHub import](VERIFICATION-IMPORT-2026-11-14.md), [hardening](VERIFICATION-HARDENING-2026-11-14.md), [archive/authentication](VERIFICATION-ARCHIVE-AUTH-2026-11-14.md), and [release-hardening notes](RELEASE-HARDENING-2026-11-14.md).

For a new verification run, follow [TESTING.md](TESTING.md) and report the actual result in the PR. Keep the old receipts tied to their original dates and revisions.
