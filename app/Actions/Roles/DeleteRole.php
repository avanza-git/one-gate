<?php

namespace App\Actions\Roles;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEventType;
use App\Models\Role;
use Illuminate\Support\Facades\DB;

final readonly class DeleteRole
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    public function handle(Role $role): void
    {
        abort_if($role->name === Role::SuperAdmin, 422, __('The superadmin role cannot be deleted.'));

        DB::transaction(function () use ($role): void {
            if (request()->user() && request()->routeIs('admin.*')) {
                $this->recordAuditEvent->handle(AuditEventType::RoleDeleted, $role, [
                    'before' => [
                        ...$role->only(['name', 'description']),
                        'permissions' => $role->permissions()->orderBy('name')->pluck('name')->all(),
                    ],
                ]);
            }

            $role->delete();
        });
    }
}
