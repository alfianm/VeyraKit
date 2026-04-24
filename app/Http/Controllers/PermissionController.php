<?php

namespace App\Http\Controllers;

use App\Http\Requests\Access\StorePermissionRequest;
use App\Support\Access;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Spatie\Permission\Models\Permission;

class PermissionController extends Controller
{
    /**
     * Store a newly created permission.
     */
    public function store(StorePermissionRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        Permission::query()->create([
            'name' => $validated['name'],
            'guard_name' => config('auth.defaults.guard', 'web'),
        ]);

        Access::sync();

        ActivityLogger::log(
            'permissions',
            'created',
            sprintf('Created permission %s.', $validated['name']),
            $validated['name'],
            [],
            $request->user(),
            $validated['name'],
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Permission created.')]);

        return to_route('access.index');
    }

    /**
     * Remove the specified permission.
     */
    public function destroy(Permission $permission): RedirectResponse
    {
        if (Access::isProtectedPermission($permission->name)) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('This permission is protected and cannot be deleted.'),
            ]);

            return back();
        }

        if ($permission->roles()->exists() || $permission->users()->exists()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('Remove this permission from roles before deleting it.'),
            ]);

            return back();
        }

        ActivityLogger::log(
            'permissions',
            'deleted',
            sprintf('Deleted permission %s.', $permission->name),
            $permission->name,
            [],
            request()->user(),
            $permission->name,
        );

        $permission->delete();

        Access::sync();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Permission deleted.')]);

        return to_route('access.index');
    }
}
