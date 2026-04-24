<?php

namespace App\Http\Requests\AppSettings;

use App\Support\Access;
use Illuminate\Foundation\Http\FormRequest;

class UpdateNotificationSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(Access::PERMISSION_MANAGE_APP_SETTINGS);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'notify_user_welcome' => $this->boolean('notify_user_welcome'),
            'notify_security_alerts' => $this->boolean('notify_security_alerts'),
            'notify_new_user_to_admin' => $this->boolean('notify_new_user_to_admin'),
            'notify_weekly_digest' => $this->boolean('notify_weekly_digest'),
        ]);
    }

    public function rules(): array
    {
        return [
            'notify_user_welcome' => ['required', 'boolean'],
            'notify_security_alerts' => ['required', 'boolean'],
            'notify_new_user_to_admin' => ['required', 'boolean'],
            'notify_weekly_digest' => ['required', 'boolean'],
        ];
    }
}
