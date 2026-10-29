<?php

namespace App\Actions\Users;

use App\Models\User;

final readonly class CanAccessPortal
{
    /**
     * Whether the user may use the SSO portal itself (dashboard, settings, admin console).
     *
     * Everyone can still sign in to client applications through SSO.
     */
    public function handle(User $user): bool
    {
        return ! config('sso.portal_superadmin_only') || $user->isSuperAdmin();
    }
}
