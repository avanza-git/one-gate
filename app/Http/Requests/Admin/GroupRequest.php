<?php

namespace App\Http\Requests\Admin;

use App\Models\Group;
use App\Models\Role;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class GroupRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => Str::slug((string) ($this->input('slug') ?: $this->input('name'))),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique(Group::class)->ignore($this->route('group'))],
            'description' => ['nullable', 'string', 'max:1000'],
            'roles' => ['array'],
            'roles.*' => ['integer', Rule::exists(Role::class, 'id')],
        ];
    }

    /**
     * The validated input, shaped for the group actions.
     *
     * @return array{name: string, slug: string, description: string|null, roles: list<int>}
     */
    public function groupAttributes(): array
    {
        return [
            'name' => $this->string('name')->toString(),
            'slug' => $this->string('slug')->toString(),
            'description' => $this->filled('description') ? $this->string('description')->toString() : null,
            'roles' => array_values(array_map(intval(...), (array) $this->validated('roles', []))),
        ];
    }
}
