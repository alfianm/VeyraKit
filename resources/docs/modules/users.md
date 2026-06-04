# User Management

**Routes:** `users.*` under `/users`.
**Permission required:** `admin` role (the `EnsureAdminUser` middleware, not just `manage users`).

## Features

- Paginated list with text search (name/email).
- Filter by role.
- Bulk archive (soft delete) selected users.
- CSV export of the current filter.
- Send invitation email (triggers password reset for first login).
- Create, edit, soft-delete individual users.
- Assign roles on create/edit.
- Recycle bin restore (separate page — see [Recycle Bin](/docs/recycle-bin)).

## Files

| Layer      | File                                               |
| ---------- | -------------------------------------------------- |
| Controller | `app/Http/Controllers/UserController.php`          |
| Routes     | `routes/web.php` (admin group)                     |
| Pages      | `resources/js/pages/users/{index,create,edit}.tsx` |
| Action     | `app/Actions/SendUserInvitation.php`               |
| Model      | `app/Models/User.php`                              |

## Soft deletes vs hard deletes

Deleting from the user list **archives** the user (`SoftDeletes` trait). Archived users:

- Can't log in.
- Don't appear in the regular `users` list.
- Show up in **Recycle Bin → Users**, where an admin with `manage recycle bin` permission can restore or permanently delete them.

This pattern is used across the kit — see [Recycle Bin](/docs/recycle-bin) for the full picture.

## Why is the route gate `admin`, not `manage users`?

Historically the kit assumed only admins manage users. If you want to delegate this to a non-admin role, switch the gate in `routes/web.php`:

```php
// from
Route::middleware(['auth', 'verified', 'admin'])->group(function () {
    Route::resource('users', UserController::class)->except(['show']);
});

// to
Route::middleware(['auth', 'verified', 'permission:manage users'])->group(function () {
    Route::resource('users', UserController::class)->except(['show']);
});
```

…and add the `manage users` permission to the appropriate role.

Next: [App Settings](/docs/app-settings).
