<?php

use App\Enums\Permission;
use App\Models\Passport\Client;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\ClientRepository;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
 // ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * Create an authorization-code OAuth client (confidential unless told otherwise).
 *
 * @param  array<string, mixed>  $attributes
 */
function createOAuthClient(array $attributes = [], bool $confidential = true): Client
{
    /** @var Client $client */
    $client = app(ClientRepository::class)->createAuthorizationCodeGrantClient(
        name: 'Test Client',
        redirectUris: ['https://client.test/callback'],
        confidential: $confidential,
    );

    $client->forceFill($attributes)->save();

    return $client;
}

/**
 * Base64url encode a PKCE code challenge for the given verifier.
 */
function pkceChallenge(string $verifier): string
{
    return rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
}

/**
 * Create the superadmin role holding every permission, as the database seeder does.
 */
function createSuperAdminRole(): Role
{
    $role = Role::factory()->create(['name' => Role::SuperAdmin]);

    $role->syncPermissions(array_map(
        fn (Permission $permission) => Spatie\Permission\Models\Permission::findOrCreate($permission->value, 'web'),
        Permission::cases(),
    ));

    return $role;
}

/**
 * Create a user holding only the given permissions (through a dedicated role).
 */
function createUserWithPermissions(Permission ...$permissions): User
{
    $role = Role::factory()->create();
    $role->syncPermissions(array_map(
        fn (Permission $permission) => Spatie\Permission\Models\Permission::findOrCreate($permission->value, 'web'),
        $permissions,
    ));

    return tap(User::factory()->create())->assignRole($role);
}
