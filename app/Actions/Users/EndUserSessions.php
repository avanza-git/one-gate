<?php

namespace App\Actions\Users;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class EndUserSessions
{
    /**
     * Delete the user's browser sessions, optionally keeping one (e.g. the current session).
     */
    public function handle(User $user, ?string $exceptSessionId = null): int
    {
        if (config('session.driver') !== 'database') {
            return 0;
        }

        if (request()->user() && request()->routeIs('admin.*')
            && DB::connection(config('session.connection'))->getName() !== DB::connection()->getName()) {
            throw ValidationException::withMessages([
                'sessions' => __('Admin session changes require sessions and audit events to use the same database connection.'),
            ]);
        }

        return DB::connection(config('session.connection'))
            ->table(config('session.table', 'sessions'))
            ->where('user_id', $user->id)
            ->when($exceptSessionId, fn ($query) => $query->where('id', '!=', $exceptSessionId))
            ->delete();
    }
}
