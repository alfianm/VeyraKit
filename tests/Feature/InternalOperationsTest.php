<?php

use App\Models\InternalNotification;
use App\Models\LoginEvent;
use App\Models\MediaAsset;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

it('allows admins to view system health, jobs, reports, sessions, notifications, and recycle bin pages', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('system.health'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('system/health')->has('checks'));
    $this->actingAs($admin)->get(route('system.jobs.index'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('system/jobs')->has('stats'));
    $this->actingAs($admin)->get(route('reports.index'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('reports/index')->has('summary'));
    $this->actingAs($admin)->get(route('security.sessions.index'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('security/sessions')->has('events'));
    $this->actingAs($admin)->get(route('notifications.index'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('notifications/index')->has('notifications'));
    $this->actingAs($admin)->get(route('recycle-bin.index'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('recycle-bin/index')->has('stats'));
});

it('forbids regular users from internal operation pages', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('system.health'))->assertForbidden();
    $this->actingAs($user)->get(route('system.jobs.index'))->assertForbidden();
    $this->actingAs($user)->get(route('reports.index'))->assertForbidden();
    $this->actingAs($user)->get(route('security.sessions.index'))->assertForbidden();
    $this->actingAs($user)->get(route('notifications.index'))->assertForbidden();
    $this->actingAs($user)->get(route('recycle-bin.index'))->assertForbidden();
});

it('records login events', function () {
    $user = User::factory()->create([
        'password' => 'password',
    ]);

    $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    expect(LoginEvent::query()->where('user_id', $user->id)->where('event', 'login')->exists())->toBeTrue();
});

it('allows admins to mark notifications as read', function () {
    $admin = User::factory()->admin()->create();
    $notification = InternalNotification::query()->create([
        'type' => 'jobs',
        'title' => 'Failed job',
        'message' => 'A background job failed.',
        'severity' => 'warning',
    ]);

    $this->actingAs($admin)
        ->patch(route('notifications.read', $notification))
        ->assertRedirect();

    expect($notification->fresh()->read_at)->not->toBeNull();
});

it('allows admins to restore and permanently delete archived records', function () {
    Storage::fake('public');

    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();
    $user->delete();

    $asset = MediaAsset::query()->create([
        'disk' => 'public',
        'path' => 'media-library/test.txt',
        'filename' => 'test',
        'original_filename' => 'test.txt',
        'mime_type' => 'text/plain',
        'extension' => 'txt',
        'size' => 12,
        'uploaded_by' => $admin->id,
    ]);
    Storage::disk('public')->put($asset->path, 'hello');
    $asset->delete();

    $this->actingAs($admin)
        ->patch(route('recycle-bin.users.restore', $user->id))
        ->assertRedirect(route('recycle-bin.index'));

    expect($user->fresh()->deleted_at)->toBeNull();

    $this->actingAs($admin)
        ->delete(route('recycle-bin.media.force-delete', $asset->id))
        ->assertRedirect(route('recycle-bin.index'));

    Storage::disk('public')->assertMissing('media-library/test.txt');
    $this->assertDatabaseMissing('media_assets', ['id' => $asset->id]);
});

it('allows admins to delete failed jobs from the monitor', function () {
    $admin = User::factory()->admin()->create();
    $uuid = (string) Str::uuid();

    DB::table('failed_jobs')->insert([
        'uuid' => $uuid,
        'connection' => 'database',
        'queue' => 'default',
        'payload' => '{}',
        'exception' => 'Example failure',
        'failed_at' => now(),
    ]);

    $this->actingAs($admin)
        ->delete(route('system.jobs.destroy', $uuid))
        ->assertRedirect(route('system.jobs.index'));

    $this->assertDatabaseMissing('failed_jobs', ['uuid' => $uuid]);
});
