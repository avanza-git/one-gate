<?php

namespace App\Actions\Clients;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEventType;
use App\Models\Passport\Client;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\ClientRepository;

final readonly class CreateClient
{
    public function __construct(
        private ClientRepository $clients,
        private RecordAuditEvent $recordAuditEvent,
    ) {}

    /**
     * Register a new authorization-code client application.
     *
     * @param  array{name: string, description?: string|null, logo_url?: string|null, confidential: bool, redirect_uris: list<string>, post_logout_redirect_uris?: list<string>, skips_authorization?: bool}  $attributes
     */
    public function handle(array $attributes): Client
    {
        return DB::transaction(function () use ($attributes): Client {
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

            if (request()->user() && request()->routeIs('admin.*')) {
                $this->recordAuditEvent->handle(AuditEventType::ClientCreated, $client, [
                    'after' => [...$client->only(['name', 'description', 'logo_url', 'redirect_uris', 'post_logout_redirect_uris', 'skips_authorization', 'revoked']), 'confidential' => $client->confidential()],
                    'secret_changed' => $client->confidential(),
                ]);
            }

            return $client;
        });
    }
}
