<?php

namespace App\Http\Controllers;

use App\Support\Access;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AccessControlController extends Controller
{
    /**
     * Display the roles and permissions management screen.
     */
    public function index(): Response
    {
        Access::sync();

        $roles = Role::query()
            ->with('permissions')
            ->withCount('users')
            ->get()
            ->sortBy(fn (Role $role): string => sprintf('%06d-%s', Access::roleWeight($role->name), $role->name))
            ->map(fn (Role $role): array => [
                'id' => $role->id,
                'name' => $role->name,
                'label' => Access::label($role->name),
                'description' => Access::roleDescription($role->name),
                'is_protected' => Access::isProtectedRole($role->name),
                'users_count' => $role->users_count,
                'permissions' => $role->permissions->pluck('name')->values()->all(),
                'permission_count' => $role->permissions->count(),
            ])
            ->values();

        $permissions = Permission::query()
            ->withCount('roles')
            ->get()
            ->sortBy(
                fn (Permission $permission): string => sprintf(
                    '%06d-%s',
                    Access::permissionWeight($permission->name),
                    $permission->name,
                )
            )
            ->map(fn (Permission $permission): array => [
                'id' => $permission->id,
                'name' => $permission->name,
                'label' => Access::label($permission->name),
                'description' => Access::permissionDescription($permission->name),
                'is_protected' => Access::isProtectedPermission($permission->name),
                'roles_count' => $permission->roles_count,
            ])
            ->values();

        return Inertia::render('access/index', [
            'roles' => $roles,
            'permissions' => $permissions,
            'stats' => [
                'roles' => $roles->count(),
                'permissions' => $permissions->count(),
                'custom_roles' => $roles->where('is_protected', false)->count(),
                'custom_permissions' => $permissions->where('is_protected', false)->count(),
            ],
        ]);
    }
}
