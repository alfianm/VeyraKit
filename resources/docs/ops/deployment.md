# Deployment

Standard Laravel deployment plus an Inertia build step. The kit is built to deploy on Forge, Vapor, Ploi, a self-hosted VPS, or a container platform — pick the flow you know.

## Build pipeline

```bash
composer install --no-dev --optimize-autoloader
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan migrate --force

npm ci
npm run build
```

The `npm run build` step needs `php` on `PATH` because the Wayfinder Vite plugin runs an artisan command to generate route helpers. On macOS with Herd, the README has a workaround that symlinks `php` into a temp directory.

## Environment

Production env essentials:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com

DB_CONNECTION=mysql        # or pgsql
DB_HOST=...
DB_DATABASE=...
DB_USERNAME=...
DB_PASSWORD=...

QUEUE_CONNECTION=database  # or redis
MAIL_MAILER=smtp           # or postmark / ses / resend
```

## Queue & scheduler

Configure a queue worker and the scheduler in your process manager:

```bash
php artisan queue:work --sleep=1 --tries=3 --max-time=3600
php artisan schedule:work
```

(or one-shot `schedule:run` per minute via cron).

## Storage

If you're moving uploads off the local disk to S3:

```env
FILESYSTEM_DISK=s3
AWS_ACCESS_KEY_ID=...
AWS_SECRET_ACCESS_KEY=...
AWS_DEFAULT_REGION=...
AWS_BUCKET=...
```

Old uploads continue to use whatever disk they were uploaded with — `MediaAsset` records the disk.

## Caches to clear after deploy

```bash
php artisan optimize:clear      # clears config, route, view, event caches
php artisan permission:cache-reset
```

(The kit's seeders already do the permission reset, but if you change permissions outside of seeding, do it manually.)

## Health check endpoint

There's no dedicated `/healthz` route in the kit. The closest equivalent is `/system/health`, which is permission-gated. For uptime monitoring, add a public route:

```php
Route::get('/healthz', fn () => response()->json(['ok' => true]));
```

Next: [Troubleshooting](/docs/troubleshooting).
