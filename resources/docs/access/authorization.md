# Roles & Permissions

VeyraKit uses **Spatie Laravel Permission**. The wrapper around it is `app/Support/Access.php`, and **every permission and role in the project lives there as a constant**. If you're touching access control, that's where you start.

## The two seeded roles

| Role    | Description                                                                                                  |
| ------- | ------------------------------------------------------------------------------------------------------------ |
| `admin` | Full access. Always treated as a super-role — the sidebar derives `isAdmin` and skips per-permission checks. |
| `user`  | Regular member. Sees only the dashboard by default.                                                          |

Both are protected — they can't be renamed or deleted from the UI.

## The permission catalog

From `app/Support/Access.php`:

```php
const PERMISSION_VIEW_DASHBOARD     = 'view dashboard';
const PERMISSION_MANAGE_USERS       = 'manage users';
const PERMISSION_MANAGE_ROLES       = 'manage roles';
const PERMISSION_MANAGE_APP_SETTINGS = 'manage app settings';
const PERMISSION_VIEW_ACTIVITY_LOGS = 'view activity logs';
const PERMISSION_MANAGE_MEDIA       = 'manage media';
const PERMISSION_VIEW_SYSTEM_HEALTH = 'view system health';
const PERMISSION_MANAGE_JOBS        = 'manage jobs';
const PERMISSION_VIEW_LOGIN_HISTORY = 'view login history';
const PERMISSION_MANAGE_RECYCLE_BIN = 'manage recycle bin';
const PERMISSION_VIEW_NOTIFICATIONS = 'view notifications';
const PERMISSION_VIEW_REPORTS       = 'view reports';
```

Every constant is also seeded into the `permissions` table by the seeder, so they're available to assign through the **Roles & Permissions** admin page.

## Three places permissions are enforced

1. **Routes** — `routes/web.php` uses Spatie's `permission:...` middleware.
    ```php
    Route::middleware(['auth', 'verified', 'permission:manage roles'])->group(...)
    ```
2. **Controllers** — `$user->can(Access::PERMISSION_VIEW_ACTIVITY_LOGS)` inside a method.
3. **Sidebar** — `app-sidebar.tsx` reads `auth.user.permissions` and hides menu items the user can't reach. Bypass: admins see everything.

If you add a new permission, you'll touch all three places.

## Adding a new permission

See [Adding Permissions](/docs/adding-permissions) for the step-by-step.

## Where users get permissions

Permissions are assigned through **roles**, not directly. Workflow:

1. Go to **Access Control** in the admin.
2. Create a role (e.g. "Editor").
3. Tick the permissions that role should grant.
4. Assign that role to users from **Users → edit**.

Direct user permissions are supported by Spatie but not surfaced in the UI — by convention, everything flows through roles.

Next: [Dashboard](/docs/dashboard).
