<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class EnsureAuditConnections
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethodSafe()) {
            $default = DB::connection()->getName();
            $connections = ['audit' => config('passport.connection')];
            if (config('session.driver') === 'database') {
                $connections['sessions'] = config('session.connection');
            }
            foreach ($connections as $field => $connection) {
                if ($connection !== null && $connection !== $default) {
                    throw ValidationException::withMessages([
                        $field => 'Audited administrative changes require OAuth data and database sessions to use the default database connection.',
                    ]);
                }
            }
        }

        return $next($request);
    }
}
