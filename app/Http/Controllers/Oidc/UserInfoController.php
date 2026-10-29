<?php

namespace App\Http\Controllers\Oidc;

use App\Actions\Oidc\BuildUserClaims;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Passport\Passport;

class UserInfoController extends Controller
{
    /**
     * Return claims about the user the access token was issued for.
     */
    public function __invoke(Request $request, BuildUserClaims $buildUserClaims): JsonResponse
    {
        /** @var User $user */
        $user = $request->user('api');
        $token = $user->token();

        if ($token === null || ! $token->can('openid')) {
            return response()->json([
                'error' => 'insufficient_scope',
                'error_description' => 'The access token was not granted the "openid" scope.',
            ], 403);
        }

        $grantedScopes = array_values(array_filter(
            Passport::scopeIds(),
            fn (string $scope): bool => $token->can($scope),
        ));

        return response()->json($buildUserClaims->handle($user, $grantedScopes));
    }
}
