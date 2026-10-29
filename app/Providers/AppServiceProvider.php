<?php

namespace App\Providers;

use App\Enums\Permission;
use App\Models\Passport\AuthCode;
use App\Models\Passport\Client;
use App\Models\User;
use App\Oidc\AuthCodeGrant;
use App\Oidc\AuthCodeRepository;
use App\Oidc\IdTokenResponse;
use App\Oidc\SigningKey;
use Carbon\CarbonImmutable;
use DateInterval;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Laravel\Passport\Bridge\AuthCodeRepository as PassportAuthCodeRepository;
use Laravel\Passport\Bridge\RefreshTokenRepository;
use Laravel\Passport\Passport;
use Laravel\Passport\Scope;
use League\OAuth2\Server\AuthorizationServer;
use Symfony\Component\HttpFoundation\Response;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        Passport::$deviceCodeGrantEnabled = false;

        $this->app->singleton(SigningKey::class);
        $this->app->bind(PassportAuthCodeRepository::class, AuthCodeRepository::class);

        $this->app->extend(AuthorizationServer::class, function (AuthorizationServer $server): AuthorizationServer {
            $grant = new AuthCodeGrant(
                $this->app->make(AuthCodeRepository::class),
                $this->app->make(RefreshTokenRepository::class),
                new DateInterval('PT10M'),
            );

            $grant->setRefreshTokenTTL(Passport::refreshTokensExpireIn());

            $server->enableGrantType($grant, Passport::tokensExpireIn());

            return $server;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configurePassport();

        // Spatie only checks direct and role permissions; this adds permissions inherited through groups.
        Gate::before(fn (User $user, string $ability): ?bool => Permission::tryFrom($ability) !== null
            && in_array($ability, $user->allPermissionNames(), true) ? true : null);

        Gate::define('viewLogViewer', fn (?User $user): bool => app()->environment(['local', 'testing'])
            && $user !== null
            && $user->is_active
            && $user->isSuperAdmin());

        Gate::define('viewAuditTrail', fn (User $user): bool => $user->is_active && $user->isSuperAdmin());
    }

    /**
     * Configure Passport as an OpenID Connect provider.
     */
    protected function configurePassport(): void
    {
        Passport::useClientModel(Client::class);
        Passport::useAuthCodeModel(AuthCode::class);
        Passport::useAuthorizationServerResponseType(new IdTokenResponse);

        Passport::tokensCan(config('oidc.scopes'));
        Passport::setDefaultScope(['openid']);

        Passport::tokensExpireIn(now()->addMinutes(config('oidc.access_token_ttl')));
        Passport::refreshTokensExpireIn(now()->addMinutes(config('oidc.refresh_token_ttl')));

        Passport::authorizationView(fn (array $parameters): Response => $this->renderConsentScreen(
            $parameters['request'],
            $parameters['client'],
            $parameters['scopes'],
            $parameters['authToken'],
        ));
    }

    /**
     * Render the OAuth consent screen, remembering the OIDC nonce for the approval request.
     *
     * @param  array<int, Scope>  $scopes
     */
    protected function renderConsentScreen(Request $request, Client $client, array $scopes, string $authToken): Response
    {
        $request->session()->put(AuthCodeRepository::NonceSessionKey, $request->query('nonce'));

        return Inertia::render('oauth/authorize', [
            'client' => [
                'id' => $client->id,
                'name' => $client->name,
                'description' => $client->description,
                'logo_url' => $client->logo_url,
            ],
            'scopes' => array_map(fn (Scope $scope): array => [
                'id' => $scope->id,
                'description' => $scope->description,
            ], array_values($scopes)),
            'authToken' => $authToken,
            'state' => $request->query('state'),
            'csrfToken' => csrf_token(),
        ])->toResponse($request);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
