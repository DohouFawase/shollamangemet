<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_grade_settings', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('regime')->default('trimestrial');
            $table->decimal('default_maximum_score', 8, 2)->default(20);
            $table->json('evaluation_types')->nullable();
            $table->json('evaluation_counts')->nullable();
            $table->json('grading_rules')->nullable();
            $table->json('rounding_rules')->nullable();
            $table->json('ranking_rules')->nullable();
            $table->timestamps();
        });

        Schema::table('evaluations', function (Blueprint $table): void {
            $table->foreignUuid('teacher_membership_id')->nullable()->after('subject_id')->constrained('school_memberships')->nullOnDelete();
            $table->unsignedSmallInteger('sequence_number')->nullable();
            $table->string('status')->default('published');
            $table->foreignUuid('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->index(['school_id', 'school_class_id', 'subject_id', 'academic_period_id', 'status'], 'evaluation_grade_scope_index');
        });

        Schema::table('academic_periods', function (Blueprint $table): void {
            $table->decimal('annual_weight', 8, 3)->nullable();
        });

        Schema::table('grades', function (Blueprint $table): void {
            $table->string('status')->default('validated');
            $table->string('mark_status')->default('graded');
            $table->foreignUuid('entered_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('validated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->text('teacher_comment')->nullable();
            $table->index(['school_id', 'evaluation_id', 'enrollment_id', 'status'], 'grade_evaluation_student_status_index');
        });

        Schema::create('grade_change_audits', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->string('grade_id', 36);
            $table->foreignUuid('evaluation_id')->constrained('evaluations')->cascadeOnDelete();
            $table->foreignUuid('enrollment_id')->constrained('enrollments')->cascadeOnDelete();
            $table->decimal('old_score', 8, 2)->nullable();
            $table->decimal('new_score', 8, 2)->nullable();
            $table->string('old_mark_status')->nullable();
            $table->string('new_mark_status')->nullable();
            $table->foreignUuid('changed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reason')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['school_id', 'enrollment_id', 'created_at'], 'grade_audit_student_date_index');
        });

        Schema::create('grade_subject_averages', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('school_class_id')->constrained('school_classes')->cascadeOnDelete();
            $table->foreignUuid('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignUuid('academic_period_id')->nullable()->constrained('academic_periods')->cascadeOnDelete();
            $table->foreignUuid('enrollment_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('subject_id')->constrained()->cascadeOnDelete();
            $table->string('scope_key', 50);
            $table->decimal('average', 8, 3)->nullable();
            $table->decimal('weighted_points', 12, 3)->nullable();
            $table->decimal('subject_coefficient', 8, 3)->nullable();
            $table->unsignedSmallInteger('evaluated_count')->default(0);
            $table->unsignedInteger('rank')->nullable();
            $table->timestamp('calculated_at')->nullable();
            $table->timestamps();
            $table->unique(['enrollment_id', 'subject_id', 'scope_key'], 'grade_subject_scope_unique');
            $table->index(['school_id', 'school_class_id', 'scope_key', 'subject_id', 'rank'], 'grade_subject_rank_index');
        });

        Schema::create('grade_enrollment_summaries', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('school_class_id')->constrained('school_classes')->cascadeOnDelete();
            $table->foreignUuid('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignUuid('academic_period_id')->nullable()->constrained('academic_periods')->cascadeOnDelete();
            $table->foreignUuid('enrollment_id')->constrained()->cascadeOnDelete();
            $table->string('scope_key', 50);
            $table->decimal('average', 8, 3)->nullable();
            $table->decimal('total_points', 12, 3)->nullable();
            $table->decimal('coefficient_total', 10, 3)->nullable();
            $table->unsignedSmallInteger('evaluated_subject_count')->default(0);
            $table->unsignedInteger('rank')->nullable();
            $table->timestamp('calculated_at')->nullable();
            $table->timestamps();
            $table->unique(['enrollment_id', 'scope_key'], 'grade_enrollment_scope_unique');
            $table->index(['school_id', 'school_class_id', 'scope_key', 'rank'], 'grade_enrollment_rank_index');
        });

        Schema::table('bulletins', function (Blueprint $table): void {
            $table->foreignUuid('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
            $table->foreignUuid('academic_period_id')->nullable()->constrained('academic_periods')->nullOnDelete();
            $table->string('status')->default('generated');
            $table->json('snapshot')->nullable();
            $table->decimal('average', 8, 3)->nullable();
            $table->unsignedInteger('rank')->nullable();
            $table->foreignUuid('generated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('validated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('bulletins', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('academic_year_id');
            $table->dropConstrainedForeignId('academic_period_id');
            $table->dropConstrainedForeignId('generated_by_user_id');
            $table->dropConstrainedForeignId('validated_by_user_id');
            $table->dropColumn(['status', 'snapshot', 'average', 'rank', 'validated_at']);
        });
        Schema::dropIfExists('grade_enrollment_summaries');
        Schema::dropIfExists('grade_subject_averages');
        Schema::dropIfExists('grade_change_audits');
        Schema::table('grades', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('entered_by_user_id');
            $table->dropConstrainedForeignId('validated_by_user_id');
            $table->dropIndex('grade_evaluation_student_status_index');
            $table->dropColumn(['status', 'mark_status', 'validated_at', 'teacher_comment']);
        });
        Schema::table('academic_periods', fn (Blueprint $table) => $table->dropColumn('annual_weight'));
        Schema::table('evaluations', function (Blueprint $table): void {
            $table->dropIndex('evaluation_grade_scope_index');
            $table->dropConstrainedForeignId('teacher_membership_id');
            $table->dropConstrainedForeignId('created_by_user_id');
            $table->dropColumn(['sequence_number', 'status', 'published_at', 'closed_at']);
        });
        Schema::dropIfExists('school_grade_settings');
    }
};
