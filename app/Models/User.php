<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property bool $is_active
 * @property CarbonInterface|null $email_verified_at
 * @property CarbonInterface $updated_at
 */
#[Fillable(['name', 'email', 'password', 'is_active'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, OAuthenticatable, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsToMany<Group, $this>
     */
    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class);
    }

    /**
     * Roles assigned directly (via Spatie) or inherited through the user's groups.
     *
     * @return Collection<int, Role>
     */
    public function allRoles(): Collection
    {
        return Role::query()
            ->where(fn (Builder $query) => $query
                ->whereHas('users', fn (Builder $query) => $query->whereKey($this->getKey()))
                ->orWhereHas('groups.users', fn (Builder $query) => $query->whereKey($this->getKey())))
            ->orderBy('name')
            ->get();
    }

    /**
     * Names of every role the user holds, including those inherited from groups.
     *
     * @return list<string>
     */
    public function allRoleNames(): array
    {
        return array_values($this->allRoles()
            ->map(fn (Role $role): string => $role->name)
            ->all());
    }

    public function isSuperAdmin(): bool
    {
        return in_array(Role::SuperAdmin, $this->allRoleNames(), true);
    }

    /**
     * Names of every permission granted directly, through roles, or through group roles.
     *
     * @return list<string>
     */
    public function allPermissionNames(): array
    {
        $rolePermissions = Permission::query()
            ->whereHas('roles', fn ($query) => $query->whereKey($this->allRoles()->pluck('id')))
            ->pluck('name');

        return array_values($this->getDirectPermissions()
            ->pluck('name')
            ->merge($rolePermissions)
            ->map(fn (mixed $name): string => (string) $name)
            ->unique()
            ->sort()
            ->values()
            ->all());
    }
}
