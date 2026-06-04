# Adding Permissions

Three locations every new permission must touch.

## 1. The catalog: `app/Support/Access.php`

Add a constant. Always use the constant in code — never the string literal.

```php
const PERMISSION_EXPORT_REPORTS = 'export reports';
```

The seeder walks every `PERMISSION_*` constant in this class and ensures a matching row in the `permissions` table, so just adding the constant is enough for it to be assignable from the UI after a re-seed.

## 2. The route

Pick the matching route group in `routes/web.php` (or add a new one) and attach the middleware:

```php
Route::middleware(['auth', 'verified', 'permission:export reports'])
    ->get('reports/export/{type}', [ReportController::class, 'export'])
    ->name('reports.export');
```

## 3. The sidebar

`components/app-sidebar.tsx` decides what menu items appear. Add a permission check and gate the nav item:

```tsx
const canExportReports =
    isAdmin || (auth.user?.permissions?.includes('export reports') ?? false);
```

## 4. Re-seed (or assign manually)

```bash
php artisan db:seed --class=PermissionSeeder
```

…or assign the new permission to roles through **Access Control** in the admin UI.

## A note on Spatie's permission cache

Spatie caches the permission list. After seeding or making bulk changes in code:

```php
app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
```

The seeder calls this automatically.

## Why this lives in code, not the UI

The "Permissions" tab of the Access Control page lets you _create_ ad-hoc permission strings, but **the constants in `Access.php` are the canonical list** — they're what the routes and the sidebar reference. Adding a permission only through the UI means it's assignable but not enforced anywhere. Always start in `Access.php`.

Next: [Adding Docs Pages](/docs/adding-docs).
