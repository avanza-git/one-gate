<?php

use App\Oidc\SigningKey;

test('the discovery document advertises the provider endpoints', function () {
    config(['oidc.issuer' => 'https://sso.test']);

    $this->getJson(route('oidc.discovery'))
        ->assertOk()
        ->assertJson([
            'issuer' => 'https://sso.test',
            'authorization_endpoint' => 'https://sso.test/oauth/authorize',
            'token_endpoint' => 'https://sso.test/oauth/token',
            'userinfo_endpoint' => 'https://sso.test/oauth/userinfo',
            'jwks_uri' => 'https://sso.test/oauth/jwks',
            'end_session_endpoint' => 'https://sso.test/oauth/logout',
            'id_token_signing_alg_values_supported' => ['RS256'],
        ])
        ->assertJsonFragment(['scopes_supported' => ['openid', 'profile', 'email', 'roles', 'groups', 'offline_access']]);
});

test('the jwks endpoint exposes the signing public key', function () {
    $signingKey = app(SigningKey::class);
    $details = openssl_pkey_get_details(openssl_pkey_get_public($signingKey->publicKey()->contents()));

    $this->getJson(route('oidc.jwks'))
        ->assertOk()
        ->assertJsonCount(1, 'keys')
        ->assertJson(['keys' => [[
            'kty' => 'RSA',
            'alg' => 'RS256',
            'use' => 'sig',
            'kid' => $signingKey->keyId(),
            'n' => SigningKey::base64UrlEncode($details['rsa']['n']),
            'e' => SigningKey::base64UrlEncode($details['rsa']['e']),
        ]]]);
});
