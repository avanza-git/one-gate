<?php

namespace App\Actions\Groups;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEventType;
use App\Models\Group;
use Illuminate\Support\Facades\DB;

final readonly class DeleteGroup
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    public function handle(Group $group): void
    {
        DB::transaction(function () use ($group): void {
            if (request()->user() && request()->routeIs('admin.*')) {
                $this->recordAuditEvent->handle(AuditEventType::GroupDeleted, $group, [
                    'before' => [
                        ...$group->only(['name', 'slug', 'description']),
                        'roles' => $group->roles()->orderBy('name')->pluck('name')->all(),
                    ],
                ]);
            }

            $group->delete();
        });
    }
}
