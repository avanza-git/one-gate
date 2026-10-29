<?php

namespace App\Actions\Clients;

use App\Actions\Audit\RecordAuditEvent;
use App\Actions\Tokens\RevokeTokens;
use App\Enums\AuditEventType;
use App\Models\Passport\Client;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\Token;

final readonly class DeleteClient
{
    public function __construct(
        private RevokeTokens $revokeTokens,
        private RecordAuditEvent $recordAuditEvent,
    ) {}

    /**
     * Revoke the client and every token issued to it.
     */
    public function handle(Client $client): void
    {
        DB::transaction(function () use ($client): void {
            $before = $client->only(['name', 'revoked']);
            $count = $this->revokeTokens->handle(Token::query()->where('client_id', $client->id));

            $client->forceFill(['revoked' => true])->save();

            if (request()->user() && request()->routeIs('admin.*')) {
                $this->recordAuditEvent->handle(AuditEventType::ClientRevoked, $client, [
                    'before' => $before,
                    'after' => $client->only(['name', 'revoked']),
                    'count' => $count,
                ]);
            }
        });
    }
}
