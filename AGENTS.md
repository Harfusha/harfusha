# Harfusha

This repo serves Adam's English-only GitHub profile (`README.md`) and the bilingual CakePHP portfolio. Start from the [docs index](docs/README.md) or the [only live project plan](docs/PROJECT-STATUS.md). Update it and affected technical docs/content in the same commit; remove verified done items instead of creating parallel plans, audits or handoffs. History belongs in Git; real release evidence belongs in `RELEASE-NOTES.md`.

- Preserve other work. Use PHP 8.5 / CakePHP 5.4, the committed Composer lock, PHPStan max and existing architecture. Controllers orchestrate; domain, services and templates own their responsibilities. Keep explicit routes, sitemap, docs and asset fingerprinting (`App\Support\Html`) consistent. Never create broad static-analysis exclusions.
- Keep public copy concise, concrete, honest and bilingual (CS/EN), including accessibility labels; keep the profile English and personal. Edit curated `data/` files or the owning implementation, preserve journal IDs, distinguish prototypes from real results, link evidence and never disclose credentials, internal addresses or unpublished private source links.
- Tests and backup-restore checks are opt-in when Adam asks for them. Do not describe skipped checks as passed. The normal owner-controlled staging package does not require the test suite, an exact-content approval, or a backup.
- Keep local configuration, credentials, runtime state, caches and generated archives out of commits. The only hosted target is the staging host; there is no separate production host. Build and upload through the existing GUI/FTP route described in [release](docs/RELEASE.md) and [deployment](docs/DEPLOYMENT.md). A simple HTTPS/PHP-FPM smoke is optional.

## Main-branch-only workflow

Work only on the existing default branch (`master`). Do not create branches, worktrees, stashes or pull requests. Before integration, identify existing unique work, ownership, ancestry and diffs. Safely integrate verified work into `master` and remove only proven redundant, clean items after preservation. Never force-push, reset or discard active WIP; report blockers rather than losing changes.

## Repository hygiene

Keep Git source-only: do not commit build/release binaries, dependency caches, downloaded models, logs, coverage, generated test reports or backups. Keep reproducible outputs ignored or in artifact storage of their owning repository. Before every commit inspect staged paths and sizes; investigate new files over 5 MiB or cumulative binary/generated data over 10 MiB. Preserve deliberately tracked source assets, minimal fixtures and required generated source outputs; unusually large additions require explicit operator approval. Update .gitignore for new generated outputs; do not force-add them. Preserve existing work.
