<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class ClientRequest extends FormRequest
{
    /**
     * Split newline-separated URI textareas into arrays.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'redirect_uris' => $this->splitLines($this->input('redirect_uris')),
            'post_logout_redirect_uris' => $this->splitLines($this->input('post_logout_redirect_uris')),
            'confidential' => $this->boolean('confidential'),
            'skips_authorization' => $this->boolean('skips_authorization'),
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
            'description' => ['nullable', 'string', 'max:1000'],
            'logo_url' => ['nullable', 'url:http,https', 'max:2048'],
            'confidential' => ['boolean'],
            'skips_authorization' => ['boolean'],
            'redirect_uris' => ['required', 'array', 'min:1'],
            'redirect_uris.*' => ['url', 'max:2048'],
            'post_logout_redirect_uris' => ['array'],
            'post_logout_redirect_uris.*' => ['url', 'max:2048'],
        ];
    }

    /**
     * The validated input, shaped for the client actions.
     *
     * @return array{name: string, description: string|null, logo_url: string|null, confidential: bool, redirect_uris: list<string>, post_logout_redirect_uris: list<string>, skips_authorization: bool}
     */
    public function clientAttributes(): array
    {
        return [
            'name' => $this->string('name')->toString(),
            'description' => $this->filled('description') ? $this->string('description')->toString() : null,
            'logo_url' => $this->filled('logo_url') ? $this->string('logo_url')->toString() : null,
            'confidential' => $this->boolean('confidential'),
            'redirect_uris' => $this->splitLines($this->validated('redirect_uris')),
            'post_logout_redirect_uris' => $this->splitLines($this->validated('post_logout_redirect_uris', [])),
            'skips_authorization' => $this->boolean('skips_authorization'),
        ];
    }

    /**
     * @return list<string>
     */
    private function splitLines(mixed $value): array
    {
        if (is_array($value)) {
            return array_values(array_map(strval(...), array_filter($value, 'filled')));
        }

        return array_values(Str::of((string) $value)->explode("\n")->map(fn (string $line): string => trim($line))->filter()->all());
    }
}
