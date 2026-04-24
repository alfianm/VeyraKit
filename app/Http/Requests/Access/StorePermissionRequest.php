<?php

namespace App\Http\Requests\Access;

use App\Support\Access;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StorePermissionRequest extends FormRequest
{
    protected $errorBag = 'permissionCreation';

    public function authorize(): bool
    {
        return (bool) $this->user()?->can(Access::PERMISSION_MANAGE_ROLES);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => Str::of((string) $this->input('name'))
                ->trim()
                ->lower()
                ->replaceMatches('/[^a-z0-9\s-]/', '')
                ->squish()
                ->value(),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:120',
                'regex:/^[a-z0-9]+(?:[ -][a-z0-9]+)*$/',
                Rule::unique(config('permission.table_names.permissions'), 'name'),
            ],
        ];
    }
}
