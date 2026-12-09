<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_rooms', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('building')->nullable();
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['school_id', 'name']);
        });

        Schema::table('school_classes', function (Blueprint $table): void {
            $table->foreignUuid('school_level_id')->nullable()->constrained('school_levels')->nullOnDelete();
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->foreignUuid('teacher_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->foreignUuid('room_id')->nullable()->constrained('school_rooms')->nullOnDelete();
            $table->string('status')->default('active');
            $table->timestamp('archived_at')->nullable();
            $table->unique(['school_id', 'academic_year_id', 'name'], 'school_class_school_year_name_unique');
        });

        Schema::create('class_changes', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('enrollment_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('from_school_class_id')->nullable()->constrained('school_classes')->nullOnDelete();
            $table->string('from_class_name')->nullable();
            $table->foreignUuid('to_school_class_id')->nullable()->constrained('school_classes')->nullOnDelete();
            $table->string('to_class_name');
            $table->text('reason')->nullable();
            $table->foreignUuid('changed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['school_id', 'academic_year_id', 'enrollment_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_changes');
        Schema::table('school_classes', function (Blueprint $table): void {
            $table->dropUnique('school_class_school_year_name_unique');
            $table->dropConstrainedForeignId('school_level_id');
            $table->dropConstrainedForeignId('teacher_membership_id');
            $table->dropConstrainedForeignId('room_id');
            $table->dropColumn(['capacity', 'status', 'archived_at']);
        });
        Schema::dropIfExists('school_rooms');
    }
};
