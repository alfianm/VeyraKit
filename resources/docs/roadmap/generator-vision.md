# Generator Vision

VeyraKit today is a **boilerplate** — you clone it, rename it, and extend it. The roadmap turns it into a **generator** — a tool you install once and use to scaffold full modules without writing boilerplate.

> Think of it as "Filament for Inertia React": admin scaffolding with a configurable theme system and a CRUD generator, but producing real, editable TypeScript pages instead of black-box components.

## Why a generator?

Every internal tool we ship has the same first week:

1. Build a list/table page.
2. Build a create form.
3. Build an edit form.
4. Wire up validation.
5. Add the sidebar link.
6. Add the permission to `Access.php`, the route, the seeder.
7. Add the audit log calls.

After doing this 10 times, the right move is to delete step 1–7 and replace them with one command.

## The two big pieces

The roadmap has two milestones:

### 1. Theme switcher

Pick from a palette of prebuilt themes (Neutral, Slate, Rose, Emerald, …) or define your own primary color and let the kit derive a full token set. Persists per-installation in `app_settings`. [See the plan →](/docs/theme-switcher)

### 2. CRUD generator

```bash
php artisan veyra:make Order \
  --field=customer_name:string \
  --field=total_cents:integer \
  --field=status:enum:pending,paid,shipped
```

…produces:

- The migration.
- The Eloquent model with the right casts and relationships.
- The resource controller.
- The Inertia React pages (index, create, edit).
- The form request validators.
- The sidebar entry.
- The permission constant + seeder entry.
- The activity log calls.
- A Pest feature test covering the happy paths.

You then edit any of those files like you would normally. The generator outputs **real code**, not a config object the kit interprets at runtime. [See the plan →](/docs/crud-generator)

## Non-goals

- **Visual page builder.** The kit is for developers, not non-technical admins building screens.
- **Multi-tenancy.** Possible later, not the next milestone.
- **A Filament rewrite.** Filament is great; this is a different product targeting a different stack.

## Where you can help shape this

Open an issue with the kind of module you generate most often. The CRUD generator's defaults are designed around the highest-traffic patterns, so what you build matters.
