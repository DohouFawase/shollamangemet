<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subjects', function (Blueprint $table): void {
            $table->text('description')->nullable();
            $table->string('status')->default('active');
            $table->timestamp('archived_at')->nullable();
            $table->unique(['school_id', 'code'], 'subjects_school_code_unique');
        });

        Schema::create('subject_levels', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('school_level_id')->constrained('school_levels')->cascadeOnDelete();
            $table->decimal('coefficient', 8, 2)->default(1);
            $table->decimal('maximum_score', 8, 2)->default(20);
            $table->boolean('is_required')->default(true);
            $table->timestamps();
            $table->unique(['subject_id', 'school_level_id']);
        });

        Schema::create('class_subjects', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('school_class_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('teacher_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->decimal('coefficient', 8, 2)->nullable();
            $table->decimal('maximum_score', 8, 2)->nullable();
            $table->boolean('is_required')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
            $table->unique(['school_class_id', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_subjects');
        Schema::dropIfExists('subject_levels');
        Schema::table('subjects', function (Blueprint $table): void {
            $table->dropUnique('subjects_school_code_unique');
            $table->dropColumn(['description', 'status', 'archived_at']);
        });
    }
};
