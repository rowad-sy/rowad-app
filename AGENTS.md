# Project instructions

## Documentation impact workflow

For every code or configuration change:

1. Inspect only the changed files; do not read the entire `docs/` tree.
2. Use `docs/docs-map.json` to identify affected documentation areas.
3. Update a mapped document or add a change fragment under `docs/changes/YYYY-MM/` using `docs/templates/change-fragment.md`.
4. If behavior did not change, use `impact: none` and record a specific reason in the fragment.
5. Run `pwsh scripts/check-docs-impact.ps1` before considering the task complete.
6. Do not rewrite historical UI phase records or review image evidence unless the task explicitly concerns them.

When adding a new product area, add its code patterns and permanent documentation paths to `docs/docs-map.json`.
