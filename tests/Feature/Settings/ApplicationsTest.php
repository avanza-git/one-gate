<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Passport\Token;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->client = createOAuthClient(['name' => 'Wiki']);
    $this->token = Token::query()->forceCreate([
        'id' => 'token-1', 'user_id' => $this->user->id, 'client_id' => $this->client->id,
        'scopes' => ['openid', 'email'], 'revoked' => false, 'expires_at' => now()->addHour(),
    ]);
});

test('users see the applications they have authorized', function () {
    $this->actingAs($this->user)
        ->get(route('applications.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/applications')
            ->has('applications', 1)
            ->where('applications.0.name', 'Wiki')
            ->where('applications.0.url', 'https://client.test')
            ->where('applications.0.scopes', ['openid', 'email']));
});

test('the dashboard lists authorized applications', function () {
    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->has('applications', 1));
});

test('users can revoke an application', function () {
    $this->actingAs($this->user)
        ->delete(route('applications.destroy', $this->client))
        ->assertRedirect(route('applications.index'));

    expect($this->token->fresh()->revoked)->toBeTrue();
});

test('users cannot revoke tokens belonging to someone else', function () {
    $this->actingAs(User::factory()->create())
        ->delete(route('applications.destroy', $this->client));

    expect($this->token->fresh()->revoked)->toBeFalse();
});
