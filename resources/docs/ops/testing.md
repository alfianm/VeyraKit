# Testing with Pest

Pest 4 is configured out of the box. Tests live in `tests/` and use the standard `Feature/`, `Unit/` split.

## Running tests

```bash
php artisan test                # all
php artisan test --filter Order # one
composer test                   # full CI flow (lint + types + tests)
```

## Test database

`phpunit.xml` configures an in-memory SQLite test database. No migration on disk; each test class runs fresh.

## Patterns the kit uses

- **Feature tests for routes.** Each module has at least one test that boots the role/permission seeder, logs in as a user with the right permission, and asserts the page loads.
- **`RefreshDatabase` trait.** Use it on classes that touch the DB so state doesn't leak.
- **Permission helper.** Most feature tests start with `Role::create(['name' => 'admin'])` or load the seeder before asserting.

## Example

```php
it('lets an admin see the user list', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    actingAs($admin)
        ->get('/users')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('users/index'));
});

it('blocks a non-admin from the user list', function () {
    $user = User::factory()->create();

    actingAs($user)
        ->get('/users')
        ->assertForbidden();
});
```

## Frontend checks

There's no headless React test runner configured (no Vitest). Use the type checker and linter as your safety net for the frontend:

```bash
npm run types:check
npm run lint:check
```

If you want React component tests, add Vitest + React Testing Library — but the kit doesn't ship them today.

Next: [Deployment](/docs/deployment).
