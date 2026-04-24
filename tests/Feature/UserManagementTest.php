<?php

use App\Actions\Fortify\CreateNewUser;
use App\Models\User;
use App\Notifications\UserInvitation;
use App\Support\Access;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

it('gives the first registered user the admin role', function () {
    $user = app(CreateNewUser::class)->create([
        'name' => 'Owner',
        'email' => 'owner@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    expect($user->fresh()->hasRole(Access::ROLE_ADMIN))->toBeTrue();
});

it('seeds a default admin user', function () {
    $this->seed(AdminUserSeeder::class);

    $user = User::query()->where('email', 'admin@example.com')->first();

    expect($user)->not->toBeNull();
    expect($user?->hasRole(Access::ROLE_ADMIN))->toBeTrue();
});

it('allows admins to view the user management screen', function () {
    $admin = User::factory()->admin()->create();
    $regular = User::factory()->create();

    $this->actingAs($admin)
        ->get(route('users.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('users/index')
            ->has('users.data', 2)
            ->where('stats.total', 2)
            ->where('stats.admins', 1)
            ->where('stats.verified', 2),
        );
});

it('forbids non-admin users from user management', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('users.index'))
        ->assertForbidden();
});

it('allows admins to create users', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('users.store'), [
            'name' => 'New User',
            'email' => 'new.user@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => Access::ROLE_ADMIN,
        ])
        ->assertRedirect(route('users.index'));

    $user = User::query()->where('email', 'new.user@example.com')->firstOrFail();

    expect($user->hasRole(Access::ROLE_ADMIN))->toBeTrue();
});

it('allows admins to invite users without setting a password', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('users.store'), [
            'name' => 'Invited User',
            'email' => 'invited.user@example.com',
            'send_invitation' => true,
            'role' => Access::ROLE_USER,
        ])
        ->assertRedirect(route('users.index'));

    $user = User::query()->where('email', 'invited.user@example.com')->firstOrFail();

    expect($user->hasRole(Access::ROLE_USER))->toBeTrue();
    Notification::assertSentTo($user, UserInvitation::class);
});

it('allows admins to resend user invitations', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();

    $this->actingAs($admin)
        ->post(route('users.invitation', $user))
        ->assertRedirect();

    Notification::assertSentTo($user, UserInvitation::class);
});

it('allows admins to update users', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create([
        'name' => 'Before',
        'email' => 'before@example.com',
    ]);

    $this->actingAs($admin)
        ->patch(route('users.update', $user), [
            'name' => 'After',
            'email' => 'after@example.com',
            'password' => '',
            'password_confirmation' => '',
            'role' => Access::ROLE_ADMIN,
        ])
        ->assertRedirect(route('users.index'));

    $user->refresh();

    expect($user->name)->toBe('After');
    expect($user->email)->toBe('after@example.com');
    expect($user->hasRole(Access::ROLE_ADMIN))->toBeTrue();
});

it('allows admins to delete users', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();

    $this->actingAs($admin)
        ->delete(route('users.destroy', $user))
        ->assertRedirect(route('users.index'));

    $this->assertSoftDeleted('users', [
        'id' => $user->id,
    ]);
});
