<?php

namespace App\Actions\Oidc;

use App\Models\Passport\Client;
use Illuminate\Contracts\Encryption\Encrypter;
use Laravel\Passport\Passport;
use Laravel\Passport\RefreshToken;
use Laravel\Passport\Token;
use Lcobucci\JWT\Encoding\JoseEncoder;
use Lcobucci\JWT\Token\Parser;
use Lcobucci\JWT\UnencryptedToken;
use League\OAuth2\Server\CryptTrait;
use Throwable;

/**
 * RFC 7009 token revocation for access and refresh tokens owned by the given client.
 */
final class RevokeToken
{
    use CryptTrait;

    public function __construct(Encrypter $encrypter)
    {
        $this->setEncryptionKey(Passport::tokenEncryptionKey($encrypter));
    }

    public function handle(Client $client, string $token): void
    {
        $accessTokenId = $this->accessTokenIdFromJwt($token);

        if ($accessTokenId !== null) {
            $this->revokeAccessToken($client, $accessTokenId);

            return;
        }

        $refreshTokenPayload = $this->refreshTokenPayload($token);

        if ($refreshTokenPayload !== null && ($refreshTokenPayload['client_id'] ?? null) === $client->id) {
            RefreshToken::query()->whereKey($refreshTokenPayload['refresh_token_id'] ?? null)->update(['revoked' => true]);
            $this->revokeAccessToken($client, (string) ($refreshTokenPayload['access_token_id'] ?? ''));
        }
    }

    private function revokeAccessToken(Client $client, string $accessTokenId): void
    {
        $accessToken = Token::query()->whereKey($accessTokenId)->where('client_id', $client->id)->first();

        if ($accessToken === null) {
            return;
        }

        $accessToken->revoke();
        RefreshToken::query()->where('access_token_id', $accessToken->id)->update(['revoked' => true]);
    }

    private function accessTokenIdFromJwt(string $token): ?string
    {
        if ($token === '') {
            return null;
        }

        try {
            $parsed = (new Parser(new JoseEncoder))->parse($token);
        } catch (Throwable) {
            return null;
        }

        $jti = $parsed instanceof UnencryptedToken ? $parsed->claims()->get('jti') : null;

        return is_string($jti) ? $jti : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function refreshTokenPayload(string $token): ?array
    {
        try {
            $payload = json_decode($this->decrypt($token), true);
        } catch (Throwable) {
            return null;
        }

        return is_array($payload) ? $payload : null;
    }
}
