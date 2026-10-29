<?php

use App\Actions\Oidc\IssueIdToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Token;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->client = createOAuthClient(['post_logout_redirect_uris' => ['https://client.test/logged-out']]);
    $this->idToken = app(IssueIdToken::class)->handle($this->user, $this->client->id, ['openid']);
});

test('logout ends the session, revokes client tokens and redirects with state', function () {
    $token = Token::query()->forceCreate([
        'id' => 'token-1',
        'user_id' => $this->user->id,
        'client_id' => $this->client->id,
        'scopes' => ['openid'],
        'revoked' => false,
        'expires_at' => now()->addHour(),
    ]);

    $this->actingAs($this->user)
        ->get(route('oidc.logout', [
            'id_token_hint' => $this->idToken,
            'post_logout_redirect_uri' => 'https://client.test/logged-out',
            'state' => 'abc',
        ]))
        ->assertRedirect('https://client.test/logged-out?state=abc');

    $this->assertGuest();
    expect($token->fresh()->revoked)->toBeTrue();
});

test('logout without a redirect uri sends the user to the login page', function () {
    $this->actingAs($this->user)
        ->get(route('oidc.logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('an unregistered post logout redirect uri is rejected', function () {
    $this->actingAs($this->user)
        ->get(route('oidc.logout', [
            'id_token_hint' => $this->idToken,
            'post_logout_redirect_uri' => 'https://evil.test',
        ]))
        ->assertStatus(400);

    $this->assertAuthenticatedAs($this->user);
});

test('an invalid id token hint is rejected', function () {
    $this->actingAs($this->user)
        ->get(route('oidc.logout', ['id_token_hint' => 'not-a-token']))
        ->assertStatus(400);

    $this->assertAuthenticatedAs($this->user);
});
