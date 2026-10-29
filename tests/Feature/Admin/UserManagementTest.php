<?php

use App\Enums\Permission;
use App\Models\Group;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Passport\Token;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->adminRole = createSuperAdminRole();
    $this->admin = User::factory()->create()->assignRole($this->adminRole);
});

test('admins can search users', function () {
    User::factory()->create(['name' => 'Zed Findme']);
    User::factory()->create(['name' => 'Other']);

    $this->actingAs($this->admin)
        ->get(route('admin.users.index', ['search' => 'Findme']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/users/index')
            ->has('users.data', 1)
            ->where('users.data.0.name', 'Zed Findme'));
});

test('admins can create a user with roles and groups', function () {
    $role = Role::factory()->create();
    $group = Group::factory()->create();

    $this->actingAs($this->admin)->post(route('admin.users.store'), [
        'name' => 'New Person',
        'email' => 'new@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'is_active' => true,
        'email_verified' => true,
        'roles' => [$role->id],
        'groups' => [$group->id],
    ])->assertSessionHasNoErrors();

    $user = User::query()->where('email', 'new@example.com')->sole();

    expect($user->roles->pluck('id')->all())->toBe([$role->id])
        ->and($user->groups->pluck('id')->all())->toBe([$group->id])
        ->and($user->email_verified_at)->not->toBeNull();
});

test('deactivating a user ends their sessions and revokes their tokens', function () {
    $user = User::factory()->create();
    $client = createOAuthClient();
    $token = Token::query()->forceCreate([
        'id' => 'token-1', 'user_id' => $user->id, 'client_id' => $client->id,
        'scopes' => [], 'revoked' => false, 'expires_at' => now()->addHour(),
    ]);
    config(['session.driver' => 'database']);
    DB::table('sessions')->insert([
        'id' => 'session-1', 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->timestamp,
    ]);

    $this->actingAs($this->admin)->put(route('admin.users.update', $user), [
        'name' => $user->name,
        'email' => $user->email,
        'is_active' => false,
    ])->assertSessionHasNoErrors();

    expect($user->fresh()->is_active)->toBeFalse()
        ->and($token->fresh()->revoked)->toBeTrue()
        ->and(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(0);
});

test('admins cannot disable their own account', function () {
    $this->actingAs($this->admin)->put(route('admin.users.update', $this->admin), [
        'name' => $this->admin->name,
        'email' => $this->admin->email,
        'is_active' => false,
        'roles' => [$this->adminRole->id],
    ])->assertSessionHasErrors('is_active');
});

test('disabled users cannot log in', function () {
    $user = User::factory()->inactive()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('permissions inherited through group roles grant access', function () {
    $user = User::factory()->create();
    $group = Group::factory()->create();
    $group->roles()->attach($this->adminRole);
    $user->groups()->attach($group);

    $this->actingAs($user)->get(route('admin.users.index'))->assertOk();
});

test('the shared props expose permissions inherited through groups', function () {
    $user = User::factory()->create();
    $group = Group::factory()->create();
    $group->roles()->attach($this->adminRole);
    $user->groups()->attach($group);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.permissions', ['clients.manage', 'groups.manage', 'roles.manage', 'users.manage']));
});

test('admins can create roles with permissions', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.roles.store'), [
            'name' => 'Client Managers',
            'permissions' => [Permission::ManageClients->value],
        ])
        ->assertRedirect(route('admin.roles.index'));

    $role = Role::findByName('client-managers', 'web');

    expect($role->permissions->pluck('name')->all())->toBe(['clients.manage']);

    $member = User::factory()->create()->assignRole($role);

    $this->actingAs($member)->get(route('admin.clients.index'))->assertOk();
    $this->actingAs($member)->get(route('admin.roles.index'))->assertForbidden();
});

test('role permissions must be known permissions', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.roles.store'), ['name' => 'Bad', 'permissions' => ['launch.missiles']])
        ->assertSessionHasErrors('permissions.0');
});

test('the admin role cannot be renamed', function () {
    $this->actingAs($this->admin)
        ->put(route('admin.roles.update', $this->adminRole), ['name' => 'root'])
        ->assertSessionHasErrors('name');
});

test('admins can manage roles and groups', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.roles.store'), ['name' => 'Finance Team'])
        ->assertRedirect(route('admin.roles.index'));

    $role = Role::findByName('finance-team', 'web');

    $this->actingAs($this->admin)
        ->post(route('admin.groups.store'), ['name' => 'Accounting', 'roles' => [$role->id]])
        ->assertRedirect(route('admin.groups.index'));

    expect(Group::query()->where('slug', 'accounting')->sole()->roles->pluck('name')->all())->toBe(['finance-team']);

    $this->actingAs($this->admin)->delete(route('admin.roles.destroy', $this->adminRole))->assertStatus(422);
    $this->actingAs($this->admin)->delete(route('admin.roles.destroy', $role))->assertRedirect();

    $this->assertModelMissing($role);
});
