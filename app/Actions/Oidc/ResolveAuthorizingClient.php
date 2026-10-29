<?php

namespace App\Actions\Oidc;

use App\Models\Passport\Client;
use Illuminate\Support\Str;

/**
 * The client application a pending /oauth/authorize request belongs to.
 */
final readonly class ResolveAuthorizingClient
{
    public function handle(mixed $authorizeUrl): ?Client
    {
        if (! is_string($authorizeUrl)
            || parse_url($authorizeUrl, PHP_URL_PATH) !== parse_url(route('passport.authorizations.authorize'), PHP_URL_PATH)) {
            return null;
        }

        parse_str((string) parse_url($authorizeUrl, PHP_URL_QUERY), $query);
        $clientId = $query['client_id'] ?? null;

        if (! is_string($clientId) || ! Str::isUuid($clientId)) {
            return null;
        }

        return Client::query()->where('revoked', false)->find($clientId);
    }
}
