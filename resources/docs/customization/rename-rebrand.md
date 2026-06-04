# Rename & Rebrand

When you start a new project from VeyraKit, the goal is to make it not feel like VeyraKit anymore.

## 1. Project identity

- Rename the repo / directory.
- Update `composer.json` `name` and `description`.
- Update `package.json` if you want.
- Update `README.md`.
- Update the `<title>` / SEO fallback strings in `resources/views/app.blade.php`.

## 2. App identity (runtime)

These come from `.env` + the App Settings table — change them in the admin UI:

- `APP_NAME` in `.env` (used by Laravel internals + as a fallback).
- **App Settings → General** — display name, tagline, support email.
- **App Settings → Branding** — short name, logo, favicon.
- **App Settings → Email** — from name & address.

## 3. Visual identity

- Replace `public/favicon.ico` and any logo files in `public/`.
- Edit `resources/js/components/app-logo.tsx` if your logo needs a custom render.
- Tweak the color tokens in `resources/css/` (the `--primary`, `--accent`, etc. CSS variables).

## 4. Admin & access

- Update seeded admin credentials in `.env`:
    ```env
    ADMIN_USER_NAME="Your Name"
    ADMIN_USER_EMAIL=you@your-domain.test
    ADMIN_USER_PASSWORD=a-strong-one
    ```
- Re-run `php artisan migrate:fresh --seed` (destructive — only on a fresh install).
- Review default roles & permissions in `app/Support/Access.php` and decide which to keep.

## 5. Trim what you don't need

Each module is independent. If you're building a product that doesn't need the activity log, media manager, or recycle bin:

- Delete the module's controller(s) and page(s).
- Drop the migration that creates its table (or run a new migration to drop the table).
- Remove the route block from `routes/web.php`.
- Remove the sidebar entry from `components/app-sidebar.tsx`.
- Remove the permission constant from `Access.php` and the seeder.

The boilerplate is opinionated about what it includes, not what your product needs.

## 6. Things to keep regardless

- Fortify auth flows.
- The permission catalog pattern (`Access.php`).
- The shared Inertia props (`HandleInertiaRequests`).
- The activity logger pattern (whether you keep the UI or not, the logger is cheap to keep).

Next: [Adding a Module](/docs/adding-a-module).
