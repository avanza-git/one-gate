<?php

namespace Database\Seeders;

use App\Enums\Permission;
use App\Models\Group;
use App\Models\Passport\Client;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission as PermissionModel;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Model events are disabled while seeding, so Spatie cannot invalidate its permission cache itself.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Permission::cases() as $permission) {
            PermissionModel::findOrCreate($permission->value, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $adminRole = Role::query()->firstOrCreate(
            ['name' => Role::SuperAdmin, 'guard_name' => 'web'],
            ['description' => 'Full access to the SSO portal and admin console.'],
        );
        $adminRole->syncPermissions(array_map(fn (Permission $permission): string => $permission->value, Permission::cases()));

        $userRole = Role::query()->firstOrCreate(
            ['name' => 'user', 'guard_name' => 'web'],
            ['description' => 'Default role for everyone.'],
        );

        $staff = Group::query()->firstOrCreate(
            ['slug' => 'staff'],
            ['name' => 'Staff', 'description' => 'Internal staff members.'],
        );
        $staff->roles()->syncWithoutDetaching([$userRole->id]);

        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@sso.test'],
            ['name' => 'SSO Admin', 'password' => 'password', 'email_verified_at' => now()],
        );
        $admin->assignRole($adminRole);
        $admin->groups()->syncWithoutDetaching([$staff->id]);

        $user = User::query()->firstOrCreate(
            ['email' => 'user@sso.test'],
            ['name' => 'Demo User', 'password' => 'password', 'email_verified_at' => now()],
        );
        $user->groups()->syncWithoutDetaching([$staff->id]);

        $this->seedDemoClient();
    }

    /**
     * Register the bundled demo client app (see docker/demo-client) with known credentials.
     */
    private function seedDemoClient(): void
    {
        $clientId = (string) config('oidc.demo_client.id');

        if (Client::query()->whereKey($clientId)->exists()) {
            return;
        }

        $demoUrl = config('oidc.demo_client.url');

        Client::query()->forceCreate([
            'id' => $clientId,
            'name' => 'Demo Client',
            'description' => 'Sample application that signs in with this SSO server.',
            'secret' => (string) config('oidc.demo_client.secret'),
            'redirect_uris' => [$demoUrl.'/callback'],
            'post_logout_redirect_uris' => [$demoUrl.'/'],
            'grant_types' => ['authorization_code', 'refresh_token'],
            'skips_authorization' => false,
            'revoked' => false,
        ]);
    }
}
