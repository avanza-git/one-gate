<?php

namespace App\Actions\Clients;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEventType;
use App\Models\Passport\Client;
use Illuminate\Support\Facades\DB;

final readonly class UpdateClient
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    /**
     * @param  array{name: string, description?: string|null, logo_url?: string|null, redirect_uris: list<string>, post_logout_redirect_uris?: list<string>, skips_authorization?: bool}  $attributes
     */
    public function handle(Client $client, array $attributes): Client
    {
        return DB::transaction(function () use ($client, $attributes): Client {
            $before = [...$client->only(['name', 'description', 'logo_url', 'redirect_uris', 'post_logout_redirect_uris', 'skips_authorization', 'revoked']), 'confidential' => $client->confidential()];

            $client->forceFill([
                'name' => $attributes['name'],
                'description' => $attributes['description'] ?? null,
                'logo_url' => $attributes['logo_url'] ?? null,
                'redirect_uris' => $attributes['redirect_uris'],
                'post_logout_redirect_uris' => $attributes['post_logout_redirect_uris'] ?? [],
                'skips_authorization' => $attributes['skips_authorization'] ?? false,
            ])->save();

            if (request()->user() && request()->routeIs('admin.*')) {
                $this->recordAuditEvent->handle(AuditEventType::ClientUpdated, $client, [
                    'before' => $before,
                    'after' => [...$client->only(['name', 'description', 'logo_url', 'redirect_uris', 'post_logout_redirect_uris', 'skips_authorization', 'revoked']), 'confidential' => $client->confidential()],
                ]);
            }

            return $client;
        });
    }
}
