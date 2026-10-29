<?php

namespace App\Http\Controllers\Oidc;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class DiscoveryController extends Controller
{
    /**
     * OpenID Provider configuration (OpenID Connect Discovery 1.0).
     */
    public function __invoke(): JsonResponse
    {
        $issuer = config('oidc.issuer');

        return response()->json([
            'issuer' => $issuer,
            'authorization_endpoint' => $issuer.'/oauth/authorize',
            'token_endpoint' => $issuer.'/oauth/token',
            'userinfo_endpoint' => $issuer.'/oauth/userinfo',
            'jwks_uri' => $issuer.'/oauth/jwks',
            'end_session_endpoint' => $issuer.'/oauth/logout',
            'revocation_endpoint' => $issuer.'/oauth/revoke',
            'scopes_supported' => array_keys(config('oidc.scopes')),
            'response_types_supported' => ['code'],
            'response_modes_supported' => ['query'],
            'grant_types_supported' => ['authorization_code', 'refresh_token', 'client_credentials'],
            'subject_types_supported' => ['public'],
            'id_token_signing_alg_values_supported' => ['RS256'],
            'token_endpoint_auth_methods_supported' => ['client_secret_post', 'client_secret_basic', 'none'],
            'code_challenge_methods_supported' => ['S256', 'plain'],
            'prompt_values_supported' => ['none', 'login', 'consent'],
            'claims_supported' => [
                'sub', 'iss', 'aud', 'exp', 'iat', 'auth_time', 'nonce', 'at_hash',
                'name', 'preferred_username', 'updated_at', 'email', 'email_verified', 'roles', 'permissions', 'groups',
            ],
        ]);
    }
}
