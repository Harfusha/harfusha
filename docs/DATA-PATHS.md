# Home-network model and data paths

The **Data paths / Cesty dat** view on `/cs/homelab` and `/en/homelab` explains how a request moves through a curated network model. The examples cover video playback, remote access, network printing and service backups. They do not read device health, capture traffic or send commands to home machines.

## Source and ownership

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

## Data contract

A flow has `id`, `title_cs`, `title_en`, `description_cs`, `description_en`, `path`, `steps_cs` and `steps_en`.

- The path contains 2–16 node IDs. Both step-label arrays have exactly **one label per path node**, not one per connecting edge.
- Every node must exist. Consecutive nodes must be connected by a dependency edge in either direction and cannot be the same node.
- A path may revisit a node later, such as returning through the router between an application host and storage.
- Required texts, IDs and list lengths are bounded. The dataset validator rejects duplicate flow IDs and invalid records; graph/path inconsistencies fail before rendering.

Dependencies and paths have different meanings. A node's `depends` list describes what must be available for it to work in the model. A flow describes a route through adjacent nodes, so it can cross an edge in either direction. Neither represents a physical cable map or firewall policy.

## Outage behavior

`affectedNodes()` marks explicitly failed nodes and all nodes that depend on them as unavailable. **Any** unavailable dependency makes a node unavailable. There is no redundant-link or alternate-route calculation.

`traceFlow()` returns each path node's availability, the first unavailable node and an overall `available` flag. The page displays the interrupted step. Multiple selected failures are supported. Reset clears failures and restores the model's baseline; it does not probe or recover equipment.

The service/dependency table comes from the same topology dataset. The surrounding service catalog includes explanatory copy about some real-world fallback arrangements, but that prose does not change the algorithm.

## Trying an example

1. Open `/en/homelab` and select **Data paths**, then **Service backup**. The example path is `pi → router → nas`.
2. Enable **Select a node to simulate an outage**, then select the NAS node. The path becomes unavailable.
3. Select **Reset** to clear the simulated failures.

The page also offers preset outage scenarios. Device controls work with a keyboard, the result uses a live status region, and a text path overview remains available without JavaScript.

## Publication boundary

Keep real host addresses, internal DNS names, VLAN IDs, credentials, management links and routing/firewall configuration out of these public datasets. The source `data/` directory is not a public download endpoint, but values embedded in the page are visible to every visitor.

[`scripts/audit-public.py`](../scripts/audit-public.py) checks selected leak patterns. It cannot decide whether a description reveals private infrastructure; review content changes as described in [CONTENT-APPROVAL.md](CONTENT-APPROVAL.md). Do not infer a reachable service or backup guarantee from a model edge.

## Relevant checks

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
