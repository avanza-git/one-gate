<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->renameRole(from: 'admin', to: 'superadmin');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->renameRole(from: 'superadmin', to: 'admin');
    }

    private function renameRole(string $from, string $to): void
    {
        DB::table(config('permission.table_names.roles', 'roles'))
            ->where('name', $from)
            ->where('guard_name', 'web')
            ->update(['name' => $to]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
