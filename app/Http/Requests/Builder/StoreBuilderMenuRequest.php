<?php

namespace App\Http\Requests\Builder;

use App\Support\Access;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBuilderMenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(Access::PERMISSION_MANAGE_BUILDER);
    }

    public function rules(): array
    {
        return [
            'id' => ['nullable', 'integer', 'exists:builder_menus,id'],
            'parent_id' => ['nullable', 'integer', 'exists:builder_menus,id'],
            'label' => ['required', 'string', 'max:120'],
            'icon' => ['nullable', 'string', 'max:80'],
            'order' => ['required', 'integer', 'min:0', 'max:65535'],
            'permission' => ['nullable', 'string', Rule::exists(config('permission.table_names.permissions'), 'name')],
            'route_name' => ['nullable', 'string', 'max:120'],
        ];
    }
}
