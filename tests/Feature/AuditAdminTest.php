<?php

use App\Actions\Audit\RecordAuditEvent;
use App\Actions\Clients\CreateClient;
use App\Actions\Groups\SaveGroup;
use App\Actions\Roles\SaveRole;
use App\Actions\Users\SaveUser;
use App\Enums\AuditEventType;
use App\Enums\Permission;
use App\Exceptions\AuditWriteFailed;
use App\Models\AuditEvent;
use App\Models\Group;
use App\Models\Passport\Client;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Support\SessionKey;
use Laravel\Passport\Token;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create()->assignRole(createSuperAdminRole());
});

function adminAuditEvent(AuditEventType $type): AuditEvent
{
    return AuditEvent::query()->where('event', $type->value)->sole();
}

function adminAuditToken(User $user): Token
{
    return Token::query()->forceCreate([
        'id' => 'audit-token',
        'user_id' => $user->id,
        'client_id' => createOAuthClient()->id,
        'scopes' => [],
        'revoked' => false,
        'expires_at' => now()->addHour(),
    ]);
}

test('admin user creation records its actor and assignments without password data', function () {
    $role = Role::factory()->create();
    $group = Group::factory()->create();

    $this->actingAs($this->admin)->post(route('admin.users.store'), [
        'name' => 'Audit Person', 'email' => 'audit-person@example.com',
        'password' => 'audit-password', 'password_confirmation' => 'audit-password',
        'is_active' => true, 'email_verified' => true,
        'roles' => [$role->id], 'groups' => [$group->id],
    ])->assertSessionHasNoErrors()->assertRedirect();

    $user = User::query()->where('email', 'audit-person@example.com')->sole();
    $event = adminAuditEvent(AuditEventType::UserCreated);

    expect($event->actor_id)->toBe($this->admin->id)
        ->and($event->target_id)->toBe((string) $user->id)
        ->and($event->metadata['after']['roles'])->toBe([$role->name])
        ->and($event->metadata['after']['groups'])->toBe([$group->slug])
        ->and($event->metadata['password_changed'])->toBeTrue()
        ->and(json_encode($event->toArray()))->not->toContain('audit-password', $user->getRawOriginal('password'), 'password_confirmation', 'remember_token');
});

test('admin user updates preserve assignments before sync and the final assignments', function () {
    $user = User::factory()->create(['name' => 'Before']);
    $oldRole = Role::factory()->create();
    $newRole = Role::factory()->create();
    $oldGroup = Group::factory()->create();
    $newGroup = Group::factory()->create();
    $user->assignRole($oldRole);
    $user->groups()->attach($oldGroup);

    $this->actingAs($this->admin)->put(route('admin.users.update', $user), [
        'name' => 'After', 'email' => $user->email, 'is_active' => true,
        'email_verified' => false, 'roles' => [$newRole->id], 'groups' => [$newGroup->id],
    ])->assertSessionHasNoErrors()->assertRedirect();

    $metadata = adminAuditEvent(AuditEventType::UserUpdated)->metadata;
    expect($metadata['before']['name'])->toBe('Before')
        ->and($metadata['before']['roles'])->toBe([$oldRole->name])
        ->and($metadata['before']['groups'])->toBe([$oldGroup->slug])
        ->and($metadata['after']['name'])->toBe('After')
        ->and($metadata['after']['roles'])->toBe([$newRole->name])
        ->and($metadata['after']['groups'])->toBe([$newGroup->slug])
        ->and($metadata['after']['email_verified'])->toBeFalse()
        ->and($metadata['password_changed'])->toBeFalse();
});

test('role audit events preserve permission changes', function () {
    $this->actingAs($this->admin)->post(route('admin.roles.store'), [
        'name' => 'Audit Managers', 'permissions' => [Permission::ManageUsers->value],
    ])->assertRedirect();
    $role = Role::findByName('audit-managers', 'web');

    expect(adminAuditEvent(AuditEventType::RoleCreated)->metadata['after']['permissions'])
        ->toBe([Permission::ManageUsers->value]);

    $this->put(route('admin.roles.update', $role), [
        'name' => 'Audit Managers', 'permissions' => [Permission::ManageClients->value],
    ])->assertRedirect();

    $metadata = adminAuditEvent(AuditEventType::RoleUpdated)->metadata;
    expect($metadata['before']['permissions'])->toBe([Permission::ManageUsers->value])
        ->and($metadata['after']['permissions'])->toBe([Permission::ManageClients->value]);
});

test('group audit events preserve role assignments', function () {
    $oldRole = Role::factory()->create();
    $newRole = Role::factory()->create();
    $this->actingAs($this->admin)->post(route('admin.groups.store'), [
        'name' => 'Audit Group', 'roles' => [$oldRole->id],
    ])->assertRedirect();
    $group = Group::query()->where('slug', 'audit-group')->sole();

    expect(adminAuditEvent(AuditEventType::GroupCreated)->metadata['after']['roles'])->toBe([$oldRole->name]);

    $this->put(route('admin.groups.update', $group), [
        'name' => 'Audit Group', 'roles' => [$newRole->id],
    ])->assertRedirect();

    $metadata = adminAuditEvent(AuditEventType::GroupUpdated)->metadata;
    expect($metadata['before']['roles'])->toBe([$oldRole->name])
        ->and($metadata['after']['roles'])->toBe([$newRole->name]);
});

test('deleted role and group snapshots survive target deletion', function () {
    $role = Role::factory()->create(['name' => 'deleted-role']);
    $role->givePermissionTo(Permission::ManageUsers->value);
    $group = Group::factory()->create(['name' => 'Deleted Group']);
    $group->roles()->attach($role);

    $this->actingAs($this->admin)->delete(route('admin.groups.destroy', $group))->assertRedirect();
    $this->delete(route('admin.roles.destroy', $role))->assertRedirect();

    $this->assertModelMissing($role);
    $this->assertModelMissing($group);
    $roleEvent = adminAuditEvent(AuditEventType::RoleDeleted);
    $groupEvent = adminAuditEvent(AuditEventType::GroupDeleted);
    expect($roleEvent->target_id)->toBe((string) $role->id)
        ->and($roleEvent->target_name)->toBe('deleted-role')
        ->and($roleEvent->metadata['before']['permissions'])->toBe([Permission::ManageUsers->value])
        ->and($groupEvent->target_name)->toBe('Deleted Group')
        ->and($groupEvent->metadata['before']['roles'])->toBe(['deleted-role']);
});

test('client lifecycle audit events exclude generated secrets and secret hashes', function () {
    $this->actingAs($this->admin)->post(route('admin.clients.store'), [
        'name' => 'Audit Client', 'confidential' => true,
        'redirect_uris' => 'https://audit-client.test/callback',
    ])->assertRedirect();
    $client = Client::query()->where('name', 'Audit Client')->sole();
    $createdSecret = session(SessionKey::FLASH_DATA)['clientSecret'];
    $createdHash = $client->getRawOriginal('secret');

    expect(adminAuditEvent(AuditEventType::ClientCreated)->metadata['after']['confidential'])->toBeTrue();

    $this->put(route('admin.clients.update', $client), [
        'name' => 'Renamed Audit Client', 'redirect_uris' => 'https://audit-client.test/new',
    ])->assertRedirect();
    $updated = adminAuditEvent(AuditEventType::ClientUpdated)->metadata;
    expect($updated['before']['redirect_uris'])->toBe(['https://audit-client.test/callback'])
        ->and($updated['after']['redirect_uris'])->toBe(['https://audit-client.test/new']);

    $this->post(route('admin.clients.secret', $client))->assertRedirect();
    $rotatedSecret = session(SessionKey::FLASH_DATA)['clientSecret'];
    expect(adminAuditEvent(AuditEventType::ClientSecretRotated)->metadata)->toBe(['secret_changed' => true]);

    $this->delete(route('admin.clients.destroy', $client))->assertRedirect();
    expect(adminAuditEvent(AuditEventType::ClientRevoked)->metadata['before']['revoked'])->toBeFalse()
        ->and(adminAuditEvent(AuditEventType::ClientRevoked)->metadata['after']['revoked'])->toBeTrue();

    $json = json_encode(AuditEvent::query()->get()->toArray());
    expect($json)->not->toContain($createdSecret, $createdHash, $rotatedSecret, $client->fresh()->getRawOriginal('secret'), '"secret":');
});

test('seeding and action fixtures without an admin route do not create audit events', function () {
    $this->seed();
    $this->actingAs($this->admin);
    app(SaveRole::class)->handle(new Role, ['name' => 'fixture-role']);
    app(SaveGroup::class)->handle(new Group, ['name' => 'Fixture Group', 'slug' => 'fixture-group']);
    app(SaveUser::class)->handle(new User, [
        'name' => 'Fixture', 'email' => 'fixture@example.com', 'password' => 'password', 'is_active' => true,
    ]);
    app(CreateClient::class)->handle([
        'name' => 'Fixture Client', 'confidential' => true, 'redirect_uris' => ['https://fixture.test/callback'],
    ]);

    expect(AuditEvent::query()->count())->toBe(0);
});

test('audit write failure rolls back admin mutations', function (string $resource) {
    $target = match ($resource) {
        'users' => User::factory()->create(['name' => 'Original']),
        'roles' => Role::factory()->create(['name' => 'original']),
        'groups' => Group::factory()->create(['name' => 'Original']),
        'clients' => createOAuthClient(['name' => 'Original']),
    };
    $original = $target->fresh()->getAttributes();
    $payload = match ($resource) {
        'users' => ['name' => 'Changed', 'email' => $target->email, 'is_active' => true],
        'roles' => ['name' => 'changed', 'permissions' => [Permission::ManageUsers->value]],
        'groups' => ['name' => 'Changed'],
        'clients' => ['name' => 'Changed', 'redirect_uris' => 'https://changed.test/callback'],
    };
    $this->mock(RecordAuditEvent::class)->shouldReceive('handle')->once()->andThrow(new AuditWriteFailed);

    $this->actingAs($this->admin)->put(route("admin.{$resource}.update", $target), $payload)->assertStatus(503);

    expect($target->fresh()->getAttributes())->toBe($original)
        ->and(AuditEvent::query()->count())->toBe(0);
})->with(['users', 'roles', 'groups', 'clients']);

test('admin session termination records the number of ended sessions', function () {
    $user = User::factory()->create();
    config(['session.driver' => 'database']);
    DB::table('sessions')->insert([
        'id' => 'audit-session', 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->timestamp,
    ]);

    $this->actingAs($this->admin)->delete(route('admin.users.sessions.destroy', $user))->assertRedirect();

    expect(DB::table('sessions')->where('id', 'audit-session')->exists())->toBeFalse()
        ->and(adminAuditEvent(AuditEventType::UserSessionsEnded)->metadata)->toBe(['count' => 1]);
});

test('audit failure prevents new admin resources from being persisted', function (string $resource) {
    $payload = match ($resource) {
        'users' => [
            'name' => 'Rollback Resource', 'email' => 'rollback@example.com', 'password' => 'rollback-password',
            'password_confirmation' => 'rollback-password', 'is_active' => true,
        ],
        'roles', 'groups' => ['name' => 'Rollback Resource'],
        'clients' => [
            'name' => 'Rollback Resource', 'confidential' => true, 'redirect_uris' => 'https://rollback.test/callback',
        ],
    };
    $this->mock(RecordAuditEvent::class)->shouldReceive('handle')->once()->andThrow(new AuditWriteFailed);

    $this->actingAs($this->admin)->post(route("admin.{$resource}.store"), $payload)->assertStatus(503);

    $model = match ($resource) {
        'users' => User::class,
        'roles' => Role::class,
        'groups' => Group::class,
        'clients' => Client::class,
    };
    expect($model::query()->where('name', $resource === 'roles' ? 'rollback-resource' : 'Rollback Resource')->exists())->toBeFalse()
        ->and(AuditEvent::query()->count())->toBe(0);
})->with(['users', 'roles', 'groups', 'clients']);

test('audit failure preserves deleted role and group targets and their assignments', function (string $resource) {
    $role = Role::factory()->create();
    $group = Group::factory()->create();
    $group->roles()->attach($role);
    $target = $resource === 'roles' ? $role : $group;
    $this->mock(RecordAuditEvent::class)->shouldReceive('handle')->once()->andThrow(new AuditWriteFailed);

    $this->actingAs($this->admin)->delete(route("admin.{$resource}.destroy", $target))->assertStatus(503);

    $this->assertModelExists($target);
    expect($group->fresh()->roles()->whereKey($role->id)->exists())->toBeTrue()
        ->and(AuditEvent::query()->count())->toBe(0);
})->with(['roles', 'groups']);

test('audit failure rolls back client credential rotation', function () {
    $client = createOAuthClient();
    $originalSecretHash = $client->getRawOriginal('secret');
    $this->mock(RecordAuditEvent::class)->shouldReceive('handle')->once()->andThrow(new AuditWriteFailed);

    $this->actingAs($this->admin)->post(route('admin.clients.secret', $client))->assertStatus(503);

    expect($client->fresh()->getRawOriginal('secret'))->toBe($originalSecretHash)
        ->and(AuditEvent::query()->count())->toBe(0);
});

test('admin token revocation records the revoked count', function () {
    $user = User::factory()->create();
    $token = adminAuditToken($user);

    $this->actingAs($this->admin)->delete(route('admin.users.tokens.destroy', $user))->assertRedirect();

    expect($token->fresh()->revoked)->toBeTrue()
        ->and(adminAuditEvent(AuditEventType::UserTokensRevoked)->metadata)->toBe(['count' => 1]);
});

test('audit write failure restores ended sessions and revoked tokens', function (string $operation) {
    $user = User::factory()->create();
    $token = adminAuditToken($user);
    config(['session.driver' => 'database']);
    DB::table('sessions')->insert([
        'id' => 'rollback-session', 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->timestamp,
    ]);
    $this->mock(RecordAuditEvent::class)->shouldReceive('handle')->once()->andThrow(new AuditWriteFailed);

    $this->actingAs($this->admin)->delete(route("admin.users.{$operation}.destroy", $user))->assertStatus(503);

    expect($token->fresh()->revoked)->toBeFalse()
        ->and(DB::table('sessions')->where('id', 'rollback-session')->exists())->toBeTrue();
})->with(['sessions', 'tokens']);

test('admin session changes reject a separate connection before deleting or deactivating', function (bool $deactivate) {
    $user = User::factory()->create();
    config([
        'session.driver' => 'database',
        'session.connection' => 'separate_sessions',
        'database.connections.separate_sessions' => config('database.connections.sqlite'),
    ]);
    Schema::connection('separate_sessions')->create('sessions', function (Blueprint $table): void {
        $table->string('id')->primary();
        $table->foreignId('user_id')->nullable();
        $table->string('ip_address', 45)->nullable();
        $table->text('user_agent')->nullable();
        $table->longText('payload');
        $table->integer('last_activity');
    });
    DB::connection('separate_sessions')->table('sessions')->insert([
        'id' => 'separate-user-session', 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->timestamp,
    ]);
    $this->actingAs($this->admin);

    if ($deactivate) {
        $this->put(route('admin.users.update', $user), [
            'name' => 'Should Roll Back', 'email' => $user->email, 'is_active' => false,
        ])->assertSessionHasErrors('sessions');
    } else {
        $this->delete(route('admin.users.sessions.destroy', $user))->assertSessionHasErrors('sessions');
    }

    expect($user->fresh()->is_active)->toBeTrue()
        ->and($user->fresh()->name)->toBe($user->name)
        ->and(DB::connection('separate_sessions')->table('sessions')->where('id', 'separate-user-session')->exists())->toBeTrue()
        ->and(AuditEvent::query()->count())->toBe(0);
})->with([false, true]);
