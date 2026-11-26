<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('movies', function (Blueprint $table): void {
            $table->text('poster_path')->nullable()->change();
            $table->text('backdrop_path')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('movies', function (Blueprint $table): void {
            $table->string('poster_path')->nullable()->change();
            $table->string('backdrop_path')->nullable()->change();
        });
    }
};
