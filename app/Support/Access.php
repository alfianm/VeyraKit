<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class Access
{
    public const ROLE_ADMIN = 'admin';

    public const ROLE_USER = 'user';

    public const PERMISSION_VIEW_DASHBOARD = 'view dashboard';

    public const PERMISSION_MANAGE_USERS = 'manage users';

    public const PERMISSION_MANAGE_ROLES = 'manage roles';

    public const PERMISSION_MANAGE_APP_SETTINGS = 'manage app settings';

    public const PERMISSION_VIEW_ACTIVITY_LOGS = 'view activity logs';

    public const PERMISSION_MANAGE_MEDIA = 'manage media';

    public const PERMISSION_VIEW_SYSTEM_HEALTH = 'view system health';

    public const PERMISSION_MANAGE_JOBS = 'manage jobs';

    public const PERMISSION_VIEW_LOGIN_HISTORY = 'view login history';

    public const PERMISSION_MANAGE_RECYCLE_BIN = 'manage recycle bin';

    public const PERMISSION_VIEW_NOTIFICATIONS = 'view notifications';

    public const PERMISSION_VIEW_REPORTS = 'view reports';

    public const PERMISSION_VIEW_BUILDER = 'view builder';

    public const PERMISSION_MANAGE_BUILDER = 'manage builder';

    public static function roleNames(): array
    {
        return self::protectedRoles();
    }

    public static function protectedRoles(): array
    {
        return [
            self::ROLE_ADMIN,
            self::ROLE_USER,
        ];
    }

    public static function permissions(): array
    {
        return [
            self::PERMISSION_VIEW_DASHBOARD,
            self::PERMISSION_MANAGE_USERS,
            self::PERMISSION_MANAGE_ROLES,
            self::PERMISSION_MANAGE_APP_SETTINGS,
            self::PERMISSION_VIEW_ACTIVITY_LOGS,
            self::PERMISSION_MANAGE_MEDIA,
            self::PERMISSION_VIEW_SYSTEM_HEALTH,
            self::PERMISSION_MANAGE_JOBS,
            self::PERMISSION_VIEW_LOGIN_HISTORY,
            self::PERMISSION_MANAGE_RECYCLE_BIN,
            self::PERMISSION_VIEW_NOTIFICATIONS,
            self::PERMISSION_VIEW_REPORTS,
            self::PERMISSION_VIEW_BUILDER,
            self::PERMISSION_MANAGE_BUILDER,
        ];
    }

    public static function protectedPermissions(): array
    {
        return self::permissions();
    }

    public static function isProtectedRole(string $name): bool
    {
        return in_array($name, self::protectedRoles(), true);
    }

    public static function isProtectedPermission(string $name): bool
    {
        return in_array($name, self::protectedPermissions(), true);
    }

    public static function label(string $name): string
    {
        return Str::of($name)
            ->replace(['_', '-'], ' ')
            ->headline()
            ->value();
    }

    public static function roleDescription(string $name): string
    {
        return match ($name) {
            self::ROLE_ADMIN => 'Full administrative access including users, roles, and permission governance.',
            self::ROLE_USER => 'Default application access for signed-in members without administration tools.',
            default => 'Custom role for project-specific responsibilities and access boundaries.',
        };
    }

    public static function permissionDescription(string $name): string
    {
        return match ($name) {
            self::PERMISSION_VIEW_DASHBOARD => 'Allows the user to access the internal dashboard experience.',
            self::PERMISSION_MANAGE_USERS => 'Allows the user to create, edit, and remove application users.',
            self::PERMISSION_MANAGE_ROLES => 'Allows the user to manage roles, permission assignment, and access policy.',
            self::PERMISSION_MANAGE_APP_SETTINGS => 'Allows the user to manage application-wide branding, company, and localization settings.',
            self::PERMISSION_VIEW_ACTIVITY_LOGS => 'Allows the user to review audit logs and operational history.',
            self::PERMISSION_MANAGE_MEDIA => 'Allows the user to upload, review, and remove shared media assets.',
            self::PERMISSION_VIEW_SYSTEM_HEALTH => 'Allows the user to review infrastructure, runtime, storage, and mail readiness.',
            self::PERMISSION_MANAGE_JOBS => 'Allows the user to inspect, retry, and remove failed background jobs.',
            self::PERMISSION_VIEW_LOGIN_HISTORY => 'Allows the user to inspect login history and active browser sessions.',
            self::PERMISSION_MANAGE_RECYCLE_BIN => 'Allows the user to restore or permanently delete archived records.',
            self::PERMISSION_VIEW_NOTIFICATIONS => 'Allows the user to review and manage internal admin notifications.',
            self::PERMISSION_VIEW_REPORTS => 'Allows the user to view operational reports and export summaries.',
            self::PERMISSION_VIEW_BUILDER => 'Allows the user to inspect builder-managed resources and menu metadata.',
            self::PERMISSION_MANAGE_BUILDER => 'Allows the user to generate, delete, and manage builder-backed CRUD features.',
            default => 'Custom permission that can be attached to one or more roles.',
        };
    }

    public static function roleWeight(string $name): int
    {
        return match ($name) {
            self::ROLE_ADMIN => 0,
            self::ROLE_USER => 1,
            default => 100,
        };
    }

    public static function permissionWeight(string $name): int
    {
        return match ($name) {
            self::PERMISSION_VIEW_DASHBOARD => 0,
            self::PERMISSION_MANAGE_USERS => 1,
            self::PERMISSION_MANAGE_ROLES => 2,
            self::PERMISSION_MANAGE_APP_SETTINGS => 3,
            self::PERMISSION_VIEW_ACTIVITY_LOGS => 4,
            self::PERMISSION_MANAGE_MEDIA => 5,
            self::PERMISSION_VIEW_SYSTEM_HEALTH => 6,
            self::PERMISSION_MANAGE_JOBS => 7,
            self::PERMISSION_VIEW_LOGIN_HISTORY => 8,
            self::PERMISSION_MANAGE_RECYCLE_BIN => 9,
            self::PERMISSION_VIEW_NOTIFICATIONS => 10,
            self::PERMISSION_VIEW_REPORTS => 11,
            self::PERMISSION_VIEW_BUILDER => 12,
            self::PERMISSION_MANAGE_BUILDER => 13,
            default => 100,
        };
    }

    public static function roleOptions(iterable $names): array
    {
        return collect($names)
            ->map(fn (string $name): array => [
                'value' => $name,
                'label' => self::label($name),
                'description' => self::roleDescription($name),
            ])
            ->values()
            ->all();
    }

    public static function permissionOptions(iterable $names): array
    {
        return collect($names)
            ->map(fn (string $name): array => [
                'value' => $name,
                'label' => self::label($name),
                'description' => self::permissionDescription($name),
                'is_protected' => self::isProtectedPermission($name),
            ])
            ->values()
            ->all();
    }

    public static function defaultRole(bool $isFirstUser = false): string
    {
        return $isFirstUser ? self::ROLE_ADMIN : self::ROLE_USER;
    }

    public static function sync(): void
    {
        $guard = config('auth.defaults.guard', 'web');
        $registrar = app(PermissionRegistrar::class);

        $registrar->forgetCachedPermissions();

        foreach (self::permissions() as $permission) {
            Permission::findOrCreate($permission, $guard);
        }

        $userRole = Role::findOrCreate(self::ROLE_USER, $guard);
        $adminRole = Role::findOrCreate(self::ROLE_ADMIN, $guard);

        $userRole->syncPermissions([
            self::PERMISSION_VIEW_DASHBOARD,
        ]);

        $adminRole->syncPermissions(Permission::query()->pluck('name')->all());

        $registrar->forgetCachedPermissions();
    }

    public static function syncWhenReady(): void
    {
        $tables = config('permission.table_names');

        if (! is_array($tables)) {
            return;
        }

        $requiredTables = [
            $tables['permissions'] ?? null,
            $tables['roles'] ?? null,
            $tables['role_has_permissions'] ?? null,
        ];

        foreach ($requiredTables as $table) {
            if (! is_string($table) || $table === '' || ! Schema::hasTable($table)) {
                return;
            }
        }

        self::sync();
    }
}
