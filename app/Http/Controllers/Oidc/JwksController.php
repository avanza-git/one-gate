<?php

namespace App\Http\Controllers\Oidc;

use App\Http\Controllers\Controller;
use App\Oidc\SigningKey;
use Illuminate\Http\JsonResponse;

class JwksController extends Controller
{
    /**
     * Public keys used to verify ID and access token signatures.
     */
    public function __invoke(SigningKey $signingKey): JsonResponse
    {
        return response()
            ->json(['keys' => [$signingKey->toJwk()]])
            ->header('Cache-Control', 'public, max-age=3600');
    }
}
