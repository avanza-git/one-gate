<?php

namespace App\Actions\Oidc;

use App\Models\Group;
use App\Models\User;

final readonly class BuildUserClaims
{
    /**
     * Build the scope-gated identity claims for the given user.
     *
     * @param  list<string>  $scopes
     * @return array<non-empty-string, mixed>
     */
    public function handle(User $user, array $scopes): array
    {
        $claims = ['sub' => (string) $user->getAuthIdentifier()];

        if (in_array('profile', $scopes, true)) {
            $claims['name'] = $user->name;
            $claims['preferred_username'] = $user->email;
            $claims['updated_at'] = $user->updated_at->getTimestamp();
        }

        if (in_array('email', $scopes, true)) {
            $claims['email'] = $user->email;
            $claims['email_verified'] = $user->email_verified_at !== null;
        }

        if (in_array('roles', $scopes, true)) {
            $claims['roles'] = $user->allRoleNames();
            $claims['permissions'] = $user->allPermissionNames();
        }

        if (in_array('groups', $scopes, true)) {
            $claims['groups'] = $user->groups()->orderBy('slug')->get()->map(fn (Group $group): string => $group->slug)->all();
        }

        return $claims;
    }
}
