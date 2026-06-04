<?php

use App\Models\User;
use App\Support\Access;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

it('allows admins to view the access control screen', function () {
    $admin = User::factory()->admin()->create();
    $permissionCount = count(Access::permissions());

    $this->actingAs($admin)
        ->get(route('access.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('access/index')
            ->has('roles', 2)
            ->has('permissions', $permissionCount)
            ->where('stats.roles', 2)
            ->where('stats.permissions', $permissionCount),
        );
});

it('forbids non-admin users from the access control screen', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('access.index'))
        ->assertForbidden();
});

it('allows admins to create custom permissions and roles', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('access.permissions.store'), [
            'name' => 'manage reports',
        ])
        ->assertRedirect(route('access.index'));

    $this->actingAs($admin)
        ->post(route('access.roles.store'), [
            'name' => 'report manager',
            'permissions' => [
                Access::PERMISSION_VIEW_DASHBOARD,
                'manage reports',
            ],
        ])
        ->assertRedirect(route('access.index'));

    $role = Role::findByName('report-manager');

    expect($role->hasPermissionTo('manage reports'))->toBeTrue();
});

it('does not allow protected roles to be deleted', function () {
    $admin = User::factory()->admin()->create();
    $role = Role::findByName(Access::ROLE_ADMIN);

    $this->actingAs($admin)
        ->delete(route('access.roles.destroy', $role))
        ->assertRedirect();

    $this->assertDatabaseHas(config('permission.table_names.roles'), [
        'name' => Access::ROLE_ADMIN,
    ]);
});

it('allows unused custom permissions to be deleted', function () {
    $admin = User::factory()->admin()->create();
    $permission = Permission::query()->create([
        'name' => 'archive reports',
        'guard_name' => config('auth.defaults.guard', 'web'),
    ]);

    $this->actingAs($admin)
        ->delete(route('access.permissions.destroy', $permission))
        ->assertRedirect(route('access.index'));

    $this->assertDatabaseMissing(config('permission.table_names.permissions'), [
        'name' => 'archive reports',
    ]);
});
