<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movie_status_audits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('movie_id')->nullable()->constrained('movies')->nullOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('from_status', 20);
            $table->string('to_status', 20);
            $table->string('reason', 120)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['movie_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movie_status_audits');
    }
};
