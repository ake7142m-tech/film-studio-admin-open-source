<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('movies', function (Blueprint $table): void {
            $table->string('external_id')->nullable()->after('id');
            $table->string('source_api', 255)->nullable()->after('external_id');
            $table->json('episodes')->nullable()->after('playback_url');
            $table->index(['source_api', 'external_id']);
        });
    }

    public function down(): void
    {
        Schema::table('movies', function (Blueprint $table): void {
            $table->dropIndex(['source_api', 'external_id']);
            $table->dropColumn(['external_id', 'source_api', 'episodes']);
        });
    }
};
