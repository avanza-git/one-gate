<?php

namespace App\Actions\Oidc;

use App\Models\Passport\Client;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Laravel\Passport\RefreshToken;
use Laravel\Passport\Token;

/**
 * OpenID Connect RP-initiated logout: ends the SSO session and revokes the client's tokens.
 */
final readonly class EndSession
{
    public function __construct(private VerifyIdToken $verifyIdToken) {}

    /**
     * @return string|null the validated post logout redirect URI (with state), if any
     *
     * @throws InvalidArgumentException
     */
    public function handle(Request $request): ?string
    {
        $idTokenHint = $request->string('id_token_hint')->toString();
        $token = $idTokenHint !== '' ? $this->verifyIdToken->handle($idTokenHint) : null;

        if ($idTokenHint !== '' && $token === null) {
            throw new InvalidArgumentException('The id_token_hint is invalid.');
        }

        $audience = $token?->claims()->get('aud');
        $clientId = is_array($audience) ? ($audience[0] ?? null) : $audience;
        $clientId ??= $request->string('client_id')->toString() ?: null;

        $client = is_string($clientId) && $clientId !== '' ? Client::query()->whereKey($clientId)->first() : null;
        $redirectUri = $request->string('post_logout_redirect_uri')->toString();

        if ($redirectUri !== '' && ($client === null || ! $client->allowsPostLogoutRedirectUri($redirectUri))) {
            throw new InvalidArgumentException('The post_logout_redirect_uri is not registered for this client.');
        }

        $user = Auth::guard('web')->user();
        $subject = $token?->claims()->get('sub');

        if ($user instanceof User && ($subject === null || $subject === (string) $user->getAuthIdentifier())) {
            $request->attributes->set('audit.client', $client);
            $request->attributes->set('audit.reason', 'rp_initiated');
            if ($client !== null) {
                $this->revokeClientTokens($user, $client);
            }

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        if ($redirectUri === '') {
            return null;
        }

        $state = $request->string('state')->toString();

        return $state === ''
            ? $redirectUri
            : $redirectUri.(str_contains($redirectUri, '?') ? '&' : '?').http_build_query(['state' => $state]);
    }

    private function revokeClientTokens(User $user, Client $client): void
    {
        DB::transaction(function () use ($user, $client): void {
            $tokenIds = Token::query()
                ->where('user_id', $user->getAuthIdentifier())
                ->where('client_id', $client->id)
                ->pluck('id');

            Token::query()->whereKey($tokenIds)->update(['revoked' => true]);
            RefreshToken::query()->whereIn('access_token_id', $tokenIds)->update(['revoked' => true]);
        });
    }
}
