<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table): void {
            $table->string('gender', 20)->nullable();
            $table->string('birth_place', 150)->nullable();
            $table->string('photo_path')->nullable();
        });
        Schema::table('enrollments', function (Blueprint $table): void {
            $table->json('medical_information')->nullable();
            $table->timestamp('archived_at')->nullable();
        });
        Schema::table('documents', function (Blueprint $table): void {
            $table->string('category', 80)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('documents', fn (Blueprint $table) => $table->dropColumn('category'));
        Schema::table('enrollments', fn (Blueprint $table) => $table->dropColumn(['medical_information', 'archived_at']));
        Schema::table('students', fn (Blueprint $table) => $table->dropColumn(['gender', 'birth_place', 'photo_path']));
    }
};
