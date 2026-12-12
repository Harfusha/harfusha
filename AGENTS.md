# Harfusha

This repo serves Adam's English-only GitHub profile (`README.md`) and the bilingual CakePHP portfolio. Start from the [docs index](docs/README.md) or the [only live project plan](docs/PROJECT-STATUS.md). Update it and affected technical docs/content in the same commit; remove verified done items instead of creating parallel plans, audits or handoffs. History belongs in Git; real release evidence belongs in `RELEASE-NOTES.md`.

- Preserve existing work. Use PHP 8.5 / CakePHP 5.4 and the committed Composer lock. Keep existing architecture, routes, sitemap and cache-busted assets consistent.
- Keep public copy concise, concrete, honest and bilingual (CS/EN), including accessibility labels; keep the profile English and personal. Edit curated `data/` files or the owning implementation, preserve journal IDs, distinguish prototypes from real results, link evidence and never disclose credentials, internal addresses or unpublished private source links.
- Tests and backup/restore drills are not routine requirements. Run them only when Adam requests them. A release build needs no content receipt, archive hash manifest, backup or rollback copy.
- Keep credentials, private configuration, runtime caches and generated archives out of Git. The hosted target is [adam-halfar.cz](https://adam-halfar.cz/); build with `python scripts/build-release.py` and upload through the existing FTPS route in [release](docs/RELEASE.md) and [deployment](docs/DEPLOYMENT.md). The staging host has been removed.

## Main-branch-only workflow

Work only on the existing default branch (`master`). Do not create branches, worktrees, stashes or pull requests. Before integration, identify existing unique work, ownership, ancestry and diffs. Safely integrate verified work into `master` and remove only proven redundant, clean items after preservation. Never force-push, reset or discard active WIP; report blockers rather than losing changes.

## Repository hygiene

Keep Git source-only: do not commit generated release binaries, dependency caches, logs, coverage, test reports or local runtime state. Update `.gitignore` when adding generated paths. Preserve existing work.
