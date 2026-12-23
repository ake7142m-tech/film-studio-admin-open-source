<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_password_reset_tokens', function (Blueprint $table): void {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::table('members', function (Blueprint $table): void {
            $table->timestamp('trial_ends_at')->nullable()->after('is_banned');
            $table->timestamp('subscription_expires_at')->nullable()->after('trial_ends_at');
            $table->rememberToken();
        });

        $trialEndsAt = now()->addDays(14)->toDateTimeString();
        DB::table('members')->whereNull('trial_ends_at')->update(['trial_ends_at' => $trialEndsAt]);

        Schema::create('subscription_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_method_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference', 40)->unique();
            $table->decimal('amount', 8, 2)->default(39);
            $table->string('proof_path');
            $table->string('status', 20)->default('pending')->index();
            $table->string('review_note', 255)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('period_ends_at')->nullable();
            $table->timestamps();
            $table->index(['member_id', 'status']);
        });

        Schema::create('movie_favorites', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('movie_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['member_id', 'movie_id']);
        });

        Schema::create('watch_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('movie_id')->constrained()->cascadeOnDelete();
            $table->string('episode_id', 100)->nullable();
            $table->unsignedInteger('progress_seconds')->default(0);
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->timestamp('watched_at')->useCurrent();
            $table->timestamps();
            $table->unique(['member_id', 'movie_id']);
            $table->index(['member_id', 'watched_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('watch_histories');
        Schema::dropIfExists('movie_favorites');
        Schema::dropIfExists('subscription_payments');
        Schema::dropIfExists('member_password_reset_tokens');
        Schema::table('members', function (Blueprint $table): void {
            $table->dropColumn(['trial_ends_at', 'subscription_expires_at', 'remember_token']);
        });
    }
};
