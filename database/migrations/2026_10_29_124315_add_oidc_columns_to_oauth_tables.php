<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('oauth_clients', function (Blueprint $table) {
            $table->text('description')->nullable()->after('name');
            $table->string('logo_url')->nullable()->after('description');
            $table->text('post_logout_redirect_uris')->nullable()->after('redirect_uris');
            $table->boolean('skips_authorization')->default(false)->after('post_logout_redirect_uris');
        });

        Schema::table('oauth_auth_codes', function (Blueprint $table) {
            $table->string('nonce')->nullable();
            $table->unsignedBigInteger('auth_time')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('oauth_auth_codes', function (Blueprint $table) {
            $table->dropColumn(['nonce', 'auth_time']);
        });

        Schema::table('oauth_clients', function (Blueprint $table) {
            $table->dropColumn(['description', 'logo_url', 'post_logout_redirect_uris', 'skips_authorization']);
        });
    }
};
