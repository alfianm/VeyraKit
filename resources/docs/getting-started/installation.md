# Installation

VeyraKit assumes PHP 8.3+ and Node 20+. On macOS with Herd, PHP is already provided — you may need to call `php84` explicitly if your shell default points elsewhere.

## 1. Clone & install dependencies

```bash
git clone <your-fork> my-app
cd my-app
composer install
npm install
```

## 2. Environment

```bash
cp .env.example .env
php artisan key:generate
```

Open `.env` and review at minimum:

| Key                                        | What it does                                                     |
| ------------------------------------------ | ---------------------------------------------------------------- |
| `APP_NAME`                                 | Shown in the title bar and emails.                               |
| `APP_URL`                                  | Must match the URL you actually use (e.g. `http://my-app.test`). |
| `DB_CONNECTION`                            | Defaults to `sqlite`. Change for MySQL/Postgres.                 |
| `MAIL_MAILER`                              | `log` for local development; change for staging/production.      |
| `ADMIN_USER_EMAIL` / `ADMIN_USER_PASSWORD` | Credentials for the seeded admin.                                |

## 3. Migrate & seed

```bash
php artisan migrate --seed
```

This creates the database schema, the `admin` and `user` roles, the permission catalog from `app/Support/Access.php`, and the seeded admin user.

## 4. Run dev servers

The easiest way is `composer dev` — it runs the PHP server, the queue worker, the log tail, and Vite together with color-coded output:

```bash
composer dev
```

If you prefer separate terminals:

```bash
php artisan serve
npm run dev
```

## 5. Log in

Open `http://localhost:8000` (or your Herd domain), click **Log in**, and use the admin credentials from `.env`.

## Common gotchas

- **`php` points to the wrong version.** On Herd, prefer `php84` or set your shell `PATH` to `~/Library/Application Support/Herd/bin`.
- **Vite assets 404.** Run `npm run dev` in a second terminal — production builds need `npm run build`.
- **`No application encryption key has been specified.`** Run `php artisan key:generate`.
- **Wayfinder build error during `npm run build`.** Make sure `php` is in `PATH` during the build (see README).

Next: [Project Structure](/docs/project-structure).
