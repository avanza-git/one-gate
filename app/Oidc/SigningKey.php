<?php

namespace App\Oidc;

use Laravel\Passport\Passport;
use Lcobucci\JWT\Signer\Key;
use Lcobucci\JWT\Signer\Key\InMemory;
use RuntimeException;

/**
 * The RSA key pair Passport signs access tokens with, reused for ID tokens and JWKS.
 */
final class SigningKey
{
    /** @var non-empty-string|null */
    private ?string $privateKeyContents = null;

    /** @var non-empty-string|null */
    private ?string $publicKeyContents = null;

    public function privateKey(): Key
    {
        return InMemory::plainText($this->privateKeyContents ??= $this->load('private'));
    }

    public function publicKey(): Key
    {
        return InMemory::plainText($this->publicKeyContents ??= $this->load('public'));
    }

    /**
     * RFC 7638 JWK thumbprint, used as the key identifier.
     */
    public function keyId(): string
    {
        $jwk = $this->rsaComponents();

        return self::base64UrlEncode(hash('sha256', json_encode([
            'e' => $jwk['e'],
            'kty' => 'RSA',
            'n' => $jwk['n'],
        ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), true));
    }

    /**
     * @return array{kty: string, use: string, alg: string, kid: string, n: string, e: string}
     */
    public function toJwk(): array
    {
        return [
            'kty' => 'RSA',
            'use' => 'sig',
            'alg' => 'RS256',
            'kid' => $this->keyId(),
            ...$this->rsaComponents(),
        ];
    }

    /**
     * @return array{n: string, e: string}
     */
    private function rsaComponents(): array
    {
        $key = openssl_pkey_get_public($this->publicKey()->contents());
        $details = $key === false ? false : openssl_pkey_get_details($key);

        if ($details === false || ! isset($details['rsa'])) {
            throw new RuntimeException('The OAuth public key is not a valid RSA key.');
        }

        return [
            'n' => self::base64UrlEncode($details['rsa']['n']),
            'e' => self::base64UrlEncode($details['rsa']['e']),
        ];
    }

    /**
     * @return non-empty-string
     */
    private function load(string $type): string
    {
        $key = str_replace('\\n', "\n", (string) config("passport.{$type}_key"));

        if ($key !== '') {
            return $key;
        }

        $path = Passport::keyPath("oauth-{$type}.key");

        if (! is_readable($path)) {
            throw new RuntimeException("OAuth {$type} key not found at [{$path}]. Run `php artisan passport:keys`.");
        }

        $contents = (string) file_get_contents($path);

        if ($contents === '') {
            throw new RuntimeException("OAuth {$type} key at [{$path}] is empty.");
        }

        return $contents;
    }

    public static function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
