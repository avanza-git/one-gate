<?php

namespace App\Http\Controllers\Oidc;

use App\Actions\Oidc\RevokeToken;
use App\Http\Controllers\Controller;
use App\Models\Passport\Client;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;

class RevokeTokenController extends Controller
{
    /**
     * Revoke an access or refresh token (RFC 7009).
     */
    public function __invoke(Request $request, RevokeToken $revokeToken): Response|JsonResponse
    {
        $clientId = $request->getUser() ?? $request->input('client_id');
        $clientSecret = $request->getPassword() ?? $request->input('client_secret');

        $client = is_string($clientId) ? Client::query()->where('revoked', false)->find($clientId) : null;

        $isAuthenticated = $client !== null && (! $client->confidential()
            || (is_string($clientSecret) && Hash::check($clientSecret, (string) $client->getAttributes()['secret'])));

        if (! $isAuthenticated) {
            return response()->json(['error' => 'invalid_client'], 401);
        }

        if (is_string($token = $request->input('token')) && $token !== '') {
            $revokeToken->handle($client, $token);
        }

        return response()->noContent(200);
    }
}
