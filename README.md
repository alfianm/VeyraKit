# VeyraKit

Modern Laravel React admin boilerplate for shipping internal tools, SaaS dashboards, and permission-driven back offices faster.

VeyraKit combines Laravel, Inertia React, TypeScript, Tailwind CSS, Fortify authentication, Spatie permissions, Pest tests, and a polished admin UI foundation. It is meant to be cloned, renamed, and extended into a real product without starting from a blank Laravel install.

## Features

- Fortify authentication with registration, password reset, email verification, and two-factor authentication.
- Role and permission management powered by Spatie Laravel Permission.
- User management with search, pagination, bulk archive, CSV export, and invitation emails.
- App settings for general company info, branding, localization, mail sender, and notification preferences.
- Dashboard with operational stats, quick actions, status checks, and recent activity.
- Activity log for auditable admin actions.
- Media manager with upload, search, stats, and soft-delete support.
- Recycle bin for restoring or permanently deleting archived users and media.
- Internal notifications inbox with unread/read filters.
- System health and failed job monitor.
- Reports page with summary metrics, daily series, and CSV exports.
- Inertia React frontend with TypeScript, Tailwind CSS v4, and shadcn/ui-style primitives.
- Pest feature test coverage for the core admin workflows.

## Stack

- Laravel 13
- PHP 8.3+
- Inertia React
- TypeScript
- Tailwind CSS v4
- Fortify
- Spatie Laravel Permission
- Pest
- SQLite by default for local development

## Local Setup

Install PHP and Node dependencies:

```bash
composer install
npm install
```

Create your environment file and app key:

```bash
cp .env.example .env
'/Users/fahrin/Library/Application Support/Herd/bin/php84' artisan key:generate
```

Run migrations and seed the default admin/access data:

```bash
'/Users/fahrin/Library/Application Support/Herd/bin/php84' artisan migrate --seed
```

Start the Laravel app:

```bash
'/Users/fahrin/Library/Application Support/Herd/bin/php84' artisan serve
```

Start Vite in another terminal:

```bash
npm run dev
```

On this machine, use Herd PHP 8.4 explicitly because the default shell `php` may point to an older PHP version.

## Default Admin

The seeded admin can be configured with environment variables:

```env
ADMIN_USER_NAME="Admin User"
ADMIN_USER_EMAIL=admin@example.com
ADMIN_USER_PASSWORD=password
```

After changing these values, rerun the admin seeder or refresh the database.

## Validation

Run the backend test suite:

```bash
'/Users/fahrin/Library/Application Support/Herd/bin/php84' artisan test
```

Run frontend checks:

```bash
npm run types:check
npm run lint:check
```

Run a production build with Herd PHP available on `PATH` for Wayfinder:

```bash
mkdir -p /tmp/php84-bin
ln -sf '/Users/fahrin/Library/Application Support/Herd/bin/php84' /tmp/php84-bin/php
env PATH="/tmp/php84-bin:$PATH" npm run build
```

## Suggested Rename Checklist

When using VeyraKit as a starting point for a new product:

- Update `APP_NAME` and mail sender values in `.env`.
- Replace logos, favicon, and branding settings.
- Update seeded admin credentials.
- Review the default roles and permissions in `app/Support/Access.php`.
- Keep or remove starter modules based on the product scope.

## License

Use this boilerplate under the license you choose for your project.
