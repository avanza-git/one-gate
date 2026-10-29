<?php

namespace App\Oidc;

use App\Models\Passport\AuthCode;
use Laravel\Passport\Bridge\AuthCodeRepository as PassportAuthCodeRepository;
use League\OAuth2\Server\Entities\AuthCodeEntityInterface;

/**
 * Persists the OIDC nonce and authentication time alongside each authorization code.
 */
class AuthCodeRepository extends PassportAuthCodeRepository
{
    public const string NonceSessionKey = 'oidc.nonce';

    public const string AuthTimeSessionKey = 'oidc.auth_time';

    public function persistNewAuthCode(AuthCodeEntityInterface $authCodeEntity): void
    {
        parent::persistNewAuthCode($authCodeEntity);

        $request = request();
        $session = $request->hasSession() ? $request->session() : null;

        $nonce = $request->query('nonce') ?? $session?->get(self::NonceSessionKey);

        $session?->forget(self::NonceSessionKey);

        AuthCode::query()->whereKey($authCodeEntity->getIdentifier())->update([
            'nonce' => is_string($nonce) ? $nonce : null,
            'auth_time' => $session?->get(self::AuthTimeSessionKey),
        ]);
    }
}
