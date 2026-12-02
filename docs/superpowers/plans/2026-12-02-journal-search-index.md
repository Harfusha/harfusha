# Journal Search Index Implementation Plan

> **For agentic workers:** Follow this plan task by task and verify each task before completion.

**Goal:** Keep SQL and JSON journal search on one versioned NFD/lowercase normalization without loading full note bodies for filtering or pagination.

**Architecture:** Add immutable `JournalSearchTextV1` normalization shared by JSON matching, SQL writes, and migration backfill. Store normalized searchable fields in `journal_entries.search_text`; SQL uses escaped binary `LIKE` for exact count and pagination. Backfill is idempotent and runs before the new application code serves writes.

**Tech Stack:** PHP 8.5, CakePHP 5.4, Phinx, MySQL 8.4, PHPUnit.

**Spec:** Approved in parent task messages dated 2026-12-02; persistent index, batch backfill, atomic write updates, SQL count/paging, UTF-8 and wildcard coverage.

## Global Constraints

- Preserve PHP NFD decomposition, removal of combining marks, then UTF-8 lowercase.
- Keep normalization version immutable; future behavior changes require a new version and backfill.
- Migration must fail on malformed rows and must not silently skip them.
- Deploy migration with old writers stopped; do not overwrite concurrent editorial changes.
- Keep SQL filtering and pagination in MySQL; fetch bodies only for the selected page.

## Tasks

- [ ] Inspect schema, migration, editorial write, readiness, and existing tests.
- [ ] Add immutable versioned normalization and tests for UTF-8, decomposition, and field joining.
- [ ] Add resumable migration/backfill, rollback, schema declaration, and migration failure/retry tests.
- [ ] Persist normalized text atomically in editorial create/update paths; test create, update, publish, and rollback behavior.
- [ ] Switch SQL search to binary escaped `LIKE` on stored normalized text; test count/page consistency, wildcards, trailing spaces, and large fixtures.
- [ ] Update deployment/readiness docs and run targeted PHPStan, PHPCS, and disposable MySQL tests.

## Review Focus

- Composed versus decomposed UTF-8 accents and case folding.
- Literal `!`, `%`, `_`, trailing spaces, and leading-wildcard substring semantics.
- Partial migration rerun, malformed legacy row, and rollback behavior.
- Concurrent writes during migration; deployment must stop old writers.
- A write failure must roll back both journal content and normalized index.
