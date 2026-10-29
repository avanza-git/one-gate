<?php

namespace App\Actions\Clients;

use App\Models\Passport\Client;

final readonly class UpdateClient
{
    /**
     * @param  array{name: string, description?: string|null, logo_url?: string|null, redirect_uris: list<string>, post_logout_redirect_uris?: list<string>, skips_authorization?: bool}  $attributes
     */
    public function handle(Client $client, array $attributes): Client
    {
        $client->forceFill([
            'name' => $attributes['name'],
            'description' => $attributes['description'] ?? null,
            'logo_url' => $attributes['logo_url'] ?? null,
            'redirect_uris' => $attributes['redirect_uris'],
            'post_logout_redirect_uris' => $attributes['post_logout_redirect_uris'] ?? [],
            'skips_authorization' => $attributes['skips_authorization'] ?? false,
        ])->save();

        return $client;
    }
}
