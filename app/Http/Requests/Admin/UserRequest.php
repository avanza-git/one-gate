<?php

namespace App\Http\Requests\Admin;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\Group;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    use PasswordValidationRules, ProfileValidationRules;

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
            'email_verified' => $this->boolean('email_verified'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var User|null $user */
        $user = $this->route('user');

        return [
            ...$this->profileRules($user?->id),
            'password' => $user === null ? $this->passwordRules() : ['nullable', ...array_slice($this->passwordRules(), 1)],
            'is_active' => [
                'boolean',
                Rule::prohibitedIf(fn (): bool => $user?->is($this->user()) && ! $this->boolean('is_active')),
            ],
            'email_verified' => ['boolean'],
            'roles' => ['array'],
            'roles.*' => ['integer', Rule::exists(Role::class, 'id')],
            'groups' => ['array'],
            'groups.*' => ['integer', Rule::exists(Group::class, 'id')],
        ];
    }

    /**
     * The validated input, shaped for the SaveUser action.
     *
     * @return array{name: string, email: string, password: string|null, is_active: bool, email_verified: bool, roles: list<int>, groups: list<int>}
     */
    public function userAttributes(): array
    {
        return [
            'name' => $this->string('name')->toString(),
            'email' => $this->string('email')->toString(),
            'password' => $this->filled('password') ? $this->string('password')->toString() : null,
            'is_active' => $this->boolean('is_active'),
            'email_verified' => $this->boolean('email_verified'),
            'roles' => array_values(array_map(intval(...), (array) $this->validated('roles', []))),
            'groups' => array_values(array_map(intval(...), (array) $this->validated('groups', []))),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'is_active.prohibited' => __('You cannot disable your own account.'),
        ];
    }
}
