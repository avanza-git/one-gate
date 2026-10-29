<?php

namespace App\Actions\Groups;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEventType;
use App\Models\Group;
use Illuminate\Support\Facades\DB;

final readonly class SaveGroup
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    /**
     * @param  array{name: string, slug: string, description?: string|null, roles?: list<int>}  $attributes
     */
    public function handle(Group $group, array $attributes): Group
    {
        return DB::transaction(function () use ($group, $attributes): Group {
            $isNew = ! $group->exists;
            $before = $isNew ? [] : $this->snapshot($group);

            $group->fill([
                'name' => $attributes['name'],
                'slug' => $attributes['slug'],
                'description' => $attributes['description'] ?? null,
            ])->save();
            $group->roles()->sync($attributes['roles'] ?? []);

            if (request()->user() && request()->routeIs('admin.*')) {
                $this->recordAuditEvent->handle($isNew ? AuditEventType::GroupCreated : AuditEventType::GroupUpdated, $group, [
                    'before' => $before,
                    'after' => $this->snapshot($group),
                ]);
            }

            return $group;
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(Group $group): array
    {
        return [
            ...$group->only(['name', 'slug', 'description']),
            'roles' => $group->roles()->orderBy('name')->pluck('name')->all(),
        ];
    }
}
