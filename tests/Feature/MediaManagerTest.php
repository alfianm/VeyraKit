<?php

use App\Models\MediaAsset;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    Storage::fake('public');
});

it('allows admins to view the media manager screen', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('media.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('media/index')
            ->has('assets.data')
            ->where('stats.total', 0),
        );
});

it('forbids regular users from the media manager screen', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('media.index'))
        ->assertForbidden();
});

it('allows admins to upload and delete media assets', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('media.store'), [
            'file' => UploadedFile::fake()->image('logo.png', 320, 160),
        ])
        ->assertRedirect(route('media.index'));

    $asset = MediaAsset::query()->first();

    expect($asset)->not->toBeNull();

    Storage::disk('public')->assertExists($asset->path);

    $this->assertDatabaseHas('activity_logs', [
        'category' => 'media library',
        'event' => 'uploaded',
        'subject_label' => 'logo.png',
    ]);

    $assetPath = $asset->path;

    $this->actingAs($admin)
        ->delete(route('media.destroy', $asset))
        ->assertRedirect(route('media.index'));

    Storage::disk('public')->assertExists($assetPath);

    $this->assertSoftDeleted('media_assets', [
        'id' => $asset->id,
    ]);

    $this->assertDatabaseHas('activity_logs', [
        'category' => 'media library',
        'event' => 'deleted',
        'subject_label' => 'logo.png',
    ]);
});
