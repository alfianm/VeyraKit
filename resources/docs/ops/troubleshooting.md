# Troubleshooting

Common things that go wrong, and how to recover.

## "No application encryption key has been specified."

```bash
php artisan key:generate
```

## Vite assets don't load (404 in network tab)

In development, run `npm run dev` in a second terminal.
In production, ensure `npm run build` has completed and `public/build/` is deployed.

## Wayfinder route helpers fail to generate

The Vite plugin calls `php artisan wayfinder:generate` during the build. If `php` isn't on `PATH`, the build crashes.

On Herd macOS:

```bash
mkdir -p /tmp/php84-bin
ln -sf '/Users/.../Library/Application Support/Herd/bin/php84' /tmp/php84-bin/php
env PATH="/tmp/php84-bin:$PATH" npm run build
```

## Permissions seem ignored

Spatie caches permissions. After modifying them outside of the seeder:

```bash
php artisan permission:cache-reset
```

## "Class App\Support\Access not found"

You're on a stale Composer autoloader. Run:

```bash
composer dump-autoload
```

## I can't log in even with the seeded credentials

- Did you re-seed after editing `ADMIN_USER_*`? Run `php artisan db:seed --class=AdminUserSeeder`.
- Is 2FA enabled and you've lost your authenticator? Tinker:
    ```php
    User::where('email', 'you@example.test')->first()->forceFill([
        'two_factor_secret' => null,
        'two_factor_recovery_codes' => null,
        'two_factor_confirmed_at' => null,
    ])->save();
    ```

## Inertia returns full HTML instead of JSON on a fetch

You probably hit a route that returned a redirect or a non-Inertia response (e.g. a Blade view). Open the network tab — Inertia expects `X-Inertia: true` on the response. If you're testing an endpoint with `curl`, add the `X-Inertia: true` and `X-Inertia-Version: ...` headers.

## Failed jobs

Open **System → Jobs** and inspect them. Common causes:

- Database transient errors.
- A mail service rejecting the message.
- An external API timing out.

You can retry from the UI. To inspect the exception, query `failed_jobs.exception` directly — the UI shows a summary, not the full stack.

## Mail isn't sending

In dev, `MAIL_MAILER=log` writes to `storage/logs/laravel.log` instead of sending. Change to `smtp` (or another driver) in `.env` and `php artisan config:clear`.

Next: [Generator Vision](/docs/generator-vision).
