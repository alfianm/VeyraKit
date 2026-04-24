<?php

namespace App\Http\Controllers\AppSettings;

use App\Http\Controllers\Controller;
use App\Http\Requests\AppSettings\UpdateBrandingSettingsRequest;
use App\Http\Requests\AppSettings\UpdateEmailSettingsRequest;
use App\Http\Requests\AppSettings\UpdateGeneralSettingsRequest;
use App\Http\Requests\AppSettings\UpdateLocalizationSettingsRequest;
use App\Http\Requests\AppSettings\UpdateNotificationSettingsRequest;
use App\Models\AppSetting;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AppSettingsController extends Controller
{
    /**
     * Show the general settings page.
     */
    public function editGeneral(): Response
    {
        return Inertia::render('app-settings/general', [
            'settings' => AppSetting::shared()['general'],
        ]);
    }

    /**
     * Update the general settings.
     */
    public function updateGeneral(UpdateGeneralSettingsRequest $request): RedirectResponse
    {
        return $this->updateSettings(
            $request->validated(),
            'general',
            __('General settings updated.'),
            'app-settings.general.edit',
        );
    }

    /**
     * Show the branding settings page.
     */
    public function editBranding(): Response
    {
        return Inertia::render('app-settings/branding', [
            'settings' => AppSetting::shared()['branding'],
        ]);
    }

    /**
     * Update the branding settings.
     */
    public function updateBranding(UpdateBrandingSettingsRequest $request): RedirectResponse
    {
        return $this->updateSettings(
            $request->validated(),
            'branding',
            __('Branding settings updated.'),
            'app-settings.branding.edit',
        );
    }

    /**
     * Show the localization settings page.
     */
    public function editLocalization(): Response
    {
        return Inertia::render('app-settings/localization', [
            'settings' => AppSetting::shared()['localization'],
        ]);
    }

    /**
     * Update the localization settings.
     */
    public function updateLocalization(UpdateLocalizationSettingsRequest $request): RedirectResponse
    {
        return $this->updateSettings(
            $request->validated(),
            'localization',
            __('Localization settings updated.'),
            'app-settings.localization.edit',
        );
    }

    public function editEmail(): Response
    {
        return Inertia::render('app-settings/email', [
            'settings' => AppSetting::shared()['email'],
        ]);
    }

    public function updateEmail(UpdateEmailSettingsRequest $request): RedirectResponse
    {
        return $this->updateSettings(
            $request->validated(),
            'email',
            __('Email settings updated.'),
            'app-settings.email.edit',
        );
    }

    public function editNotifications(): Response
    {
        return Inertia::render('app-settings/notifications', [
            'settings' => AppSetting::shared()['notifications'],
        ]);
    }

    public function updateNotifications(UpdateNotificationSettingsRequest $request): RedirectResponse
    {
        return $this->updateSettings(
            $request->validated(),
            'notifications',
            __('Notification settings updated.'),
            'app-settings.notifications.edit',
        );
    }

    protected function updateSettings(
        array $validated,
        string $group,
        string $message,
        string $routeName,
    ): RedirectResponse {
        $settings = AppSetting::current();

        $settings?->update($validated);

        ActivityLogger::log(
            'app settings',
            'updated',
            sprintf('Updated %s settings.', $group),
            $settings,
            [
                'group' => $group,
                'fields' => array_keys($validated),
            ],
            auth()->user(),
            'Application settings',
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route($routeName);
    }
}
