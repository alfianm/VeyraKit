<?php

use App\Models\AppSetting;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

it('allows admins to view the general app settings page', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('app-settings.general.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app-settings/general')
            ->has('settings'),
        );
});

it('forbids regular users from app settings', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('app-settings.general.edit'))
        ->assertForbidden();
});

it('allows admins to update the general settings', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->patch(route('app-settings.general.update'), [
            'app_name' => 'Studio Ops',
            'app_tagline' => 'Unified control room',
            'company_name' => 'Studio Ops Inc',
            'support_email' => 'support@studio-ops.test',
            'support_phone' => '+62 812 0000 0000',
            'company_address' => 'Jakarta, Indonesia',
        ])
        ->assertRedirect(route('app-settings.general.edit'));

    $settings = AppSetting::current();

    expect($settings?->app_name)->toBe('Studio Ops');
    expect($settings?->support_email)->toBe('support@studio-ops.test');
});

it('allows admins to update branding and localization settings', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->patch(route('app-settings.branding.update'), [
            'app_short_name' => 'SO',
            'logo_url' => 'https://example.com/logo.png',
            'favicon_url' => 'https://example.com/favicon.png',
        ])
        ->assertRedirect(route('app-settings.branding.edit'));

    $this->actingAs($admin)
        ->patch(route('app-settings.localization.update'), [
            'locale' => 'id',
            'timezone' => 'Asia/Jakarta',
            'date_format' => 'd/m/Y',
            'currency_code' => 'IDR',
        ])
        ->assertRedirect(route('app-settings.localization.edit'));

    $settings = AppSetting::current();

    expect($settings?->app_short_name)->toBe('SO');
    expect($settings?->timezone)->toBe('Asia/Jakarta');
    expect($settings?->currency_code)->toBe('IDR');
});

it('allows admins to update email and notification settings', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->patch(route('app-settings.email.update'), [
            'mail_from_name' => 'Studio Ops',
            'mail_from_email' => 'hello@studio-ops.test',
            'mail_reply_to' => 'support@studio-ops.test',
            'mail_footer_text' => 'Sent from Studio Ops.',
        ])
        ->assertRedirect(route('app-settings.email.edit'));

    $this->actingAs($admin)
        ->patch(route('app-settings.notifications.update'), [
            'notify_user_welcome' => false,
            'notify_security_alerts' => true,
            'notify_new_user_to_admin' => true,
            'notify_weekly_digest' => true,
        ])
        ->assertRedirect(route('app-settings.notifications.edit'));

    $settings = AppSetting::current();

    expect($settings?->mail_from_email)->toBe('hello@studio-ops.test');
    expect($settings?->mail_reply_to)->toBe('support@studio-ops.test');
    expect($settings?->notify_user_welcome)->toBeFalse();
    expect($settings?->notify_weekly_digest)->toBeTrue();
});
