<?php

namespace App\Http\Controllers;

use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class JobMonitorController extends Controller
{
    public function index(): Response
    {
        $pendingJobs = Schema::hasTable('jobs')
            ? DB::table('jobs')->latest('id')->limit(15)->get()->map(fn ($job): array => [
                'id' => $job->id,
                'queue' => $job->queue,
                'attempts' => $job->attempts,
                'available_at' => date(DATE_ATOM, $job->available_at),
                'created_at' => date(DATE_ATOM, $job->created_at),
            ])
            : collect();

        $failedJobs = Schema::hasTable('failed_jobs')
            ? DB::table('failed_jobs')->latest('failed_at')->paginate(10)->through(fn ($job): array => [
                'id' => $job->id,
                'uuid' => $job->uuid,
                'connection' => $job->connection,
                'queue' => $job->queue,
                'exception' => str($job->exception)->limit(500)->value(),
                'failed_at' => $job->failed_at,
            ])
            : null;

        return Inertia::render('system/jobs', [
            'pendingJobs' => $pendingJobs,
            'failedJobs' => $failedJobs,
            'stats' => [
                'pending' => Schema::hasTable('jobs') ? DB::table('jobs')->count() : 0,
                'failed' => Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0,
                'batches' => Schema::hasTable('job_batches') ? DB::table('job_batches')->count() : 0,
                'connection' => config('queue.default'),
            ],
        ]);
    }

    public function retry(Request $request, string $uuid): RedirectResponse
    {
        abort_unless(Schema::hasTable('failed_jobs') && DB::table('failed_jobs')->where('uuid', $uuid)->exists(), 404);

        Artisan::call('queue:retry', ['id' => [$uuid]]);

        ActivityLogger::log(
            'jobs',
            'retried',
            sprintf('Retried failed job %s.', $uuid),
            $uuid,
            [],
            $request->user(),
            $uuid,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Failed job queued for retry.')]);

        return to_route('system.jobs.index');
    }

    public function destroy(Request $request, string $uuid): RedirectResponse
    {
        abort_unless(Schema::hasTable('failed_jobs'), 404);

        DB::table('failed_jobs')->where('uuid', $uuid)->delete();

        ActivityLogger::log(
            'jobs',
            'deleted',
            sprintf('Deleted failed job %s.', $uuid),
            $uuid,
            [],
            $request->user(),
            $uuid,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Failed job deleted.')]);

        return to_route('system.jobs.index');
    }
}
