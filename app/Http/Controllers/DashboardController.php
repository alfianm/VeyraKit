<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AppSetting;
use App\Models\InternalNotification;
use App\Models\MediaAsset;
use App\Models\User;
use App\Support\Access;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $appSettings = AppSetting::shared();

        $recentActivity = collect();

        if ($user?->can(Access::PERMISSION_VIEW_ACTIVITY_LOGS) && ActivityLog::tableReady()) {
            $recentActivity = ActivityLog::query()
                ->with('causer')
                ->latest()
                ->limit(6)
                ->get()
                ->map(fn (ActivityLog $activity): array => [
                    'id' => $activity->id,
                    'description' => $activity->description,
                    'category' => $activity->category,
                    'event' => $activity->event,
                    'subject_label' => $activity->subject_label,
                    'actor' => $activity->causer?->name ?? 'System',
                    'created_at' => $activity->created_at?->toISOString(),
                ])
                ->values();
        }

        return Inertia::render('dashboard', [
            'stats' => [
                'users' => $user?->can(Access::PERMISSION_MANAGE_USERS) ? User::query()->count() : null,
                'roles' => $user?->can(Access::PERMISSION_MANAGE_ROLES) ? Role::query()->count() : null,
                'media_assets' => $user?->can(Access::PERMISSION_MANAGE_MEDIA) && MediaAsset::tableReady()
                    ? MediaAsset::query()->count()
                    : null,
                'activity_last_7_days' => $user?->can(Access::PERMISSION_VIEW_ACTIVITY_LOGS) && ActivityLog::tableReady()
                    ? ActivityLog::query()->where('created_at', '>=', now()->subDays(7))->count()
                    : null,
                'permissions' => $user?->can(Access::PERMISSION_MANAGE_ROLES) ? Permission::query()->count() : null,
                'failed_jobs' => $user?->can(Access::PERMISSION_MANAGE_JOBS) && Schema::hasTable('failed_jobs')
                    ? DB::table('failed_jobs')->count()
                    : null,
                'unread_notifications' => $user?->can(Access::PERMISSION_VIEW_NOTIFICATIONS) && InternalNotification::tableReady()
                    ? InternalNotification::query()->whereNull('read_at')->count()
                    : null,
            ],
            'quickActions' => $this->quickActions($request),
            'recentActivity' => $recentActivity,
            'systemStatus' => [
                [
                    'label' => 'Branding',
                    'value' => $appSettings['branding']['logo_url'] || $appSettings['branding']['app_short_name']
                        ? 'Configured'
                        : 'Needs attention',
                    'description' => 'Logo, short name, and favicon are managed from App Settings.',
                ],
                [
                    'label' => 'Support contact',
                    'value' => $appSettings['general']['support_email'] ? 'Configured' : 'Missing',
                    'description' => $appSettings['general']['support_email']
                        ? $appSettings['general']['support_email']
                        : 'Add a support email so every project has a clear contact point.',
                ],
                [
                    'label' => 'Mail sender',
                    'value' => $appSettings['email']['mail_from_email'] ? 'Configured' : 'Missing',
                    'description' => $appSettings['email']['mail_from_email']
                        ? $appSettings['email']['mail_from_email']
                        : 'Set a sender identity before wiring transactional mail.',
                ],
                [
                    'label' => 'Localization',
                    'value' => $appSettings['localization']['timezone'],
                    'description' => sprintf(
                        '%s / %s / %s',
                        $appSettings['localization']['locale'],
                        $appSettings['localization']['date_format'],
                        $appSettings['localization']['currency_code'],
                    ),
                ],
            ],
        ]);
    }

    protected function quickActions(Request $request): Collection
    {
        $user = $request->user();

        return collect([
            [
                'can' => $user?->can(Access::PERMISSION_MANAGE_USERS),
                'title' => 'Create user',
                'description' => 'Add a new internal or client-facing account.',
                'href' => '/users/create',
            ],
            [
                'can' => $user?->can(Access::PERMISSION_MANAGE_ROLES),
                'title' => 'Review access policy',
                'description' => 'Adjust roles, permission bundles, and governance rules.',
                'href' => '/access-control',
            ],
            [
                'can' => $user?->can(Access::PERMISSION_MANAGE_APP_SETTINGS),
                'title' => 'Update app settings',
                'description' => 'Change company info, branding, mail sender, or notifications.',
                'href' => '/app-settings/general',
            ],
            [
                'can' => $user?->can(Access::PERMISSION_MANAGE_MEDIA),
                'title' => 'Open media library',
                'description' => 'Upload shared logos, favicons, documents, and reusable assets.',
                'href' => '/media',
            ],
            [
                'can' => $user?->can(Access::PERMISSION_VIEW_ACTIVITY_LOGS),
                'title' => 'Review audit log',
                'description' => 'Inspect the latest admin and configuration changes.',
                'href' => '/activity',
            ],
            [
                'can' => $user?->can(Access::PERMISSION_VIEW_SYSTEM_HEALTH),
                'title' => 'Open system health',
                'description' => 'Review runtime, storage, cache, queue, and mail readiness.',
                'href' => '/system/health',
            ],
            [
                'can' => $user?->can(Access::PERMISSION_MANAGE_JOBS),
                'title' => 'Review failed jobs',
                'description' => 'Inspect failed jobs and retry or delete them.',
                'href' => '/system/jobs',
            ],
            [
                'can' => $user?->can(Access::PERMISSION_VIEW_REPORTS),
                'title' => 'Open reports',
                'description' => 'Review operational summaries and export CSV data.',
                'href' => '/reports',
            ],
        ])->filter(fn (array $action): bool => (bool) $action['can'])
            ->map(fn (array $action): array => [
                'title' => $action['title'],
                'description' => $action['description'],
                'href' => $action['href'],
            ])
            ->values();
    }
}
