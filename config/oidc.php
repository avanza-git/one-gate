<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Issuer
    |--------------------------------------------------------------------------
    |
    | The issuer identifier placed in the "iss" claim of every ID token and
    | advertised through the discovery document. Must be the public URL.
    |
    */

    'issuer' => rtrim((string) env('OIDC_ISSUER', env('APP_URL', 'http://localhost')), '/'),

    /*
    |--------------------------------------------------------------------------
    | Token Lifetimes (minutes)
    |--------------------------------------------------------------------------
    */

    'id_token_ttl' => (int) env('OIDC_ID_TOKEN_TTL', 60),

    'access_token_ttl' => (int) env('OIDC_ACCESS_TOKEN_TTL', 60),

    'refresh_token_ttl' => (int) env('OIDC_REFRESH_TOKEN_TTL', 60 * 24 * 30),

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    |
    | Scopes that clients may request, along with the description shown on
    | the consent screen.
    |
    */

    'scopes' => [
        'openid' => 'Sign you in with your account',
        'profile' => 'View your name and profile information',
        'email' => 'View your email address',
        'roles' => 'View the roles and permissions assigned to you',
        'groups' => 'View the groups you belong to',
        'offline_access' => 'Stay signed in while you are away',
    ],

    /*
    |--------------------------------------------------------------------------
    | Demo Client
    |--------------------------------------------------------------------------
    |
    | Credentials the database seeder registers for the bundled demo client
    | application (docker/demo-client).
    |
    */

    'demo_client' => [
        'id' => env('DEMO_CLIENT_ID', '9f3c7a52-6a0e-4c3b-9d4e-2f1a8b7c6d5e'),
        'secret' => env('DEMO_CLIENT_SECRET', 'demo-client-secret'),
        'url' => rtrim((string) env('DEMO_CLIENT_URL', 'http://localhost:8081'), '/'),
    ],

];
