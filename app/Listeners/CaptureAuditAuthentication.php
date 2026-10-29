<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Laravel\Fortify\Events\TwoFactorAuthenticationChallenged;

class CaptureAuditAuthentication
{
    public function handle(Login|Logout|TwoFactorAuthenticationChallenged $event): void
    {
        $key = match (true) {
            $event instanceof Login => 'audit.login_user',
            $event instanceof Logout => 'audit.logout_user',
            default => 'audit.challenge_user',
        };
        request()->attributes->set($key, $event->user);
    }
}
