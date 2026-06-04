# Backend (Laravel 13)

Standard Laravel — with a few app-wide conventions worth knowing.

## Controllers

All admin controllers live in `app/Http/Controllers/` and return Inertia responses:

```php
public function index(): Response
{
    return Inertia::render('users/index', [
        'users' => User::query()->paginate(20),
    ]);
}
```

Conventions:

- Resource controllers (`Route::resource(...)`) match the file naming (e.g. `UserController` for `users.*`).
- Single-action controllers (`__invoke`) are used for dashboards and one-off endpoints — see `DashboardController`, `SystemHealthController`.
- Bulk actions (e.g. `bulkDestroy`) live next to the resource methods on the same controller.

## Middleware

Beyond the framework middleware, the kit adds three:

| Middleware              | Job                                                                                                                               |
| ----------------------- | --------------------------------------------------------------------------------------------------------------------------------- |
| `HandleInertiaRequests` | Shares `appSettings`, `auth.user` (with roles & permissions), notification counts, and the sidebar state with every Inertia page. |
| `EnsureAdminUser`       | Aliased as `admin`. Rejects non-admins from the `users.*` routes.                                                                 |
| `HandleAppearance`      | Reads the `appearance` cookie (light/dark/system) and shares it before the page renders, preventing a flash of unstyled theme.    |

The `admin` middleware alias is registered in `bootstrap/app.php`. Most modules rely on Spatie's `permission:...` middleware instead — see [Roles & Permissions](/docs/authorization).

## Models

The custom models are deliberately small.

- `User` — uses `HasRoles` (Spatie), `SoftDeletes`, and `Notifiable`.
- `AppSetting` — single-row key/value style settings store; the `shared()` static merges defaults and current values.
- `ActivityLog` — written by `App\Support\ActivityLogger`. Has a `tableReady()` helper to silently degrade in tests/setup phases when the table doesn't exist yet.
- `MediaAsset` — uploads with soft deletes.
- `InternalNotification` — in-app notification inbox (separate from Laravel's notifications table because we wanted a simpler shape).
- `LoginEvent` — written by `App\Support\LoginEventRecorder` on every login/logout.

## Actions & Support

`app/Actions/` holds single-purpose business actions, e.g. user invitation actions.
`app/Support/` holds the helpers most controllers depend on:

| File                       | Role                                                                                                                      |
| -------------------------- | ------------------------------------------------------------------------------------------------------------------------- |
| `Access.php`               | The permission and role catalog. **All permission strings live here as constants.**                                       |
| `ActivityLogger.php`       | `ActivityLogger::log($category, $event, $description, $subject)` — call this whenever the admin does something auditable. |
| `InternalNotifier.php`     | `InternalNotifier::notify($users, $title, $body, $link)` — pushes to the internal notifications inbox.                    |
| `LoginEventRecorder.php`   | Hooked into Fortify events.                                                                                               |
| `UserInvitationSender.php` | Sends the email after `users/{id}/invitation` is hit.                                                                     |

## Routes

`routes/web.php` is grouped by permission middleware. Read it top-to-bottom and you'll have the entire admin map in 5 minutes. The auth, password reset, and 2FA routes are registered automatically by Fortify and don't appear in `web.php`.

Next: [Theming & Branding](/docs/theming).
