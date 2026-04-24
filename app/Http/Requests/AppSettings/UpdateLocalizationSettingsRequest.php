<?php

namespace App\Http\Requests\AppSettings;

use App\Support\Access;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class UpdateLocalizationSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(Access::PERMISSION_MANAGE_APP_SETTINGS);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'locale' => Str::lower((string) $this->input('locale')),
            'currency_code' => Str::upper((string) $this->input('currency_code')),
        ]);
    }

    public function rules(): array
    {
        return [
            'locale' => ['required', 'string', 'max:12'],
            'timezone' => ['required', 'timezone'],
            'date_format' => ['required', 'string', 'max:32'],
            'currency_code' => ['required', 'string', 'size:3'],
        ];
    }
}
