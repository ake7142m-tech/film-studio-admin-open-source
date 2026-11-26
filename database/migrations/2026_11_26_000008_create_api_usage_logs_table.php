<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_usage_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_application_id')->nullable()->constrained('client_applications')->nullOnDelete();
            $table->foreignId('client_api_key_id')->nullable()->constrained('client_api_keys')->nullOnDelete();
            $table->string('request_id', 64)->nullable();
            $table->string('method', 12);
            $table->string('path', 1024);
            $table->unsignedSmallInteger('status_code');
            $table->unsignedInteger('response_time_ms')->default(0);
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['client_application_id', 'created_at']);
            $table->index(['client_api_key_id', 'created_at']);
            $table->index(['status_code', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_usage_logs');
    }
};
