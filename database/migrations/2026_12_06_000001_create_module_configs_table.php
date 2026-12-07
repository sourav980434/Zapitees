<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('module_configs', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 80)->unique();
            $table->string('group', 40)->index();
            $table->boolean('is_enabled')->default(false)->index();
            $table->string('mode', 20)->default('sandbox');
            $table->longText('settings')->nullable();
            $table->timestamp('last_tested_at')->nullable();
            $table->string('last_test_status', 30)->nullable();
            $table->string('last_test_message', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('integration_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('module_key', 80)->index();
            $table->string('event', 100);
            $table->string('status', 30)->index();
            $table->json('payload_summary')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 120)->unique();
            $table->string('group', 40)->default('general')->index();
            $table->longText('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('integration_logs');
        Schema::dropIfExists('module_configs');
    }
};
