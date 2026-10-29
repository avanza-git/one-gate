<?php

namespace App\Http\Middleware;

use App\Actions\Audit\RecordAuditEvent;
use App\Actions\Oidc\ResolveAuthorizingClient;
use App\Enums\AuditEventType;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class AuditAuthentication
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set('audit.request_id', (string) Str::uuid());
        $initialUser = $request->user();
        $pendingUser = $request->hasSession() ? $request->session()->get('login.id') : null;
        if ($request->hasSession()) {
            try {
                $request->attributes->set('audit.client', app(ResolveAuthorizingClient::class)->handle($request->session()->get('url.intended')));
            } catch (Throwable) {
                // Recording must not prevent authentication when the audit context is unavailable.
            }
        }
        $status = 500;
        try {
            $response = $next($request);
            $status = $response->getStatusCode();

            return $response;
        } catch (Throwable $exception) {
            $status = $exception instanceof ValidationException ? 422 : ($exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : 500);
            throw $exception;
        } finally {
            try {
                $this->record($request, $initialUser instanceof User ? $initialUser : null, $pendingUser, $status);
            } catch (Throwable $exception) {
                try {
                    Log::error('Authentication audit recording failed.', ['exception_type' => $exception::class]);
                } catch (Throwable) {
                    error_log('Authentication audit recording and fallback logging failed.');
                }
            }
        }
    }

    private function record(Request $request, ?User $initialUser, mixed $pendingUser, int $status): void
    {
        $writer = app(RecordAuditEvent::class);
        $loggedOut = $request->attributes->get('audit.logout_user');
        if ($loggedOut instanceof User) {
            $request->attributes->set('audit.actor', $loggedOut);
            $writer->handle(AuditEventType::Logout, $loggedOut, [], 'success', $request->attributes->get('audit.reason', $request->routeIs('logout') ? 'user_requested' : 'session_ended'));
        }

        $loginAttempt = $initialUser === null && $request->isMethod('POST') && $request->routeIs('login.store', 'two-factor.login.store', 'passkey.login');
        $loginUser = $request->attributes->get('audit.login_user');
        if (! $loginAttempt) {
            if ($loginUser instanceof User && $status < 400 && $request->user() !== null) {
                $request->attributes->set('audit.actor', $loginUser);
                $writer->handle(AuditEventType::LoginSucceeded, $loginUser, ['method' => $initialUser !== null ? 'remember_cookie' : 'session']);
            }

            return;
        }
        $method = $request->routeIs('passkey.login') ? 'passkey' : ($request->routeIs('two-factor.login.store') ? 'two_factor' : 'password');
        $user = $request->attributes->get('audit.login_user');
        $metadata = ['method' => $method];
        if ($request->filled('email') && is_string($request->input('email'))) {
            $metadata['attempted_email'] = Str::limit(Str::lower($request->string('email')->toString()), 254, '');
        }
        if ($user instanceof User && $status < 400 && $request->user() !== null) {
            $request->attributes->set('audit.actor', $user);
            $writer->handle(AuditEventType::LoginSucceeded, $user, $metadata);
        } elseif ($status < 400 && $request->attributes->get('audit.challenge_user') instanceof User && $method === 'password') {
            $request->attributes->set('audit.actor', null);
            $writer->handle(AuditEventType::LoginChallenged, $request->attributes->get('audit.challenge_user'), $metadata, 'pending', 'two_factor_required');
        } else {
            $target = $method === 'two_factor' && $pendingUser !== null ? User::find($pendingUser) : $request->attributes->get('audit.rejected_user');
            $request->attributes->set('audit.actor', null);
            $reason = $request->attributes->get('audit.reason', $status === 429 ? 'rate_limited' : ($status >= 500 ? 'server_error' : 'invalid_credentials'));
            $writer->handle(AuditEventType::LoginFailed, $target instanceof User ? $target : null, $metadata, 'failure', $reason);
        }
    }
}
