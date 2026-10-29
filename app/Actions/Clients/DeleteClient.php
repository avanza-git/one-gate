<?php

namespace App\Actions\Clients;

use App\Actions\Tokens\RevokeTokens;
use App\Models\Passport\Client;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\Token;

final readonly class DeleteClient
{
    public function __construct(private RevokeTokens $revokeTokens) {}

    /**
     * Revoke the client and every token issued to it.
     */
    public function handle(Client $client): void
    {
        DB::transaction(function () use ($client): void {
            $this->revokeTokens->handle(Token::query()->where('client_id', $client->id));

            $client->forceFill(['revoked' => true])->save();
        });
    }
}
