<?php

use App\Models\Passport\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function loginServiceAuthorizeUrl(Client $client): string
{
    return route('passport.authorizations.authorize', [
        'client_id' => $client->id,
        'redirect_uri' => 'https://client.test/callback',
        'response_type' => 'code',
        'scope' => 'openid',
        'state' => 'xyz',
    ]);
}

test('the login page shows the client application after an authorize redirect', function () {
    $client = createOAuthClient(['logo_url' => 'https://client.test/logo.png']);

    $this->get(loginServiceAuthorizeUrl($client))
        ->assertRedirect(route('login', ['service' => $client->id]));

    $this->get(route('login', ['service' => $client->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/login')
            ->where('service.name', 'Test Client')
            ->where('service.url', 'https://client.test')
            ->where('service.logo_url', 'https://client.test/logo.png')
        );
});

test('the service query parameter alone is never trusted', function () {
    $client = createOAuthClient();

    $this->get(route('login', ['service' => $client->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/login')
            ->where('service', null)
        );
});

test('a service parameter for another client cannot change the displayed app or the redirect', function () {
    $client = createOAuthClient(['skips_authorization' => true]);
    $authorizeUrl = loginServiceAuthorizeUrl($client);
    $user = User::factory()->create();

    $otherClient = createOAuthClient(['name' => 'Other Client']);

    $this->get($authorizeUrl);

    $this->get(route('login', ['service' => $otherClient->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('service.name', 'Test Client')
            ->where('service.url', 'https://client.test')
        );

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect($authorizeUrl);
});

test('revoked clients do not get a service on the login page', function () {
    $client = createOAuthClient(['revoked' => true]);

    $this->get(loginServiceAuthorizeUrl($client))->assertUnauthorized();

    $this->withSession(['url.intended' => loginServiceAuthorizeUrl($client)])
        ->get(route('login'))
        ->assertInertia(fn (Assert $page) => $page->where('service', null));
});
