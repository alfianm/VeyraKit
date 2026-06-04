# Configuration

VeyraKit follows standard Laravel conventions — everything is configured through `.env` and `config/`. This page calls out the kit-specific knobs.

## Environment file

The bundled `.env.example` documents most of what you need. The non-obvious keys:

| Key                   | Default             | What it controls                                        |
| --------------------- | ------------------- | ------------------------------------------------------- |
| `ADMIN_USER_NAME`     | `Admin User`        | Seeded admin display name.                              |
| `ADMIN_USER_EMAIL`    | `admin@example.com` | Seeded admin login.                                     |
| `ADMIN_USER_PASSWORD` | `password`          | Seeded admin password. Re-run the seeder after editing. |

After changing seeded admin values, refresh:

```bash
php artisan migrate:fresh --seed
```

> ⚠️ This wipes the database. In production, update credentials through the admin UI or a one-off Tinker session.

## Fortify features

`config/fortify.php` enables Fortify features. By default, registration, password reset, email verification, and 2FA are all on. To disable registration in production:

```php
// config/fortify.php
'features' => [
    // Features::registration(),     ← comment out
    Features::resetPasswords(),
    Features::emailVerification(),
    Features::twoFactorAuthentication(),
],
```

The welcome screen and login page read this and hide the "Create account" button accordingly.

## Inertia shared props

`app/Http/Middleware/HandleInertiaRequests.php` exposes shared props to every page:

- `name` — app display name (from app settings).
- `appSettings` — branding, localization, general info.
- `auth.user` — including `roles[]` and `permissions[]`.
- `adminNotifications.unread` — unread internal notification count.
- `sidebarOpen` — persisted via cookie.

If you want a new value visible on every Inertia page, add it here.

## App settings

Most non-secret runtime configuration lives in the `app_settings` table, not `.env`. Edit it from **App Settings** in the admin UI, or seed defaults in `database/seeders/AppSettingsSeeder.php`. Groups:

- **General** — app name, tagline, support email, company info.
- **Branding** — logo, favicon, short name, accent.
- **Localization** — timezone, locale, date format, currency.
- **Email** — from name, from email.
- **Notifications** — channels, daily digest.

These are merged into the Inertia shared `appSettings` prop, so the frontend can render them without an extra fetch.

Next: [Stack Overview](/docs/stack).
