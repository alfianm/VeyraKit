<?php

namespace App\Http\Requests\AppSettings;

use App\Support\Access;
use Illuminate\Foundation\Http\FormRequest;

class UpdateBrandingSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(Access::PERMISSION_MANAGE_APP_SETTINGS);
    }

    public function rules(): array
    {
        return [
            'app_short_name' => ['nullable', 'string', 'max:32'],
            'logo_url' => ['nullable', 'string', 'max:2048'],
            'favicon_url' => ['nullable', 'string', 'max:2048'],
        ];
    }
}
