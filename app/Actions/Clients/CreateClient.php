<?php

namespace App\Actions\Clients;

use App\Models\Passport\Client;
use Laravel\Passport\ClientRepository;

final readonly class CreateClient
{
    public function __construct(private ClientRepository $clients) {}

    /**
     * Register a new authorization-code client application.
     *
     * @param  array{name: string, description?: string|null, logo_url?: string|null, confidential: bool, redirect_uris: list<string>, post_logout_redirect_uris?: list<string>, skips_authorization?: bool}  $attributes
     */
    public function handle(array $attributes): Client
    {
        /** @var Client $client */
        $client = $this->clients->createAuthorizationCodeGrantClient(
            name: $attributes['name'],
            redirectUris: $attributes['redirect_uris'],
            confidential: $attributes['confidential'],
        );

        $client->forceFill([
            'description' => $attributes['description'] ?? null,
            'logo_url' => $attributes['logo_url'] ?? null,
            'post_logout_redirect_uris' => $attributes['post_logout_redirect_uris'] ?? [],
            'skips_authorization' => $attributes['skips_authorization'] ?? false,
        ])->save();

        return $client;
    }
}
