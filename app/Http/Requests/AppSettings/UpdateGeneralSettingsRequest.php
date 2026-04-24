<?php

namespace App\Http\Requests\AppSettings;

use App\Support\Access;
use Illuminate\Foundation\Http\FormRequest;

class UpdateGeneralSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(Access::PERMISSION_MANAGE_APP_SETTINGS);
    }

    public function rules(): array
    {
        return [
            'app_name' => ['required', 'string', 'max:120'],
            'app_tagline' => ['nullable', 'string', 'max:160'],
            'company_name' => ['nullable', 'string', 'max:120'],
            'support_email' => ['nullable', 'email', 'max:120'],
            'support_phone' => ['nullable', 'string', 'max:40'],
            'company_address' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
