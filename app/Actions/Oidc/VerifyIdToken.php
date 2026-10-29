<?php

namespace App\Actions\Oidc;

use App\Oidc\SigningKey;
use Lcobucci\JWT\Encoding\JoseEncoder;
use Lcobucci\JWT\Signer\Rsa\Sha256;
use Lcobucci\JWT\Token\Parser;
use Lcobucci\JWT\UnencryptedToken;
use Lcobucci\JWT\Validation\Constraint\IssuedBy;
use Lcobucci\JWT\Validation\Constraint\SignedWith;
use Lcobucci\JWT\Validation\Validator;
use Throwable;

final readonly class VerifyIdToken
{
    public function __construct(private SigningKey $signingKey) {}

    /**
     * Parse an ID token we issued, verifying its signature and issuer (expiry is not enforced, as for id_token_hint).
     */
    public function handle(string $jwt): ?UnencryptedToken
    {
        if ($jwt === '') {
            return null;
        }

        try {
            $token = (new Parser(new JoseEncoder))->parse($jwt);
        } catch (Throwable) {
            return null;
        }

        if (! $token instanceof UnencryptedToken) {
            return null;
        }

        $isValid = (new Validator)->validate(
            $token,
            new SignedWith(new Sha256, $this->signingKey->publicKey()),
            new IssuedBy(config('oidc.issuer')),
        );

        return $isValid ? $token : null;
    }
}
