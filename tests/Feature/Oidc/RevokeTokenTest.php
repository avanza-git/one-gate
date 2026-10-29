<?php

use App\Models\Passport\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Passport\Token;
use Tests\TestCase;

uses(RefreshDatabase::class);

/**
 * Run the auth code flow for a skip-consent client and return the token response.
 *
 * @return array<string, mixed>
 */
function issueTokens(TestCase $test, Client $client): array
{
    $verifier = Str::random(64);

    $location = $test->get(route('passport.authorizations.authorize', [
        'client_id' => $client->id,
        'redirect_uri' => 'https://client.test/callback',
        'response_type' => 'code',
        'scope' => 'openid',
        'state' => 'state',
        'code_challenge' => pkceChallenge($verifier),
        'code_challenge_method' => 'S256',
    ]))->headers->get('Location');

    parse_str((string) parse_url((string) $location, PHP_URL_QUERY), $params);

    return $test->post(route('passport.token'), [
        'grant_type' => 'authorization_code',
        'client_id' => $client->id,
        'client_secret' => $client->plainSecret,
        'redirect_uri' => 'https://client.test/callback',
        'code_verifier' => $verifier,
        'code' => $params['code'],
    ])->json();
}

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    $this->client = createOAuthClient(['skips_authorization' => true]);
});

test('a client can revoke its access token', function () {
    $tokens = issueTokens($this, $this->client);

    $this->post(route('oidc.revoke'), [
        'client_id' => $this->client->id,
        'client_secret' => $this->client->plainSecret,
        'token' => $tokens['access_token'],
    ])->assertOk();

    expect(Token::query()->sole()->revoked)->toBeTrue();
});

test('a client can revoke its refresh token', function () {
    $tokens = issueTokens($this, $this->client);

    $this->post(route('oidc.revoke'), [
        'client_id' => $this->client->id,
        'client_secret' => $this->client->plainSecret,
        'token' => $tokens['refresh_token'],
    ])->assertOk();

    $this->post(route('passport.token'), [
        'grant_type' => 'refresh_token',
        'client_id' => $this->client->id,
        'client_secret' => $this->client->plainSecret,
        'refresh_token' => $tokens['refresh_token'],
    ])->assertStatus(400);
});

test('revocation requires valid client credentials', function () {
    $tokens = issueTokens($this, $this->client);

    $this->post(route('oidc.revoke'), [
        'client_id' => $this->client->id,
        'client_secret' => 'wrong',
        'token' => $tokens['access_token'],
    ])->assertUnauthorized();

    expect(Token::query()->sole()->revoked)->toBeFalse();
});

test('a client cannot revoke tokens belonging to another client', function () {
    $tokens = issueTokens($this, $this->client);
    $otherClient = createOAuthClient();

    $this->post(route('oidc.revoke'), [
        'client_id' => $otherClient->id,
        'client_secret' => $otherClient->plainSecret,
        'token' => $tokens['access_token'],
    ])->assertOk();

    expect(Token::query()->sole()->revoked)->toBeFalse();
});
