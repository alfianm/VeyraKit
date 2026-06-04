<?php

namespace App\Http\Requests\Builder;

use App\Support\Access;
use App\Support\Builder\BuilderFieldType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateBuilderResourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(Access::PERMISSION_MANAGE_BUILDER);
    }

    public function rules(): array
    {
        return [
            'resource' => ['required', 'array'],
            'resource.name' => ['nullable', 'string', 'max:80', 'regex:/^[a-z][a-z0-9_]*$/'],
            'resource.display_name' => ['required', 'string', 'max:120'],
            'resource.plural_display_name' => ['required', 'string', 'max:120'],
            'resource.table_name' => ['required', 'string', 'max:80', 'regex:/^[a-z][a-z0-9_]*$/'],
            'resource.route_prefix' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9][a-z0-9\\/-]*$/'],
            'resource.icon' => ['nullable', 'string', 'max:80'],
            'resource.options' => ['nullable', 'array'],
            'resource.options.soft_delete' => ['sometimes', 'boolean'],
            'resource.options.timestamps' => ['sometimes', 'boolean'],

            'fields' => ['required', 'array', 'min:1'],
            'fields.*.name' => ['required', 'string', 'max:80', 'regex:/^[a-z][a-z0-9_]*$/'],
            'fields.*.label' => ['required', 'string', 'max:120'],
            'fields.*.type' => ['required', 'string', Rule::in(BuilderFieldType::values())],
            'fields.*.config' => ['nullable', 'array'],
            'fields.*.validation' => ['nullable', 'array'],
            'fields.*.flags' => ['nullable', 'array'],
            'fields.*.order' => ['nullable', 'integer', 'min:0'],

            'relations' => ['nullable', 'array'],
            'relations.*.type' => ['required_with:relations', 'string', Rule::in(['belongs_to'])],
            'relations.*.related_resource_id' => ['nullable', 'integer', 'exists:builder_resources,id'],
            'relations.*.related_model_class' => ['nullable', 'string', 'max:180'],
            'relations.*.foreign_key' => ['nullable', 'string', 'max:80', 'regex:/^[a-z][a-z0-9_]*$/'],
            'relations.*.local_key' => ['nullable', 'string', 'max:80'],
            'relations.*.display_field' => ['nullable', 'string', 'max:80'],
            'relations.*.pivot_table' => ['nullable', 'string', 'max:80'],
            'relations.*.config' => ['nullable', 'array'],

            'menu' => ['nullable', 'array'],
            'menu.parent_id' => ['nullable', 'integer', 'exists:builder_menus,id'],
            'menu.label' => ['nullable', 'string', 'max:120'],
            'menu.icon' => ['nullable', 'string', 'max:80'],
            'menu.order' => ['nullable', 'integer', 'min:0'],

            'permissions' => ['nullable', 'array'],
            'permissions.roles' => ['nullable', 'array'],
            'permissions.roles.*' => ['string', Rule::exists(config('permission.table_names.roles'), 'name')],
        ];
    }
}
