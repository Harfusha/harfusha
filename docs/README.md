# Documentation

This repository contains Adam's English GitHub profile and the bilingual CakePHP portfolio at [adam-halfar.cz](https://adam-halfar.cz). The hosting site is the only staging environment; there is no separate production host.

## Guides

- [Project status](PROJECT-STATUS.md) — current open work.
- [Project guide](PROJECT-README.md) and [Český rychlý start](../START-CZ.md) — run and use the app.
- [Architecture](ARCHITECTURE.md) and [API](API.md) — application structure and public endpoints.
- [Testing](TESTING.md) — optional checks when useful.
- [Release](RELEASE.md) and [deployment](DEPLOYMENT.md) — build and upload to staging.
- [Operations](OPERATIONS.md) — service health and GitHub data refresh.
- [Security](SECURITY.md) — application security and public-content basics.
- [Release notes](../RELEASE-NOTES.md) — actual release and project evidence.

## Where to change things

- Public projects, journal entries and evidence: [`data/`](../data/).
- Application code and pages: [`src/`](../src/) and [`templates/`](../templates/).
- Routes: [`config/routes.php`](../config/routes.php).
- Database migrations: [`config/Migrations/`](../config/Migrations/).
- Composer dependencies: [`composer.json`](../composer.json) and [`composer.lock`](../composer.lock).

Update a guide when a code change makes it inaccurate. Keep release notes short and record only steps that actually happened.
