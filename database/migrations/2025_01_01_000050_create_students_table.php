<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('student_code', 20)->unique();
            $table->string('first_name', 80);
            $table->string('last_name', 80);
            $table->string('email', 160)->unique();
            $table->string('phone', 30);
            $table->string('sex', 10);
            $table->string('grade', 20);
            $table->date('date_of_birth');
            $table->string('address', 255);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
