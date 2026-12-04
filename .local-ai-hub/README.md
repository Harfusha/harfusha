# Local AI Hub Project Workspace

This directory contains repository-owned project plans and task records from Local AI Hub. They preserve the context of the work that produced them; their stored statuses do not establish the state of a later commit or deployment.

- `project.json`: Shared project identity and workspace mode.
- `plans/`: Versioned `.plan.json` records for individual project goals and tasks.
- `agent-os/tasks/`: Repository-owned task records and evidence references.
- `local/`: Machine-local cache, durable intents, and runtime session bindings (ignored by Git).

For new work, use [AGENTS.md](../AGENTS.md) and the single [live project plan](../docs/PROJECT-STATUS.md). Five superseded plans were archived using the supported, revision-checked plan API; the scoped plan board returned zero items. Archival is not verification or completion, and the machine snapshots remain available by design. Four standalone Agent OS records were left unchanged: all are canonical-git projections without a session, lease, heartbeat or plan binding. Their old status is not live work. Links to retired historical Markdown can be read at the [pre-consolidation revision](https://github.com/Harfusha/harfusha/tree/8cea79505e5fcb6252f5740e26294a9af5216791/docs). Reconcile records through supported Hub lifecycle APIs only; do not edit or delete their JSON directly or mark a task complete based only on documentation.
