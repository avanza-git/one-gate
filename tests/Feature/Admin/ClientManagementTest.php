<?php

use App\Enums\Permission;
use App\Models\Passport\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Support\SessionKey;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Passport\Token;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create();
    $this->admin->assignRole(createSuperAdminRole());
});

test('non admins cannot access the admin area', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.clients.index'))
        ->assertForbidden();
});

test('the clients permission alone grants access to clients but not users', function () {
    $user = createUserWithPermissions(Permission::ManageClients);

    $this->actingAs($user)->get(route('admin.clients.index'))->assertOk();
    $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
});

test('admins can list clients', function () {
    createOAuthClient(['name' => 'Listed']);

    $this->actingAs($this->admin)
        ->get(route('admin.clients.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/clients/index')
            ->has('clients', 1)
            ->where('clients.0.name', 'Listed'));
});

test('admins can create a confidential client and see its secret once', function () {
    $response = $this->actingAs($this->admin)->post(route('admin.clients.store'), [
        'name' => 'Billing',
        'confidential' => true,
        'redirect_uris' => "https://billing.test/callback\nhttps://billing.test/alt",
        'post_logout_redirect_uris' => 'https://billing.test/',
        'skips_authorization' => true,
    ]);

    $client = Client::query()->where('name', 'Billing')->sole();

    $response->assertRedirect(route('admin.clients.edit', $client))->assertInertiaFlash('clientSecret');

    $secret = session(SessionKey::FLASH_DATA)['clientSecret'];

    expect(Hash::check($secret, $client->getAttributes()['secret']))->toBeTrue();

    expect($client->redirect_uris)->toBe(['https://billing.test/callback', 'https://billing.test/alt'])
        ->and($client->post_logout_redirect_uris)->toBe(['https://billing.test/'])
        ->and($client->skips_authorization)->toBeTrue()
        ->and($client->confidential())->toBeTrue();
});

test('admins can create a public client', function () {
    $this->actingAs($this->admin)->post(route('admin.clients.store'), [
        'name' => 'SPA',
        'confidential' => false,
        'redirect_uris' => 'http://localhost:3000/callback',
    ])->assertSessionHasNoErrors();

    expect(Client::query()->where('name', 'SPA')->sole()->confidential())->toBeFalse();
});

test('client redirect uris must be valid urls', function () {
    $this->actingAs($this->admin)->post(route('admin.clients.store'), [
        'name' => 'Broken',
        'redirect_uris' => 'not a url',
    ])->assertSessionHasErrors('redirect_uris.0');
});

test('admins can update a client', function () {
    $client = createOAuthClient();

    $this->actingAs($this->admin)->put(route('admin.clients.update', $client), [
        'name' => 'Renamed',
        'redirect_uris' => 'https://new.test/callback',
    ])->assertRedirect(route('admin.clients.edit', $client));

    expect($client->fresh())
        ->name->toBe('Renamed')
        ->redirect_uris->toBe(['https://new.test/callback']);
});

test('admins can regenerate a client secret', function () {
    $client = createOAuthClient();
    $oldHash = $client->getAttributes()['secret'];

    $this->actingAs($this->admin)
        ->post(route('admin.clients.secret', $client))
        ->assertInertiaFlash('clientSecret');

    expect($client->fresh()->getAttributes()['secret'])->not->toBe($oldHash);
});

test('deleting a client revokes it and its tokens', function () {
    $client = createOAuthClient();
    $token = Token::query()->forceCreate([
        'id' => 'token-1', 'user_id' => $this->admin->id, 'client_id' => $client->id,
        'scopes' => [], 'revoked' => false, 'expires_at' => now()->addHour(),
    ]);

    $this->actingAs($this->admin)
        ->delete(route('admin.clients.destroy', $client))
        ->assertRedirect(route('admin.clients.index'));

    expect($client->fresh()->revoked)->toBeTrue()
        ->and($token->fresh()->revoked)->toBeTrue();
});
