<?php

namespace App\Http\Controllers;

use App\Http\Requests\Access\StoreRoleRequest;
use App\Http\Requests\Access\UpdateRoleRequest;
use App\Support\Access;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    /**
     * Show the form for creating a new role.
     */
    public function create(): Response
    {
        Access::sync();

        return Inertia::render('access/create-role', [
            'permissionOptions' => $this->permissionOptions(),
        ]);
    }

    /**
     * Store a newly created role.
     */
    public function store(StoreRoleRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        Access::sync();

        $role = Role::query()->create([
            'name' => $validated['name'],
            'guard_name' => config('auth.defaults.guard', 'web'),
        ]);

        $role->syncPermissions($validated['permissions'] ?? []);

        ActivityLogger::log(
            'roles',
            'created',
            sprintf('Created role %s.', $role->name),
            $role,
            ['permissions' => $validated['permissions'] ?? []],
            $request->user(),
            $role->name,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Role created.')]);

        return to_route('access.index');
    }

    /**
     * Show the form for editing the specified role.
     */
    public function edit(Role $role): Response
    {
        abort_if(Access::isProtectedRole($role->name), 403);

        return Inertia::render('access/edit-role', [
            'role' => [
                'id' => $role->id,
                'name' => $role->name,
                'permissions' => $role->permissions()->pluck('name')->values()->all(),
            ],
            'permissionOptions' => $this->permissionOptions(),
        ]);
    }

    /**
     * Update the specified role.
     */
    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        abort_if(Access::isProtectedRole($role->name), 403);

        $validated = $request->validated();
        $previousName = $role->name;

        $role->name = $validated['name'];
        $role->save();
        $role->syncPermissions($validated['permissions'] ?? []);

        Access::sync();

        ActivityLogger::log(
            'roles',
            'updated',
            sprintf('Updated role %s.', $role->name),
            $role,
            [
                'previous_name' => $previousName,
                'current_name' => $role->name,
                'permissions' => $validated['permissions'] ?? [],
            ],
            $request->user(),
            $role->name,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Role updated.')]);

        return to_route('access.index');
    }

    /**
     * Remove the specified role.
     */
    public function destroy(Role $role): RedirectResponse
    {
        if (Access::isProtectedRole($role->name)) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('This role is protected and cannot be deleted.'),
            ]);

            return back();
        }

        if ($role->users()->exists()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('Reassign users before deleting this role.'),
            ]);

            return back();
        }

        ActivityLogger::log(
            'roles',
            'deleted',
            sprintf('Deleted role %s.', $role->name),
            $role,
            ['permissions' => $role->permissions()->pluck('name')->values()->all()],
            request()->user(),
            $role->name,
        );

        $role->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Role deleted.')]);

        return to_route('access.index');
    }

    protected function permissionOptions(): array
    {
        $permissions = Permission::query()
            ->get()
            ->sortBy(
                fn (Permission $permission): string => sprintf(
                    '%06d-%s',
                    Access::permissionWeight($permission->name),
                    $permission->name,
                )
            )
            ->pluck('name');

        return Access::permissionOptions($permissions);
    }
}
