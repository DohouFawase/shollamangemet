<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teacher_profiles', function (Blueprint $table): void {
            $table->foreignUuid('school_membership_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('phone', 50)->nullable();
            $table->string('address')->nullable();
            $table->json('qualifications')->nullable();
            $table->json('specialties')->nullable();
            $table->string('professional_status')->default('active');
            $table->date('hired_on')->nullable();
            $table->date('left_on')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('teacher_availabilities', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('school_membership_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->boolean('is_available')->default(true);
            $table->string('note')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'school_membership_id', 'day_of_week']);
        });

        Schema::create('teacher_assignment_history', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('school_membership_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('class_subject_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('school_class_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->string('class_name');
            $table->string('subject_name');
            $table->string('action');
            $table->json('details')->nullable();
            $table->foreignUuid('changed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['school_id', 'school_membership_id', 'created_at'], 'teacher_assignment_history_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_assignment_history');
        Schema::dropIfExists('teacher_availabilities');
        Schema::table('teacher_profiles', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('school_membership_id');
            $table->dropColumn([
                'phone', 'address', 'qualifications', 'specialties', 'professional_status', 'hired_on', 'left_on', 'notes',
            ]);
            $table->dropTimestamps();
        });
    }
};
