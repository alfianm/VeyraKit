<?php

namespace App\Http\Middleware;

use App\Models\AppSetting;
use App\Models\InternalNotification;
use App\Models\User;
use App\Support\Builder\BuilderNavigation;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $appSettings = AppSetting::shared();

        return [
            ...parent::share($request),
            'name' => $appSettings['general']['app_name'],
            'appSettings' => $appSettings,
            'adminNotifications' => [
                'unread' => InternalNotification::tableReady()
                    ? InternalNotification::query()->whereNull('read_at')->count()
                    : 0,
            ],
            'auth' => [
                'user' => $this->authUser($request->user()),
            ],
            'menus' => BuilderNavigation::groupsFor($request->user()),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    protected function authUser(?User $user): ?array
    {
        if (! $user) {
            return null;
        }

        $user->loadMissing('roles.permissions');

        $roles = $user->getRoleNames()->values()->all();
        $permissions = $user->getAllPermissions()->pluck('name')->values()->all();

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => null,
            'email_verified_at' => $user->email_verified_at?->toISOString(),
            'roles' => $roles,
            'permissions' => $permissions,
            'primary_role' => $roles[0] ?? null,
            'two_factor_enabled' => ! is_null($user->two_factor_secret),
            'created_at' => $user->created_at?->toISOString(),
            'updated_at' => $user->updated_at?->toISOString(),
        ];
    }
}
