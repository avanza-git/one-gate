<?php

namespace App\Actions\Users;

use App\Actions\Tokens\RevokeTokens;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\Token;

final readonly class DeactivateUser
{
    public function __construct(
        private RevokeTokens $revokeTokens,
        private EndUserSessions $endUserSessions,
    ) {}

    /**
     * Disable the account, ending every browser session and revoking all tokens.
     */
    public function handle(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $user->forceFill(['is_active' => false])->save();

            $this->endUserSessions->handle($user);
            $this->revokeTokens->handle(Token::query()->where('user_id', $user->id));
        });
    }
}
