<?php

namespace App\Http\Requests\AppSettings;

use App\Support\Access;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEmailSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(Access::PERMISSION_MANAGE_APP_SETTINGS);
    }

    public function rules(): array
    {
        return [
            'mail_from_name' => ['nullable', 'string', 'max:120'],
            'mail_from_email' => ['nullable', 'email', 'max:120'],
            'mail_reply_to' => ['nullable', 'email', 'max:120'],
            'mail_footer_text' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
