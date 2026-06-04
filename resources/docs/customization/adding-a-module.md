# Adding a Module

The kit is a "starter," not a framework — there's no module manifest or auto-discovery. To add a new module, follow the same pattern every existing module uses.

In this example we'll add an **Orders** module with index, create, edit, destroy.

## 1. Migration & model

```bash
php artisan make:model Order -m
```

Define the columns in the migration (e.g. `customer_name`, `total_cents`, `status`).

```php
// app/Models/Order.php
class Order extends Model
{
    use SoftDeletes;

    protected $fillable = ['customer_name', 'total_cents', 'status'];
}
```

Run it:

```bash
php artisan migrate
```

## 2. Permission

Add a constant in `app/Support/Access.php`:

```php
const PERMISSION_MANAGE_ORDERS = 'manage orders';
```

Seed it via the existing permission seeder (it walks the `Access::*` constants automatically).

## 3. Controller

```bash
php artisan make:controller OrderController --resource
```

Wire each method to render an Inertia page. Use the `User` and `RoleController` files as references for tone and structure.

## 4. Routes

```php
// routes/web.php
Route::middleware(['auth', 'verified', 'permission:manage orders'])
    ->resource('orders', OrderController::class)
    ->except(['show']);
```

## 5. Frontend pages

Create:

- `resources/js/pages/orders/index.tsx`
- `resources/js/pages/orders/create.tsx`
- `resources/js/pages/orders/edit.tsx`

Wrap each in `<AppLayout>`. Use existing user pages as a template.

## 6. Sidebar entry

Edit `resources/js/components/app-sidebar.tsx`:

```tsx
const canManageOrders = isAdmin
  || (auth.user?.permissions?.includes('manage orders') ?? false);

// inside mainNavItems
...(canManageOrders ? [{
    title: 'Orders',
    href: '/orders',
    icon: Package,           // import from lucide-react
}] : []),
```

## 7. Audit

Every consequential action (create, update, delete) should call:

```php
ActivityLogger::log(
    category: 'orders',
    event: 'created',
    description: "Order #{$order->id} created",
    subject: $order,
);
```

## 8. Tests

```bash
php artisan make:test OrderManagementTest --pest
```

Follow the existing `tests/Feature/*` patterns — most cover route gating + happy path.

That's the full lifecycle. The [CRUD generator on the roadmap](/docs/crud-generator) is designed to automate steps 1–6 for you.

Next: [Adding Permissions](/docs/adding-permissions).
