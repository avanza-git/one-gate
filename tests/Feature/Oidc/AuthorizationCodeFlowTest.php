<?php

use App\Actions\Oidc\VerifyIdToken;
use App\Models\Group;
use App\Models\Passport\Client;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission as SpatiePermission;
use Tests\TestCase;

uses(RefreshDatabase::class);

/**
 * Approve the consent screen and return the authorization code from the redirect.
 *
 * @param  array<string, string>  $query
 */
function authorizeAndGetCode(TestCase $test, array $query): string
{
    $response = $test->get(route('passport.authorizations.authorize', $query));

    if ($response->isRedirect()) {
        $redirect = $response->headers->get('Location');
    } else {
        $authToken = $response->viewData('page')['props']['authToken'];

        $redirect = $test->post(route('passport.authorizations.approve'), [
            'state' => $query['state'],
            'client_id' => $query['client_id'],
            'auth_token' => $authToken,
        ])->headers->get('Location');
    }

    parse_str((string) parse_url((string) $redirect, PHP_URL_QUERY), $params);

    expect($params['state'])->toBe($query['state']);

    return $params['code'];
}

beforeEach(function () {
    $this->user = User::factory()->create(['email' => 'jane@example.com', 'name' => 'Jane']);
    $this->user->assignRole(Role::factory()->create(['name' => 'editor']));
    $group = Group::factory()->create(['slug' => 'staff']);
    $viewer = Role::factory()->create(['name' => 'viewer']);
    $viewer->givePermissionTo(SpatiePermission::findOrCreate('clients.manage', 'web'));
    $group->roles()->attach($viewer);
    $this->user->groups()->attach($group);
    $this->verifier = Str::random(64);
});

function authorizeQuery(Client $client, string $verifier, string $scope = 'openid profile email roles groups'): array
{
    return [
        'client_id' => $client->id,
        'redirect_uri' => 'https://client.test/callback',
        'response_type' => 'code',
        'scope' => $scope,
        'state' => Str::random(16),
        'nonce' => 'nonce-123',
        'code_challenge' => pkceChallenge($verifier),
        'code_challenge_method' => 'S256',
    ];
}

test('guests are redirected to login from the authorize endpoint', function () {
    $client = createOAuthClient();

    $this->get(route('passport.authorizations.authorize', authorizeQuery($client, $this->verifier)))
        ->assertRedirect(route('login', ['service' => $client->id]));
});

test('the consent screen lists the requested scopes', function () {
    $client = createOAuthClient(['description' => 'A demo app']);

    $this->actingAs($this->user)
        ->get(route('passport.authorizations.authorize', authorizeQuery($client, $this->verifier, 'openid email')))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('oauth/authorize')
            ->where('client.name', 'Test Client')
            ->where('client.description', 'A demo app')
            ->has('scopes', 2)
        );
});

test('first-party clients skip the consent screen', function () {
    $client = createOAuthClient(['skips_authorization' => true]);

    $this->actingAs($this->user)
        ->get(route('passport.authorizations.authorize', authorizeQuery($client, $this->verifier)))
        ->assertRedirectContains('https://client.test/callback?code=');
});

test('a full authorization code flow with pkce issues a valid id token', function () {
    $client = createOAuthClient();
    $this->actingAs($this->user);

    $code = authorizeAndGetCode($this, authorizeQuery($client, $this->verifier));

    $response = $this->post(route('passport.token'), [
        'grant_type' => 'authorization_code',
        'client_id' => $client->id,
        'client_secret' => $client->plainSecret,
        'redirect_uri' => 'https://client.test/callback',
        'code_verifier' => $this->verifier,
        'code' => $code,
    ])->assertOk()->assertJsonStructure(['access_token', 'refresh_token', 'id_token', 'expires_in']);

    $idToken = app(VerifyIdToken::class)->handle($response->json('id_token'));

    expect($idToken)->not->toBeNull()
        ->and($idToken->claims()->get('aud'))->toBe([$client->id])
        ->and($idToken->claims()->get('sub'))->toBe((string) $this->user->id)
        ->and($idToken->claims()->get('nonce'))->toBe('nonce-123')
        ->and($idToken->claims()->get('email'))->toBe('jane@example.com')
        ->and($idToken->claims()->get('name'))->toBe('Jane')
        ->and($idToken->claims()->get('roles'))->toBe(['editor', 'viewer'])
        ->and($idToken->claims()->get('permissions'))->toBe(['clients.manage'])
        ->and($idToken->claims()->get('groups'))->toBe(['staff'])
        ->and($idToken->claims()->has('at_hash'))->toBeTrue()
        ->and($idToken->headers()->get('kid'))->not->toBeEmpty();

    $this->get(route('oidc.userinfo'), ['Authorization' => 'Bearer '.$response->json('access_token')])
        ->assertOk()
        ->assertJson(['sub' => (string) $this->user->id, 'email' => 'jane@example.com', 'groups' => ['staff']]);

    $refreshed = $this->post(route('passport.token'), [
        'grant_type' => 'refresh_token',
        'client_id' => $client->id,
        'client_secret' => $client->plainSecret,
        'refresh_token' => $response->json('refresh_token'),
    ])->assertOk();

    $refreshedIdToken = app(VerifyIdToken::class)->handle($refreshed->json('id_token'));

    expect($refreshedIdToken)->not->toBeNull()
        ->and($refreshedIdToken->claims()->has('nonce'))->toBeFalse();
});

test('a public client can exchange a code using only pkce', function () {
    $client = createOAuthClient(confidential: false);
    $this->actingAs($this->user);

    $code = authorizeAndGetCode($this, authorizeQuery($client, $this->verifier, 'openid'));

    $this->post(route('passport.token'), [
        'grant_type' => 'authorization_code',
        'client_id' => $client->id,
        'redirect_uri' => 'https://client.test/callback',
        'code_verifier' => $this->verifier,
        'code' => $code,
    ])->assertOk()->assertJsonStructure(['access_token', 'id_token']);
});

test('the code exchange fails with the wrong pkce verifier', function () {
    $client = createOAuthClient();
    $this->actingAs($this->user);

    $code = authorizeAndGetCode($this, authorizeQuery($client, $this->verifier));

    $this->post(route('passport.token'), [
        'grant_type' => 'authorization_code',
        'client_id' => $client->id,
        'client_secret' => $client->plainSecret,
        'redirect_uri' => 'https://client.test/callback',
        'code_verifier' => Str::random(64),
        'code' => $code,
    ])->assertStatus(400)->assertJson(['error' => 'invalid_grant']);
});

test('no id token is issued without the openid scope', function () {
    $client = createOAuthClient();
    $this->actingAs($this->user);

    $code = authorizeAndGetCode($this, authorizeQuery($client, $this->verifier, 'email'));

    $response = $this->post(route('passport.token'), [
        'grant_type' => 'authorization_code',
        'client_id' => $client->id,
        'client_secret' => $client->plainSecret,
        'redirect_uri' => 'https://client.test/callback',
        'code_verifier' => $this->verifier,
        'code' => $code,
    ])->assertOk();

    expect($response->json())->not->toHaveKey('id_token');

    $this->get(route('oidc.userinfo'), ['Authorization' => 'Bearer '.$response->json('access_token')])
        ->assertForbidden();
});
