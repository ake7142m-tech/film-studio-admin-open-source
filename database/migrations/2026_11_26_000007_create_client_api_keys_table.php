<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_api_keys', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_application_id')->constrained('client_applications')->cascadeOnDelete();
            $table->string('name', 120)->default('Primary');
            $table->string('key_prefix', 24);
            $table->char('key_hash', 64)->unique();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('revoked_at')->nullable()->index();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();

            $table->index(['client_application_id', 'revoked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_api_keys');
    }
};
