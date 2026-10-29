<?php

namespace App\Actions\Users;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class SaveUser
{
    public function __construct(private DeactivateUser $deactivateUser) {}

    /**
     * Create or update a user along with their role and group memberships.
     *
     * @param  array{name: string, email: string, password?: string|null, is_active: bool, email_verified?: bool, roles?: list<int>, groups?: list<int>}  $attributes
     */
    public function handle(User $user, array $attributes): User
    {
        return DB::transaction(function () use ($user, $attributes): User {
            $wasActive = $user->exists ? $user->is_active : true;

            $user->fill([
                'name' => $attributes['name'],
                'email' => $attributes['email'],
                'is_active' => $attributes['is_active'],
            ]);

            if (! empty($attributes['password'])) {
                $user->password = $attributes['password'];
            }

            if (array_key_exists('email_verified', $attributes)) {
                $user->email_verified_at = $attributes['email_verified'] ? ($user->email_verified_at ?? now()) : null;
            }

            $user->save();

            $user->syncRoles(Role::query()->whereKey($attributes['roles'] ?? [])->get());
            $user->groups()->sync($attributes['groups'] ?? []);

            if ($wasActive && ! $user->is_active) {
                $this->deactivateUser->handle($user);
            }

            return $user;
        });
    }
}
