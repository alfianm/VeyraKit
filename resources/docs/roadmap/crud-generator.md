# CRUD Generator Plan

> Status: planned. Not yet implemented in this version of the kit.

The goal is one artisan command that produces a complete, editable CRUD module wired into every cross-cutting concern (permissions, sidebar, audit log, tests).

## The command shape

```bash
php artisan veyra:make Order \
  --field=customer_name:string \
  --field=total_cents:integer \
  --field=status:enum:pending,paid,shipped \
  --field=note:text:nullable \
  --soft-deletes \
  --permission=manage_orders \
  --search=customer_name \
  --filter=status
```

## What it generates

| File                                                | Notes                                                                             |
| --------------------------------------------------- | --------------------------------------------------------------------------------- |
| `database/migrations/...create_orders_table.php`    | Columns + indexes derived from `--field` and `--search`.                          |
| `app/Models/Order.php`                              | Fillable, casts, soft-deletes if requested.                                       |
| `app/Http/Controllers/OrderController.php`          | Resource controller, paginated index, validation.                                 |
| `app/Http/Requests/{Store,Update}OrderRequest.php`  | One file per action.                                                              |
| `routes/web.php`                                    | Appends a `Route::middleware([...])->resource(...)` block.                        |
| `resources/js/pages/orders/{index,create,edit}.tsx` | Inertia pages with the same data-table & form components every other module uses. |
| `resources/js/types/orders.ts`                      | Type matching the table shape.                                                    |
| `resources/js/components/app-sidebar.tsx`           | Adds a permission-gated nav item.                                                 |
| `app/Support/Access.php`                            | Adds the permission constant.                                                     |
| `database/seeders/PermissionSeeder.php`             | (already picks up new constants automatically).                                   |
| `tests/Feature/OrderManagementTest.php`             | Permission gating + happy path.                                                   |

## Design principles

1. **Real code, not config.** Each generated file is editable. You can delete the generator afterward and the module keeps working.
2. **Match existing patterns exactly.** A generated module should be indistinguishable from `UserController` / users pages by inspection.
3. **Idempotent edits.** Re-running the command with a new `--field` should patch the migration & TSX, not duplicate things. (Phase 2 — first version may require manual edits on second run.)
4. **No runtime layer.** The generator is build-time tooling; it doesn't add a package the runtime depends on.

## Phases

### Phase 1 — happy path

- `string`, `integer`, `text`, `boolean`, `date`, `datetime` field types.
- `nullable`, `unique` modifiers.
- `--soft-deletes`, `--search`, `--permission` options.
- Single-relation `--belongs-to=Customer` (later).
- Outputs: migration, model, controller, requests, routes, pages, types, sidebar, permission, seeder, test.

### Phase 2 — relationships

- `--belongs-to`, `--has-many`, `--belongs-to-many` flags.
- The generator updates both sides' models and the create/edit pages' selects.

### Phase 3 — niceties

- `--filter=field` adds a filter dropdown to the index page.
- `--enum=status:pending,paid,shipped` generates a PHP enum and a badge component for the table cell.
- Bulk actions (`--bulk-archive`) wired into the index page.
- Re-run patching.

## Why not Filament?

Filament is mature, polished, and the right answer for a Livewire-first PHP stack. VeyraKit targets teams that want Inertia + React + TypeScript end-to-end, and want the **output** of the generator to look like the rest of their React app, not a Filament resource definition.

## Tracking

When implementation starts, this page will turn into the actual usage doc. For now, treat it as a design sketch — feedback welcome.

Next: [Theme Switcher Plan](/docs/theme-switcher).
