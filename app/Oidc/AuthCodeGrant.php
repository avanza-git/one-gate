<?php

namespace App\Oidc;

use App\Models\Passport\AuthCode;
use DateInterval;
use League\OAuth2\Server\Grant\AuthCodeGrant as LeagueAuthCodeGrant;
use League\OAuth2\Server\ResponseTypes\ResponseTypeInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Auth code grant that carries the OIDC nonce and auth_time from the authorization code into the ID token.
 */
class AuthCodeGrant extends LeagueAuthCodeGrant
{
    public function respondToAccessTokenRequest(
        ServerRequestInterface $request,
        ResponseTypeInterface $responseType,
        DateInterval $accessTokenTTL,
    ): ResponseTypeInterface {
        $responseType = parent::respondToAccessTokenRequest($request, $responseType, $accessTokenTTL);

        if ($responseType instanceof IdTokenResponse) {
            $payload = json_decode($this->decrypt((string) $this->getRequestParameter('code', $request)));
            $authCodeId = $payload->auth_code_id ?? null;
            $authCode = is_string($authCodeId) ? AuthCode::query()->whereKey($authCodeId)->first() : null;

            $responseType->withAuthorizationContext($authCode?->nonce, $authCode?->auth_time);
        }

        return $responseType;
    }
}
