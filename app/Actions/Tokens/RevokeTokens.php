<?php

namespace App\Actions\Tokens;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\RefreshToken;
use Laravel\Passport\Token;

final readonly class RevokeTokens
{
    /**
     * Revoke every access token (and its refresh token) matching the given query.
     *
     * @param  Builder<Token>  $tokens
     */
    public function handle(Builder $tokens): int
    {
        return DB::transaction(function () use ($tokens): int {
            $tokenIds = $tokens->where('revoked', false)->pluck('id');

            RefreshToken::query()->whereIn('access_token_id', $tokenIds)->update(['revoked' => true]);

            return Token::query()->whereKey($tokenIds)->update(['revoked' => true]);
        });
    }
}
