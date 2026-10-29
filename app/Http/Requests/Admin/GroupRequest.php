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
}
