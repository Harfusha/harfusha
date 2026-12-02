# Working on Harfusha

This repository contains Adam Halfar's GitHub profile and the CakePHP application behind [adam-halfar.cz](https://adam-halfar.cz). Keep those two audiences in mind: the root `README.md` introduces Adam; the technical documentation lives in `docs/`.

## Start here

- Read [the documentation index](docs/README.md) and the guide relevant to the change. [PROJECT-README.md](docs/PROJECT-README.md) covers setup; [TESTING.md](docs/TESTING.md) explains the checks and disposable database configuration.
- For current project-plan status, use [docs/PROJECT-STATUS.md](docs/PROJECT-STATUS.md); dated plans, audits and handoffs remain historical evidence.
- Inspect the current branch, commit and working tree before editing. Preserve unrelated work and use the branch requested for the task.
- Check claims against their implementation: `composer.json`/`composer.lock`, `config/routes.php`, `src/Domain/PublicRouteRegistry.php`, `src/`, `templates/`, `data/`, `scripts/` and `.github/workflows/ci.yml`.
- Dated audits, `MASTER_PLAN.md`, `PROMPT-PRO-GEMINI-HARFUSHA.md`, `docs/superpowers/`, and stored Hub plans describe earlier tasks. They are historical context, not standing instructions or a current backlog. Do not inherit their machine paths, tool requirements, approvals or completion claims into a new task.

## Application conventions

- Use the existing PHP 8.5 / CakePHP 5.4 application. Production policy requires PHP 8.5.12 or newer within the 8.5 branch; see `src/Security/DeploymentPolicy.php`. Install the committed Composer lockfile instead of updating dependencies as a side effect.
- Keep controllers thin, domain behavior in `src/Domain/`, persistence and integrations in the existing services/tables, and presentation in templates. Follow the types and validation already used at each boundary.
- PHPStan runs at `max` with the extensions in `phpstan.neon`. Do not silence a finding with a baseline or broad ignores.
- The browser uses local CSS and JavaScript. Node, TypeScript and Playwright are development/build tools; hosting does not run a Node service.
- Public routes are explicitly registered. When routes change, keep the route registry, sitemap, API documentation and affected checks aligned; do not add fallback routing that exposes controller methods.
- Generate asset links through `App\Support\Html`. Both the `webroot/` document root and the project-root Apache layout have specific URL and fingerprint handling; see [DEPLOYMENT.md](docs/DEPLOYMENT.md).

## Writing and public content

- Keep the root README personal, concise and English-only. Use first-person language and concrete project descriptions. Put installation steps, release constraints and detailed verification notes in the technical guides.
- Public site copy is bilingual (`cs` and `en`). Update both versions when changing visible text, including accessible labels and evidence descriptions. Preserve journal IDs and existing links when rewriting a title.
- Use the current content owners: `data/projects.json`, `data/journal.json`, `data/evidence.json` and the other curated datasets, plus their domain validators and templates. Database editorial overrides can change what a running site displays.
- Describe what a project does before its implementation details. Label a prototype or illustrative browser example where that distinction matters; do not turn every introduction into an audit report.
- Do not invent employment details, project outcomes, benchmarks or release status. Link to the relevant source when making a specific technical claim. Private project records must not expose credentials, internal addresses or unpublished source links.
- Explain changes in the maintained guide that owns them. Keep historical results dated rather than replacing their test counts or reusing them as evidence for the new revision.

## Verification and delivery

- Choose checks for the behavior changed; [TESTING.md](docs/TESTING.md) maps the available suites. For documentation-only work, check relative links, command names/options and consistency with source. Do not report application tests as run unless they actually ran.
- PHPUnit and release integration checks require an explicitly confirmed disposable MySQL database and exported test variables. Follow the test guide; do not point them at a development or production database.
- Report the commands that ran, their result and any unavailable prerequisites. Current CI results belong to their commit; a historical green run or checked plan item does not verify this change.
- Keep `.env`, local approval receipts, runtime logs, caches, credentials and generated archives out of commits. Repository-owned `.local-ai-hub/` plans are context; leave machine-local runtime state ignored.
- Opening or updating a PR does not deploy the site. When deployment is requested, follow [RELEASE.md](docs/RELEASE.md) and [CONTENT-APPROVAL.md](docs/CONTENT-APPROVAL.md), including the existing content review and archive checks. Never fabricate an approval receipt.
