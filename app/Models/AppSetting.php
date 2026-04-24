<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class AppSetting extends Model
{
    protected $fillable = [
        'app_name',
        'app_short_name',
        'app_tagline',
        'company_name',
        'support_email',
        'support_phone',
        'company_address',
        'logo_url',
        'favicon_url',
        'locale',
        'timezone',
        'date_format',
        'currency_code',
        'mail_from_name',
        'mail_from_email',
        'mail_reply_to',
        'mail_footer_text',
        'notify_user_welcome',
        'notify_security_alerts',
        'notify_new_user_to_admin',
        'notify_weekly_digest',
    ];

    protected function casts(): array
    {
        return [
            'notify_user_welcome' => 'boolean',
            'notify_security_alerts' => 'boolean',
            'notify_new_user_to_admin' => 'boolean',
            'notify_weekly_digest' => 'boolean',
        ];
    }

    public static function tableReady(): bool
    {
        return Schema::hasTable((new static)->getTable());
    }

    public static function defaults(): array
    {
        return [
            'app_name' => config('app.name', 'Azure Blueprint'),
            'app_short_name' => 'AB',
            'app_tagline' => 'Reusable Laravel React starter',
            'company_name' => config('app.name', 'Azure Blueprint'),
            'support_email' => 'hello@example.com',
            'support_phone' => '',
            'company_address' => '',
            'logo_url' => '',
            'favicon_url' => '',
            'locale' => config('app.locale', 'en'),
            'timezone' => config('app.timezone', 'UTC'),
            'date_format' => 'd M Y',
            'currency_code' => 'USD',
            'mail_from_name' => config('mail.from.name', config('app.name', 'Azure Blueprint')),
            'mail_from_email' => config('mail.from.address', 'hello@example.com'),
            'mail_reply_to' => '',
            'mail_footer_text' => 'Sent from the application control panel.',
            'notify_user_welcome' => true,
            'notify_security_alerts' => true,
            'notify_new_user_to_admin' => true,
            'notify_weekly_digest' => false,
        ];
    }

    public static function current(): ?self
    {
        if (! self::tableReady()) {
            return null;
        }

        return static::query()->firstOrCreate([], self::defaults());
    }

    public static function shared(): array
    {
        $settings = self::current();

        if (! $settings) {
            return self::sharedDefaults();
        }

        return [
            'general' => [
                'app_name' => $settings->app_name,
                'app_tagline' => $settings->app_tagline,
                'company_name' => $settings->company_name,
                'support_email' => $settings->support_email,
                'support_phone' => $settings->support_phone,
                'company_address' => $settings->company_address,
            ],
            'branding' => [
                'app_short_name' => $settings->app_short_name,
                'logo_url' => $settings->logo_url,
                'favicon_url' => $settings->favicon_url,
            ],
            'localization' => [
                'locale' => $settings->locale,
                'timezone' => $settings->timezone,
                'date_format' => $settings->date_format,
                'currency_code' => $settings->currency_code,
            ],
            'email' => [
                'mail_from_name' => $settings->mail_from_name,
                'mail_from_email' => $settings->mail_from_email,
                'mail_reply_to' => $settings->mail_reply_to,
                'mail_footer_text' => $settings->mail_footer_text,
            ],
            'notifications' => [
                'notify_user_welcome' => $settings->notify_user_welcome,
                'notify_security_alerts' => $settings->notify_security_alerts,
                'notify_new_user_to_admin' => $settings->notify_new_user_to_admin,
                'notify_weekly_digest' => $settings->notify_weekly_digest,
            ],
        ];
    }

    public static function sharedDefaults(): array
    {
        $defaults = self::defaults();

        return [
            'general' => [
                'app_name' => $defaults['app_name'],
                'app_tagline' => $defaults['app_tagline'],
                'company_name' => $defaults['company_name'],
                'support_email' => $defaults['support_email'],
                'support_phone' => $defaults['support_phone'],
                'company_address' => $defaults['company_address'],
            ],
            'branding' => [
                'app_short_name' => $defaults['app_short_name'],
                'logo_url' => $defaults['logo_url'],
                'favicon_url' => $defaults['favicon_url'],
            ],
            'localization' => [
                'locale' => $defaults['locale'],
                'timezone' => $defaults['timezone'],
                'date_format' => $defaults['date_format'],
                'currency_code' => $defaults['currency_code'],
            ],
            'email' => [
                'mail_from_name' => $defaults['mail_from_name'],
                'mail_from_email' => $defaults['mail_from_email'],
                'mail_reply_to' => $defaults['mail_reply_to'],
                'mail_footer_text' => $defaults['mail_footer_text'],
            ],
            'notifications' => [
                'notify_user_welcome' => $defaults['notify_user_welcome'],
                'notify_security_alerts' => $defaults['notify_security_alerts'],
                'notify_new_user_to_admin' => $defaults['notify_new_user_to_admin'],
                'notify_weekly_digest' => $defaults['notify_weekly_digest'],
            ],
        ];
    }

    public static function applyRuntimeConfiguration(): void
    {
        $settings = self::current();

        if (! $settings) {
            return;
        }

        if ($settings->app_name) {
            config(['app.name' => $settings->app_name]);
        }

        if ($settings->locale) {
            app()->setLocale($settings->locale);
            config(['app.locale' => $settings->locale]);
        }

        if ($settings->timezone) {
            config(['app.timezone' => $settings->timezone]);
            date_default_timezone_set($settings->timezone);
        }

        if ($settings->mail_from_name) {
            config(['mail.from.name' => $settings->mail_from_name]);
        }

        if ($settings->mail_from_email) {
            config(['mail.from.address' => $settings->mail_from_email]);
        }
    }
}
