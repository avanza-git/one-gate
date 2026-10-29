<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use App\Models\Role;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RoleRequest extends FormRequest
{
    /**
     * Role names are emitted in token claims, so normalise them to slugs.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => Str::slug($this->string('name')->toString()),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Role|null $role */
        $role = $this->route('role');

        return [
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique(Role::class)->where('guard_name', 'web')->ignore($role),
                Rule::prohibitedIf(fn (): bool => $role?->name === Role::SuperAdmin && $this->input('name') !== Role::SuperAdmin),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'permissions' => ['array'],
            'permissions.*' => [Rule::enum(Permission::class)],
        ];
    }

    /**
     * The validated input, shaped for the SaveRole action.
     *
     * @return array{name: string, description: string|null, permissions: list<string>}
     */
    public function roleAttributes(): array
    {
        return [
            'name' => $this->string('name')->toString(),
            'description' => $this->filled('description') ? $this->string('description')->toString() : null,
            'permissions' => array_values(array_map(strval(...), (array) $this->validated('permissions', []))),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.prohibited' => __('The superadmin role cannot be renamed.'),
        ];
    }
}
