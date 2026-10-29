<?php

namespace App\Listeners;

use App\Oidc\AuthCodeRepository;
use Illuminate\Auth\Events\Login;

class RecordAuthenticationTime
{
    /**
     * Remember when the user authenticated so it can be emitted as the "auth_time" claim.
     */
    public function handle(Login $event): void
    {
        if (request()->hasSession()) {
            request()->session()->put(AuthCodeRepository::AuthTimeSessionKey, now()->getTimestamp());
        }
    }
}
