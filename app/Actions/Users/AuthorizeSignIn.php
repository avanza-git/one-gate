<?php

namespace App\Actions\Users;

use App\Actions\Oidc\ResolveAuthorizingClient;
use App\Models\User;
use Illuminate\Validation\ValidationException;

final readonly class AuthorizeSignIn
{
    public function __construct(private CanAccessPortal $canAccessPortal, private ResolveAuthorizingClient $resolveClient) {}

    public function handle(User $user): void
    {
        $request = request();
        $reason = null;
        $message = null;
        if (! $user->is_active) {
            $reason = 'account_disabled';
            $message = __('This account has been disabled.');
        } elseif (! $this->canAccessPortal->handle($user)
            && $this->resolveClient->handle($request->hasSession() ? $request->session()->get('url.intended') : null) === null) {
            $reason = 'portal_access_denied';
            $message = __('Only superadmins can sign in to the SSO portal.');
        }
        if ($reason !== null) {
            $request->attributes->set('audit.reason', $reason);
            $request->attributes->set('audit.rejected_user', $user);
            throw ValidationException::withMessages(['email' => $message]);
        }
    }
}
