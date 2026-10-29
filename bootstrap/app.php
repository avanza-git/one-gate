<?php

use App\Actions\Oidc\ResolveAuthorizingClient;
use App\Exceptions\AuditWriteFailed;
use App\Http\Middleware\AuditAuthentication;
use App\Http\Middleware\EnsureSuperAdminPortalAccess;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::group([], __DIR__.'/../routes/oidc.php');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->appendToPriorityList(StartSession::class, AuditAuthentication::class);

        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->redirectGuestsTo(function (Request $request): string {
            $client = $request->routeIs('passport.authorizations.authorize')
                ? app(ResolveAuthorizingClient::class)->handle($request->fullUrl())
                : null;

            return $client !== null ? route('login', ['service' => $client->id]) : route('login');
        });

        $middleware->alias([
            'portal' => EnsureSuperAdminPortalAccess::class,
        ]);

        $middleware->web(append: [
            AuditAuthentication::class,
            EnsureUserIsActive::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (AuditWriteFailed $exception, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 503);
            }

            return response($exception->getMessage(), 503);
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
