# Dashboard

The dashboard is the landing page after login. It's permission-aware: each user sees only the cards, quick actions, and stats they have permission for.

**Route:** `GET /dashboard` → `DashboardController@__invoke` → `pages/dashboard.tsx`

## Sections

| Section             | Source                                 | Hidden when                                 |
| ------------------- | -------------------------------------- | ------------------------------------------- |
| Stats grid          | `User::count()`, `Role::count()`, etc. | The user lacks the permission for that stat |
| Quick actions       | `DashboardController::quickActions()`  | The action's `can` check fails              |
| System status tiles | `AppSetting::shared()`                 | Never — always shown                        |
| Recent activity     | `ActivityLog` (latest 6)               | `view activity logs` permission missing     |

## Adding a stat

1. Add a permission check + query in `DashboardController::__invoke()`:
    ```php
    'orders' => $user?->can(Access::PERMISSION_VIEW_REPORTS)
        ? Order::query()->count()
        : null,
    ```
2. Type it in `resources/js/types/dashboard.ts`.
3. Render it in `pages/dashboard.tsx` (the existing pattern uses null checks so missing-permission stats simply don't render).

## Adding a quick action

Append to the `quickActions()` collection. The `can` key gates visibility, and the rest is rendered as a tile:

```php
[
    'can' => $user?->can(Access::PERMISSION_MANAGE_USERS),
    'title' => 'Open user list',
    'description' => 'Search, invite, archive.',
    'href' => '/users',
],
```

## System status tiles

These are deliberately not permission-gated — every admin should be able to spot a missing support email or mail sender at a glance.

Next: [User Management](/docs/users).
