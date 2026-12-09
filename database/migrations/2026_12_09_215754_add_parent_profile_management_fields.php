<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('parent_profiles', function (Blueprint $table): void {
            $table->string('phone', 50)->nullable();
            $table->string('address')->nullable();
            $table->string('profession')->nullable();
            $table->boolean('portal_enabled')->default(true);
        });

        Schema::table('parent_students', function (Blueprint $table): void {
            $table->boolean('is_primary_contact')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('parent_students', fn (Blueprint $table) => $table->dropColumn('is_primary_contact'));
        Schema::table('parent_profiles', fn (Blueprint $table) => $table->dropColumn(['phone', 'address', 'profession', 'portal_enabled']));
    }
};
