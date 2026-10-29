<?php

namespace App\Oidc;

use App\Actions\Oidc\IssueIdToken;
use App\Models\User;
use League\OAuth2\Server\Entities\AccessTokenEntityInterface;
use League\OAuth2\Server\Entities\ScopeEntityInterface;
use League\OAuth2\Server\ResponseTypes\BearerTokenResponse;

/**
 * Bearer token response that adds an OpenID Connect "id_token" when the "openid" scope was granted.
 */
class IdTokenResponse extends BearerTokenResponse
{
    private ?string $nonce = null;

    private ?int $authTime = null;

    public function withAuthorizationContext(?string $nonce, ?int $authTime): void
    {
        $this->nonce = $nonce;
        $this->authTime = $authTime;
    }

    /**
     * @return array<string, string>
     */
    protected function getExtraParams(AccessTokenEntityInterface $accessToken): array
    {
        $scopes = array_map(
            fn (ScopeEntityInterface $scope): string => $scope->getIdentifier(),
            $accessToken->getScopes(),
        );

        if (! in_array('openid', $scopes, true) || $accessToken->getUserIdentifier() === null) {
            return [];
        }

        $user = User::find($accessToken->getUserIdentifier());

        if ($user === null) {
            return [];
        }

        return [
            'id_token' => app(IssueIdToken::class)->handle(
                $user,
                $accessToken->getClient()->getIdentifier(),
                array_values($scopes),
                $this->nonce,
                $this->authTime,
                $accessToken->toString(),
            ),
        ];
    }
}
