# App Settings

**Routes:** `app-settings.*` under `/app-settings/{group}`.
**Permission:** `manage app settings`.

App settings are runtime configuration that you don't want to hard-code in `.env` — branding, support contact, mail sender identity, etc. They live in the `app_settings` table and are merged into every Inertia page as the shared `appSettings` prop.

## Groups

| Group         | URL                           | What it controls                                         |
| ------------- | ----------------------------- | -------------------------------------------------------- |
| General       | `/app-settings/general`       | App name, tagline, support email, company name & address |
| Branding      | `/app-settings/branding`      | Logo URL, favicon URL, short name, accent color          |
| Localization  | `/app-settings/localization`  | Timezone, locale, date format, currency                  |
| Email         | `/app-settings/email`         | Mail-from name & address                                 |
| Notifications | `/app-settings/notifications` | Daily digest, default channels                           |

## The shape

`AppSetting::shared()` returns a single nested array. The corresponding TypeScript type is in `resources/js/types/app-settings.ts`. Both backend and frontend reference the same shape.

## Where they're consumed

- **Inertia shared props** — every page receives `appSettings`.
- **Welcome page** — short name & tagline.
- **Dashboard** — system status tiles read from `general`, `branding`, `localization`, `email`.
- **Emails** — fall back to general settings for footer/sender info.

## Adding a setting

1. Update the migration `database/migrations/...create_app_settings_table.php` (or add a new migration) and the `AppSetting::shared()` default array.
2. Extend the TypeScript shape in `resources/js/types/app-settings.ts`.
3. Add the input to the relevant page in `resources/js/pages/app-settings/`.
4. Validate it in `AppSettingsController`.

Next: [Media Manager](/docs/media).
