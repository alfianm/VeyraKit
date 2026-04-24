<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\InternalNotification;
use App\Models\LoginEvent;
use App\Models\MediaAsset;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        $days = max(7, min(30, (int) $request->integer('days', 14)));
        $start = now()->subDays($days - 1)->startOfDay();

        return Inertia::render('reports/index', [
            'filters' => ['days' => $days],
            'summary' => [
                'users' => User::query()->count(),
                'archived_users' => User::onlyTrashed()->count(),
                'media_assets' => MediaAsset::query()->count(),
                'activity_events' => ActivityLog::query()->where('created_at', '>=', $start)->count(),
                'logins' => LoginEvent::query()->where('event', 'login')->where('created_at', '>=', $start)->count(),
                'failed_jobs' => Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0,
                'unread_notifications' => InternalNotification::query()->whereNull('read_at')->count(),
            ],
            'activityByDay' => $this->series(ActivityLog::query()->where('created_at', '>=', $start), $start, $days),
            'loginsByDay' => $this->series(LoginEvent::query()->where('event', 'login')->where('created_at', '>=', $start), $start, $days),
        ]);
    }

    public function export(string $type): StreamedResponse
    {
        abort_unless(in_array($type, ['users', 'activity', 'logins'], true), 404);

        return response()->streamDownload(function () use ($type): void {
            $handle = fopen('php://output', 'w');

            match ($type) {
                'users' => $this->exportUsers($handle),
                'activity' => $this->exportActivity($handle),
                'logins' => $this->exportLogins($handle),
            };

            fclose($handle);
        }, sprintf('%s-%s.csv', $type, now()->format('Ymd-His')), [
            'Content-Type' => 'text/csv',
        ]);
    }

    protected function series($query, CarbonInterface $start, int $days): array
    {
        $rows = $query
            ->selectRaw('date(created_at) as date, count(*) as total')
            ->groupBy('date')
            ->pluck('total', 'date');

        return collect(range(0, $days - 1))
            ->map(function (int $offset) use ($start, $rows): array {
                $date = $start->copy()->addDays($offset)->toDateString();

                return [
                    'date' => $date,
                    'total' => (int) ($rows[$date] ?? 0),
                ];
            })
            ->values()
            ->all();
    }

    protected function exportUsers($handle): void
    {
        fputcsv($handle, ['id', 'name', 'email', 'created_at', 'deleted_at']);

        User::withTrashed()->orderBy('id')->chunk(100, function ($users) use ($handle): void {
            foreach ($users as $user) {
                fputcsv($handle, [$user->id, $user->name, $user->email, $user->created_at, $user->deleted_at]);
            }
        });
    }

    protected function exportActivity($handle): void
    {
        fputcsv($handle, ['id', 'category', 'event', 'description', 'subject_label', 'created_at']);

        ActivityLog::query()->orderBy('id')->chunk(100, function ($activities) use ($handle): void {
            foreach ($activities as $activity) {
                fputcsv($handle, [$activity->id, $activity->category, $activity->event, $activity->description, $activity->subject_label, $activity->created_at]);
            }
        });
    }

    protected function exportLogins($handle): void
    {
        fputcsv($handle, ['id', 'user_id', 'event', 'ip_address', 'user_agent', 'created_at']);

        LoginEvent::query()->orderBy('id')->chunk(100, function ($events) use ($handle): void {
            foreach ($events as $event) {
                fputcsv($handle, [$event->id, $event->user_id, $event->event, $event->ip_address, $event->user_agent, $event->created_at]);
            }
        });
    }
}
