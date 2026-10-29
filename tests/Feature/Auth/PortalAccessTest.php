<?php

use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['sso.portal_superadmin_only' => true]);

    $this->staff = User::factory()->create();
    $this->superAdmin = User::factory()->create()->assignRole(createSuperAdminRole());
});

test('staff cannot sign in to the portal directly', function () {
    $this->post(route('login.store'), ['email' => $this->staff->email, 'password' => 'password'])
        ->assertSessionHasErrors(['email' => 'Only superadmins can sign in to the SSO portal.']);

    $this->assertGuest();
});

test('superadmins can sign in to the portal', function () {
    $this->post(route('login.store'), ['email' => $this->superAdmin->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($this->superAdmin);
    $this->get(route('dashboard'))->assertOk();
});

test('superadmins via a group can use the portal', function () {
    $member = User::factory()->create();
    $group = Group::factory()->create();
    $group->roles()->attach($this->superAdmin->roles->first());
    $member->groups()->attach($group);

    $this->actingAs($member)->get(route('dashboard'))->assertOk();
});

test('staff can sign in when a client application sends them to authorize', function () {
    $client = createOAuthClient(['skips_authorization' => true]);
    $authorizeUrl = route('passport.authorizations.authorize', [
        'client_id' => $client->id,
        'redirect_uri' => 'https://client.test/callback',
        'response_type' => 'code',
        'scope' => 'openid',
        'state' => 'xyz',
    ]);

    $this->get($authorizeUrl)->assertRedirect(route('login', ['service' => $client->id]));

    $this->post(route('login.store'), ['email' => $this->staff->email, 'password' => 'password'])
        ->assertRedirect($authorizeUrl);

    $this->assertAuthenticatedAs($this->staff);

    $this->get($authorizeUrl)->assertRedirectContains('https://client.test/callback?code=');
});

test('staff with an existing session are signed out of the portal', function (string $routeName) {
    $this->actingAs($this->staff)
        ->get(route($routeName))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
})->with(['dashboard', 'profile.edit', 'applications.index', 'admin.clients.index']);

test('the restriction can be disabled for debugging', function () {
    config(['sso.portal_superadmin_only' => false]);

    $this->post(route('login.store'), ['email' => $this->staff->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard'));

    $this->get(route('dashboard'))->assertOk();
});

test('public registration is disabled', function () {
    config(['sso.registration_enabled' => false]);

    $this->get(route('register'))->assertNotFound();

    $this->post(route('register.store'), [
        'name' => 'Intruder',
        'email' => 'intruder@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertNotFound();

    expect(User::query()->where('email', 'intruder@example.com')->exists())->toBeFalse();
});

test('the rename migration turns the legacy admin role into superadmin', function () {
    $this->superAdmin->roles()->first()->update(['name' => 'admin']);

    $migration = require database_path('migrations/2026_10_29_132759_rename_admin_role_to_superadmin.php');
    $migration->up();

    expect($this->superAdmin->fresh()->isSuperAdmin())->toBeTrue();
});
