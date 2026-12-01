# Local AI Hub Project Workspace

This directory contains repository-owned project plans and task records from Local AI Hub. They preserve the context of the work that produced them; their stored statuses do not establish the state of a later commit or deployment.

- `project.json`: Shared project identity and workspace mode.
- `plans/`: Versioned `.plan.json` records for individual project goals and tasks.
- `agent-os/tasks/`: Repository-owned task records and evidence references.
- `local/`: Machine-local cache, durable intents, and runtime session bindings (ignored by Git).

For new work, start with [AGENTS.md](../AGENTS.md) and the [documentation index](../docs/README.md). Reconcile a stored plan with the current request and source before resuming it. Preserve historical results and use the available Hub tooling for plan lifecycle changes; do not mark a task complete simply because documentation was updated.
