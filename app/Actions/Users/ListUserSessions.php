<?php

namespace App\Actions\Users;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final readonly class ListUserSessions
{
    /**
     * @return list<array{id: string, ip_address: string|null, user_agent: string|null, last_active: string, is_current: bool}>
     */
    public function handle(User $user, ?string $currentSessionId = null): array
    {
        if (config('session.driver') !== 'database') {
            return [];
        }

        return array_values(DB::connection(config('session.connection'))
            ->table(config('session.table', 'sessions'))
            ->where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->get(['id', 'ip_address', 'user_agent', 'last_activity'])
            ->map(fn (object $session): array => [
                'id' => (string) $session->id,
                'ip_address' => $session->ip_address === null ? null : (string) $session->ip_address,
                'user_agent' => $session->user_agent === null ? null : (string) $session->user_agent,
                'last_active' => Carbon::createFromTimestamp((int) $session->last_activity)->diffForHumans(),
                'is_current' => $session->id === $currentSessionId,
            ])
            ->all());
    }
}
