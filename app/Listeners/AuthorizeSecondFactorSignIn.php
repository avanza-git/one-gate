<?php

namespace App\Listeners;

use App\Actions\Users\AuthorizeSignIn;
use Laravel\Fortify\Events\ValidTwoFactorAuthenticationCodeProvided;

class AuthorizeSecondFactorSignIn
{
    public function __construct(private AuthorizeSignIn $authorizeSignIn) {}

    public function handle(ValidTwoFactorAuthenticationCodeProvided $event): void
    {
        $this->authorizeSignIn->handle($event->user);
    }
}
