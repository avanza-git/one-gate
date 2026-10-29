<?php

namespace App\Http\Middleware;

use App\Actions\Users\CanAccessPortal;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperAdminPortalAccess
{
    public function __construct(private CanAccessPortal $canAccessPortal) {}

    /**
     * Sign out users who may only use SSO for client applications (covers passkey logins and existing sessions).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && ! $this->canAccessPortal->handle($user)) {
            $request->attributes->set('audit.reason', 'portal_access_denied');
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => __('Only superadmins can sign in to the SSO portal.'),
            ]);
        }

        return $next($request);
    }
}
