<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_events', function (Blueprint $table): void {
            $table->id();
            $table->timestampTz('occurred_at', 6)->index();
            $table->string('event', 80)->index();
            $table->string('outcome', 20)->index();
            $table->string('reason', 80)->nullable();
            $table->unsignedBigInteger('actor_id')->nullable()->index();
            $table->string('actor_name')->nullable();
            $table->string('actor_email')->nullable()->index();
            $table->string('target_type', 40)->nullable();
            $table->string('target_id')->nullable();
            $table->string('target_name')->nullable();
            $table->string('target_email')->nullable();
            $table->index(['target_type', 'target_id']);
            $table->string('client_id')->nullable()->index();
            $table->string('client_name')->nullable();
            $table->ipAddress('ip_address')->nullable()->index();
            $table->string('user_agent', 1024)->nullable();
            $table->uuid('request_id')->index();
            $table->json('metadata');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_events');
    }
};
