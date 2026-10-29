<?php

namespace App\Actions\Roles;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEventType;
use App\Enums\Permission;
use App\Models\Role;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Contracts\Permission as PermissionContract;
use Spatie\Permission\Models\Permission as PermissionModel;

final readonly class SaveRole
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    /**
     * Create or update a role and sync its permissions.
     *
     * @param  array{name: string, description?: string|null, permissions?: list<string>}  $attributes
     */
    public function handle(Role $role, array $attributes): Role
    {
        return DB::transaction(function () use ($role, $attributes): Role {
            $isNew = ! $role->exists;
            $before = $isNew ? [] : $this->snapshot($role);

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

            if (request()->user() && request()->routeIs('admin.*')) {
                $this->recordAuditEvent->handle($isNew ? AuditEventType::RoleCreated : AuditEventType::RoleUpdated, $role, [
                    'before' => $before,
                    'after' => $this->snapshot($role),
                ]);
            }

            return $role;
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(Role $role): array
    {
        return [
            ...$role->only(['name', 'description']),
            'permissions' => $role->permissions()->orderBy('name')->pluck('name')->all(),
        ];
    }
}
