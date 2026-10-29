<?php

namespace App\Actions\Roles;

use App\Enums\Permission;
use App\Models\Role;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Contracts\Permission as PermissionContract;
use Spatie\Permission\Models\Permission as PermissionModel;

final readonly class SaveRole
{
    /**
     * Create or update a role and sync its permissions.
     *
     * @param  array{name: string, description?: string|null, permissions?: list<string>}  $attributes
     */
    public function handle(Role $role, array $attributes): Role
    {
        return DB::transaction(function () use ($role, $attributes): Role {
            $role->fill([
                'name' => $attributes['name'],
                'description' => $attributes['description'] ?? null,
            ]);
            $role->guard_name = 'web';
            $role->save();

            $permissions = array_map(
                fn (string $name): PermissionContract => PermissionModel::findOrCreate(Permission::from($name)->value, 'web'),
                $attributes['permissions'] ?? [],
            );

            $role->syncPermissions($permissions);

            return $role;
        });
    }
}
