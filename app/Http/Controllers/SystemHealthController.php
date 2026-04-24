<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class SystemHealthController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('system/health', [
            'checks' => [
                $this->databaseCheck(),
                $this->cacheCheck(),
                $this->storageCheck(),
                $this->queueCheck(),
                $this->mailCheck(),
                $this->schedulerCheck(),
            ],
            'environment' => [
                'app_env' => app()->environment(),
                'debug' => config('app.debug'),
                'php_version' => PHP_VERSION,
                'laravel_version' => app()->version(),
                'timezone' => config('app.timezone'),
                'queue_connection' => config('queue.default'),
                'session_driver' => config('session.driver'),
                'cache_store' => config('cache.default'),
            ],
        ]);
    }

    protected function databaseCheck(): array
    {
        try {
            DB::select('select 1');

            return $this->check('Database', 'healthy', 'Connection is available.', [
                'connection' => config('database.default'),
            ]);
        } catch (Throwable $exception) {
            return $this->check('Database', 'critical', $exception->getMessage());
        }
    }

    protected function cacheCheck(): array
    {
        try {
            Cache::put('system-health-check', now()->toISOString(), 10);

            return $this->check('Cache', Cache::has('system-health-check') ? 'healthy' : 'warning', 'Cache store accepts writes.', [
                'store' => config('cache.default'),
            ]);
        } catch (Throwable $exception) {
            return $this->check('Cache', 'critical', $exception->getMessage());
        }
    }

    protected function storageCheck(): array
    {
        $path = storage_path('app/public');

        return $this->check(
            'Storage',
            is_dir($path) && is_writable($path) ? 'healthy' : 'warning',
            is_writable($path) ? 'Public storage path is writable.' : 'Public storage path needs write access.',
            ['path' => $path],
        );
    }

    protected function queueCheck(): array
    {
        $pending = Schema::hasTable('jobs') ? DB::table('jobs')->count() : null;
        $failed = Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : null;

        return $this->check(
            'Queue',
            ($failed ?? 0) > 0 ? 'warning' : 'healthy',
            sprintf('%s pending jobs, %s failed jobs.', $pending ?? 'unknown', $failed ?? 'unknown'),
            ['connection' => config('queue.default')],
        );
    }

    protected function mailCheck(): array
    {
        $fromAddress = config('mail.from.address');

        return $this->check(
            'Mail',
            $fromAddress ? 'healthy' : 'warning',
            $fromAddress ? 'Sender address is configured.' : 'Sender address is missing.',
            [
                'mailer' => config('mail.default'),
                'from' => $fromAddress,
            ],
        );
    }

    protected function schedulerCheck(): array
    {
        return $this->check(
            'Scheduler',
            'info',
            'No scheduled health heartbeat is configured yet.',
            ['recommendation' => 'Add a cron entry for php artisan schedule:run when scheduled tasks are introduced.'],
        );
    }

    protected function check(string $name, string $status, string $message, array $meta = []): array
    {
        return compact('name', 'status', 'message', 'meta');
    }
}
