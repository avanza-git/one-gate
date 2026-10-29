<?php

namespace App\Actions\Oidc;

use App\Models\User;
use App\Oidc\SigningKey;
use DateTimeImmutable;
use InvalidArgumentException;
use Lcobucci\JWT\Encoding\ChainedFormatter;
use Lcobucci\JWT\Encoding\JoseEncoder;
use Lcobucci\JWT\Signer\Rsa\Sha256;
use Lcobucci\JWT\Token\Builder;

final readonly class IssueIdToken
{
    private const array RegisteredClaims = ['sub'];

    public function __construct(
        private SigningKey $signingKey,
        private BuildUserClaims $buildUserClaims,
    ) {}

    /**
     * Issue a signed OpenID Connect ID token.
     *
     * @param  list<string>  $scopes
     */
    public function handle(
        User $user,
        string $clientId,
        array $scopes,
        ?string $nonce = null,
        ?int $authTime = null,
        ?string $accessToken = null,
    ): string {
        $subject = (string) $user->getAuthIdentifier();

        if ($subject === '' || $clientId === '') {
            throw new InvalidArgumentException('An ID token requires a subject and an audience.');
        }

        $now = new DateTimeImmutable;

        $builder = (new Builder(new JoseEncoder, ChainedFormatter::withUnixTimestampDates()))
            ->withHeader('kid', $this->signingKey->keyId())
            ->issuedBy(config('oidc.issuer'))
            ->relatedTo($subject)
            ->permittedFor($clientId)
            ->issuedAt($now)
            ->expiresAt($now->modify('+'.config('oidc.id_token_ttl').' minutes'))
            ->withClaim('auth_time', $authTime ?? $now->getTimestamp());

        if ($nonce !== null) {
            $builder = $builder->withClaim('nonce', $nonce);
        }

        if ($accessToken !== null) {
            $builder = $builder->withClaim('at_hash', $this->accessTokenHash($accessToken));
        }

        foreach ($this->buildUserClaims->handle($user, $scopes) as $claim => $value) {
            if (! in_array($claim, self::RegisteredClaims, true)) {
                $builder = $builder->withClaim($claim, $value);
            }
        }

        return $builder->getToken(new Sha256, $this->signingKey->privateKey())->toString();
    }

    /**
     * Left-most half of the SHA-256 hash of the access token, base64url encoded.
     */
    private function accessTokenHash(string $accessToken): string
    {
        return SigningKey::base64UrlEncode(substr(hash('sha256', $accessToken, true), 0, 16));
    }
}
