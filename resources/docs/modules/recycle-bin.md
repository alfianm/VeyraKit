# Recycle Bin

**Routes:** `recycle-bin.*` under `/recycle-bin`.
**Permission:** `manage recycle bin`.

A single page for restoring or permanently deleting soft-deleted records from across the kit. Today it covers two models:

- **Users** — soft-deleted via the Users module.
- **Media** — soft-deleted via the Media module.

## Why a separate page?

To make irreversible actions friction-ful on purpose. The list pages do soft deletes (one click). To **force delete**, you must:

1. Visit Recycle Bin (separate URL).
2. Hold the `manage recycle bin` permission (separate from the module's own permission).
3. Confirm the force delete.

This pattern means accidental data loss requires multiple intentional steps.

## Adding a model to the recycle bin

1. Add `SoftDeletes` to the model.
2. Add the soft-deleted query + restore/force-delete actions to `RecycleBinController`.
3. Add a tab/section to `pages/recycle-bin/index.tsx`.
4. Audit the actions with `ActivityLogger`.

Next: [Login Sessions](/docs/sessions).
