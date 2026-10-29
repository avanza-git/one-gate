<?php

namespace App\Actions\Users;

use App\Models\Passport\Client;
use App\Models\User;
use Laravel\Passport\Token;

final readonly class ListAuthorizedApplications
{
    /**
     * Client applications the user currently has active tokens for.
     *
     * @return list<array{id: string, name: string, description: string|null, logo_url: string|null, url: string|null, scopes: list<string>, last_used: string}>
     */
    public function handle(User $user): array
    {
        $tokens = Token::query()
            ->where('user_id', $user->id)
            ->where('revoked', false)
            ->where('expires_at', '>', now())
            ->latest()
            ->get(['client_id', 'scopes', 'created_at'])
            ->groupBy('client_id');

        return array_values(Client::query()
            ->whereKey($tokens->keys())
            ->where('revoked', false)
            ->orderBy('name')
            ->get()
            ->map(fn (Client $client): array => [
                'id' => $client->id,
                'name' => $client->name,
                'description' => $client->description,
                'logo_url' => $client->logo_url,
                'url' => $client->homeUrl(),
                'scopes' => array_values($tokens[$client->id]
                    ->flatMap(fn (Token $token): array => $token->scopes ?? [])
                    ->map(fn (mixed $scope): string => (string) $scope)
                    ->unique()
                    ->all()),
                'last_used' => $tokens[$client->id]->first()->created_at->diffForHumans(),
            ])
            ->all());
    }
}
