<?php

use App\Models\User;
use App\Support\ActivityLogger;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

it('allows admins to view the activity log screen', function () {
    $admin = User::factory()->admin()->create();

    ActivityLogger::log(
        'users',
        'created',
        'Created user owner@example.com.',
        $admin,
        [],
        $admin,
        $admin->email,
    );

    $this->actingAs($admin)
        ->get(route('activity.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('activity/index')
            ->has('activities.data', 1)
            ->where('stats.total', 1),
        );
});

it('forbids regular users from the activity log screen', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('activity.index'))
        ->assertForbidden();
});

it('records admin actions for user and settings changes', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('users.store'), [
            'name' => 'Audit User',
            'email' => 'audit.user@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'user',
        ])
        ->assertRedirect(route('users.index'));

    $this->actingAs($admin)
        ->patch(route('app-settings.email.update'), [
            'mail_from_name' => 'Audit Studio',
            'mail_from_email' => 'hello@audit.test',
            'mail_reply_to' => 'support@audit.test',
            'mail_footer_text' => 'Audit trail enabled.',
        ])
        ->assertRedirect(route('app-settings.email.edit'));

    $this->assertDatabaseHas('activity_logs', [
        'category' => 'users',
        'event' => 'created',
        'subject_label' => 'audit.user@example.com',
    ]);

    $this->assertDatabaseHas('activity_logs', [
        'category' => 'app settings',
        'event' => 'updated',
    ]);
});
