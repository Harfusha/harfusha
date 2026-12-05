# Architecture

Harfusha Lab is the CakePHP application behind Adam Halfar's Czech and English portfolio. It renders project stories, a development journal, upstream contributions and interactive examples on PHP/MySQL hosting. The repository also holds the separate [GitHub profile README](../README.md).

This page describes the checked-in implementation. Setup lives in the [technical guide](PROJECT-README.md); runtime and deployment checks live in [testing](TESTING.md), [operations](OPERATIONS.md) and [deployment](DEPLOYMENT.md).

## Request handling

Apache serves public files from `webroot/` and rewrites application requests to `webroot/index.php`. The repository also includes a root `.htaccess` for the restricted shared-host layout; see [deployment](DEPLOYMENT.md) for the supported layouts. The PHP development server has a separate static-file path in [`webroot/index.php`](../webroot/index.php), because it does not process Apache rules.

[`Application::middleware()`](../src/Application.php) installs this pipeline, in order:

1. `SecurityHeadersMiddleware` adds response headers, private caching rules for admin/cron routes and an empty response body for `HEAD`.
2. CakePHP's `ErrorHandlerMiddleware` renders application failures.
3. `HostGuardMiddleware` checks the configured origin and handles canonical host/HTTPS redirects, using the explicit trusted-proxy policy when applicable.
4. `AssetMiddleware`, `RoutingMiddleware` and `BodyParserMiddleware` handle framework assets, route selection and request bodies.
5. The CSRF wrapper protects `/admin` and `/admin/*`. Public read routes do not need a CSRF cookie; the POST-only `/cron/github` endpoint authenticates through its own secret header.

Controllers receive services through CakePHP's container. There are no fallback controller/action routes. Public HTML is rendered by Cake templates; [`Html`](../src/Support/Html.php) provides escaping, safe external URLs, JSON encoding and asset fingerprints.

## Routes and navigation

[`config/routes.php`](../config/routes.php) owns the complete HTTP route table. [`PublicRouteRegistry`](../src/Domain/PublicRouteRegistry.php) owns the localized page/action mapping and the canonical page list used by the sitemap. Avoid fixed page totals in new guides: project and journal data can change them.

| Route | Behavior |
| --- | --- |
| `/` | Redirects to `/cs/` with HTTP 302. |
| `/{lang}/` | Homepage, with `{lang}` equal to `cs` or `en`. |
| `/{lang}/{page}` | Pages: `projects`, `connections`, `decisions`, `homelab`, `maker`, `open-source`, `now`, `journal`, `about`. |
| `/{lang}/projects/{slug}` | A catalog case study. |
| `/{lang}/journal/{entryId}` | A published journal entry with a stable `entry-…` identifier. |
| `/{lang}/playground` | Existing 301 redirect to that language's `/homelab`; not indexable. |
| `/{lang}/feed.xml`, `/sitemap.xml` | RSS and multilingual sitemap. |
| `/api/v1/projects[/{slug}]`, `/api/v1/evidence` | Read-only JSON; see [API](API.md). |
| `/healthz` | Public liveness response, without database readiness details. |
| `/admin` and its POST actions | Password-protected editorial interface. |
| `/cron/github` | Authenticated POST trigger for a GitHub import. Its name does not install a scheduler. |

Public read routes accept `GET` and `HEAD`. Journal filtering and pagination run on the server, showing up to 20 entries per page, so browsing notes works without JavaScript. Sitemap paths include the route registry, project catalogue and all currently published journal entries.

[`JournalFeed::entryId()`](../src/Domain/JournalFeed.php) uses database IDs or a curated `stable_id`, with a title/date hash for records without either. Keep curated IDs stable when editing text; IDs of the form `entry-db-` followed by a positive integer are reserved for database records. Curated records cannot supply a database `id`, and validation rejects canonical IDs that collide with another record's title-hash link or the mapped merged-entry alias. The article controller resolves those historical links and permanently redirects an alias to the canonical entry URL.

## Content and storage

```mermaid
flowchart TD
    JSON["Reviewed JSON in data/"] --> Catalog["ProjectCatalog and domain values"]
    Catalog --> Content["ContentRepository"]
    DB["MySQL editorial data and GitHub cache"] --> Content
    Content --> Controllers["Pages, API and System controllers"]
    Controllers --> Output["HTML, JSON, RSS and sitemap"]
    Editor["Authenticated editor"] --> DB
    Import["Manual GitHub import"] --> DB
```

[`ProjectCatalog`](../src/Domain/ProjectCatalog.php) loads checked-in datasets. Its normal reader uses `PublicContentValidator`; project, relationship, flow and decision objects add cross-record validation. [`EvidenceRegistry`](../src/Domain/EvidenceRegistry.php) loads `evidence.json` through a separate parser.

| Data | Purpose |
| --- | --- |
| `data/projects.json` | Project stories, public/private repository links, stages and localized copy. |
| `data/connections.json`, `data/decisions.json` | Related-project edges (currently empty) and engineering decisions. The visible thematic groups on `/connections` are defined in `templates/Pages/connections.php`. |
| `data/topology.json`, `data/flows.json` | Public network dependency model and illustrative paths. |
| `data/maker.json` | Structured maker records; the current Maker page also has its own curated template copy. |
| `data/journal.json` | Checked-in journal entries. |
| `data/contributions.json` | Reviewed upstream contribution snapshot. |
| `data/evidence.json` | Claims, supporting records and publication state. |

[`ContentRepository`](../src/Service/ContentRepository.php) combines these sources with optional database content:

- Project overrides replace selected summaries, stages, problems and solutions only when their stored curated-content fingerprint matches the current source revision. Empty problem/solution text is intentional. Old or conflicting overrides remain stored but are not published until reviewed and saved again. Without a configured database, the catalog is returned directly. If a configured database read fails, project-dependent pages fail closed with HTTP 503 rather than silently re-publishing stale curated descriptions. The database is the authoritative source of editorial overrides.
- Public database journal entries are merged with static entries and sorted. `JournalReadService` ranks filtered database identifiers and reviewed static dates in SQL before fetching only visible note bodies; facet counts are aggregated in SQL. Direct database permalinks use primary-key lookup. Drafts and malformed records are excluded; degraded archive results are labeled. Database notes have optional project/source links, a change type, a monotonic revision and first-publication/creation/update timestamps. The administration history is paginated. If a database read fails, the static journal remains available.
- GitHub activity, recent repositories and provenance are read as one snapshot. Before an initial import, the reviewed static snapshot is available. A successful empty import remains empty; expired or unavailable database snapshots are not presented as fresh static activity. See [GitHub import integrity](OPERATIONS.md#github-import-integrity).

[`EditorialAuditTrail`](../src/Service/EditorialAuditTrail.php) records an entity key, action, timestamp and SHA-256 digest in the same transaction as each editorial change. It does not store another copy of the submitted text or password. Schema changes belong in [`config/Migrations/`](../config/Migrations/); the restricted-host SQL snapshot is [`db/schema.sql`](../db/schema.sql).

## Interactive examples

The examples use prepared content in the browser. They do not operate the applications they describe or contact private infrastructure.

| Example | Location | Implementation and scope |
| --- | --- | --- |
| Network dependencies and outages | `/{lang}/homelab` | `TopologyGraph`, `NetworkFlow`, `lab-core.js` and `app.js` calculate outcomes from the curated graph. There is no redundant-routing simulation or live health check. |
| PHP Request Lifecycle Lab | Harfusha Lab case study | `RequestLifecycleLab` supplies prepared HTTP scenarios to `lab_lifecycle.php`, not execution traces from this application. |
| Database Concurrency Lab | Harfusha Lab case study | `DatabaseConcurrencyLab` supplies the steps in `lab_concurrency.php`; visitors do not execute the displayed SQL. |
| Type Safety Lab | Open-source page | `lab_typesafety.php` explains the upstream TableLocator PHPDoc change; it does not run PHPStan. |
| Code-context example | Local AI Hub case study | `lab_context.php` and `app.js` show prepared lookup results from a small fixture; they do not index code, call Local AI Hub or run an AI model. |
| Mesh-to-CAD illustration | Scan2CAD case study | `lab_mesh2cad.php` and `app.js` switch prepared SVG stages; there is no browser scan upload or CAD reconstruction service. |

[`lab-core.js`](../webroot/assets/js/lab-core.js) exports only the pure `affectedNodes()` and `traceFlow()` network functions. [`app.js`](../webroot/assets/js/app.js) owns shared filtering, navigation, copy controls and theme preferences. Page-specific `homelab.js`, `labs.js` and `admin.js` are loaded only where needed; the admin editor progressively enhances form submission without losing typed values on a failed write. [`theme-init.js`](../webroot/assets/js/theme-init.js) initializes the saved theme. The network model's contract is in [Data paths](ARCHITECTURE.md#home-network-model-and-data-paths).

## Public contracts and dependencies

- The project API serializes [`PublicProjectView`](../src/Domain/PublicProjectView.php), not ORM entities. A private project's repository field is `null`; its reviewed public story can still be listed.
- The evidence API returns claims with publication state `published`. Evidence-item visibility labels are metadata, not a second access filter. Every field of a published claim must be suitable for publication; see [API](API.md) and [content approval](SECURITY.md#reviewing-public-content-for-a-release).
- [`HttpConditionalResponder`](../src/Support/HttpConditionalResponder.php) provides ETag handling for JSON, RSS and sitemap output. Editable JSON responses use `Cache-Control: no-store`.
- GitHub is contacted during an explicit import, not an ordinary page request. The importer also requests stable release metadata for reviewed public catalog repositories found in the complete public repository listing. Release identity, publication date, URL and lookup time share the atomic import generation; a confirmed missing release suppresses the historical fallback until the lookup expires. Missing or expired cache metadata falls back only to explicitly reviewed historical release information. [`GithubSyncService`](../src/Service/GithubSyncService.php) validates complete public API results before replacing the database snapshot. The repository has CLI and authenticated HTTP triggers, but no scheduled job.
- Hosting runs PHP and MySQL. Node, TypeScript, Python and Playwright are development/build/test tools; serving the site requires no Node service, browser CDN dependency or frontend bundling step.

## Keeping this description current

When a route, dataset, public response or example changes, update its owning guide and relevant test or fixture. [TESTING.md](TESTING.md) describes the available checks. Offline rendering, CI and production smoke establish different facts; historical runs do not establish the state of a later checkout or deployment.

## Home-network model and data paths

The **Data paths / Cesty dat** view on `/cs/homelab` and `/en/homelab` explains how a request moves through a curated network model. The examples cover video playback, remote access, network printing and service backups. They do not read device health, capture traffic or send commands to home machines.

### Source and ownership

| Source | Responsibility |
| --- | --- |
| [`data/topology.json`](../data/topology.json) | Public node IDs, names, roles, display positions, services and directed dependencies. |
| [`data/flows.json`](../data/flows.json) | Bilingual descriptions and the ordered nodes for each example. |
| [`TopologyGraph`](../src/Domain/TopologyGraph.php) | Validates unique nodes, existing dependencies and an acyclic graph; calculates simulated outages in PHP. |
| [`NetworkFlow`](../src/Domain/NetworkFlow.php) | Validates each path against the graph and creates a readonly domain value. |
| [`ProjectCatalog::flows()`](../src/Domain/ProjectCatalog.php) | Loads the validated datasets and constructs flow values. |
| [`templates/Pages/homelab.php`](../templates/Pages/homelab.php) | Renders the page, text fallback and embedded JSON. |
| [`lab-core.js`](../webroot/assets/js/lab-core.js) | Pure `affectedNodes()` and `traceFlow()` calculations for the browser and Node tests. |
| [`app.js`](../webroot/assets/js/app.js) | Device cards, view selection, outage controls and path-step presentation. |

The template embeds reviewed data using `Html::json()`, which escapes characters that could break out of the JSON script element. Once loaded, changing a path or outage runs locally in the browser.

### Data contract

A flow has `id`, `title_cs`, `title_en`, `description_cs`, `description_en`, `path`, `steps_cs` and `steps_en`.

- The path contains 2–16 node IDs. Both step-label arrays have exactly **one label per path node**, not one per connecting edge.
- Every node must exist. Consecutive nodes must be connected by a dependency edge in either direction and cannot be the same node.
- A path may revisit a node later, such as returning through the router between an application host and storage.
- Required texts, IDs and list lengths are bounded. The dataset validator rejects duplicate flow IDs and invalid records; graph/path inconsistencies fail before rendering.

Dependencies and paths have different meanings. A node's `depends` list describes what must be available for it to work in the model. A flow describes a route through adjacent nodes, so it can cross an edge in either direction. Neither represents a physical cable map or firewall policy.

### Outage behavior

`affectedNodes()` marks explicitly failed nodes and all nodes that depend on them as unavailable. **Any** unavailable dependency makes a node unavailable. There is no redundant-link or alternate-route calculation.

`traceFlow()` returns each path node's availability, the first unavailable node and an overall `available` flag. The page displays the interrupted step. Multiple selected failures are supported. Reset clears failures and restores the model's baseline; it does not probe or recover equipment.

The service/dependency table comes from the same topology dataset. The surrounding service catalog includes explanatory copy about some real-world fallback arrangements, but that prose does not change the algorithm.

### Trying an example

1. Open `/en/homelab` and select **Data paths**, then **Service backup**. The example path is `pi → router → nas`.
2. Enable **Select a node to simulate an outage**, then select the NAS node. The path becomes unavailable.
3. Select **Reset** to clear the simulated failures.

The page also offers preset outage scenarios. Device controls work with a keyboard, the result uses a live status region, and a text path overview remains available without JavaScript.

### Publication boundary

Keep real host addresses, internal DNS names, VLAN IDs, credentials, management links and routing/firewall configuration out of these public datasets. The source `data/` directory is not a public download endpoint, but values embedded in the page are visible to every visitor.

[`scripts/audit-public.py`](../scripts/audit-public.py) checks selected leak patterns. It cannot decide whether a description reveals private infrastructure; review content changes as described in [CONTENT-APPROVAL.md](SECURITY.md#reviewing-public-content-for-a-release). Do not infer a reachable service or backup guarantee from a model edge.

### Relevant checks

For a dataset or calculation change, run from the repository root:

```sh
php tests/standalone.php
node --test tests/Client/lab-core.test.cjs
python3 scripts/audit-public.py
```

With the tools from [TESTING.md](TESTING.md) installed, also check strict JavaScript types and browser behavior:

```sh
npx --no-install tsc --noEmit --allowJs --checkJs --strict --target ES2022 --lib ES2022,DOM webroot/assets/js/lab-core.js
python3 tests/Browser/smoke.py
```

These checks exercise the public model and interface. Runtime validation is covered separately in [TESTING.md](TESTING.md) and [RELEASE.md](RELEASE.md); portfolio checks do not verify a private machine's availability or backup recoverability.
