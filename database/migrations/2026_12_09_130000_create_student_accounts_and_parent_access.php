<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('is_active')->default(true);
            $table->boolean('must_change_password')->default(false);
        });

        Schema::table('students', function (Blueprint $table): void {
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->date('date_of_birth')->nullable();
        });

        Schema::create('student_profiles', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignUuid('student_id')->unique()->constrained()->restrictOnDelete();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::table('enrollments', function (Blueprint $table): void {
            $table->foreignUuid('school_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignUuid('student_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignUuid('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('school_class_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status')->default('active');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->index(['school_id', 'student_id', 'status'], 'enrollments_school_student_status_index');
        });

        Schema::create('school_student_identifiers', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('student_id')->constrained()->restrictOnDelete();
            $table->string('identifier', 80);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['school_id', 'identifier'], 'school_student_identifier_unique');
            $table->unique(['school_id', 'student_id'], 'school_student_identity_unique');
        });

        Schema::table('parent_profiles', function (Blueprint $table): void {
            $table->foreignUuid('user_id')->nullable()->unique()->constrained()->cascadeOnDelete();
            $table->string('status')->default('active');
        });

        Schema::table('parent_students', function (Blueprint $table): void {
            $table->foreignUuid('parent_profile_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignUuid('student_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('relationship_type')->default('other');
            $table->string('relationship_details')->nullable();
            $table->string('status')->default('active');
            $table->foreignUuid('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unique(['parent_profile_id', 'student_id'], 'parent_students_parent_student_unique');
            $table->index(['student_id', 'status'], 'parent_students_student_status_index');
        });

        Schema::create('parent_student_permissions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('parent_student_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->string('permission', 50);
            $table->boolean('allowed')->default(false);
            $table->foreignUuid('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['parent_student_id', 'school_id', 'permission'], 'parent_student_permission_unique');
        });

        Schema::create('parent_student_permission_histories', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('parent_student_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->string('permission', 50);
            $table->boolean('old_allowed')->nullable();
            $table->boolean('new_allowed');
            $table->foreignUuid('changed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['parent_student_id', 'created_at'], 'parent_student_permission_history_index');
        });

        Schema::create('school_auth_settings', function (Blueprint $table): void {
            $table->foreignUuid('school_id')->primary()->constrained()->cascadeOnDelete();
            $table->boolean('student_identifier_login_enabled')->default(true);
            $table->boolean('student_email_login_enabled')->default(true);
            $table->boolean('student_accounts_enabled')->default(true);
            $table->boolean('temporary_password_change_required')->default(true);
            $table->boolean('homework_submissions_enabled')->default(true);
            $table->timestamps();
        });

        Schema::create('student_login_events', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('identifier_hash', 64);
            $table->string('result', 20);
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['school_id', 'user_id', 'created_at'], 'student_login_events_school_user_index');
        });

        Schema::create('personal_access_tokens', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->uuidMorphs('tokenable');
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::table('academic_years', function (Blueprint $table): void {
            $table->foreignUuid('school_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->string('status')->default('active');
        });

        Schema::table('school_classes', function (Blueprint $table): void {
            $table->foreignUuid('school_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignUuid('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name')->nullable();
            $table->string('level')->nullable();
        });

        Schema::table('subjects', function (Blueprint $table): void {
            $table->foreignUuid('school_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->string('code')->nullable();
        });

        Schema::table('grades', function (Blueprint $table): void {
            $table->foreignUuid('school_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignUuid('enrollment_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignUuid('evaluation_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('score', 8, 2)->nullable();
            $table->decimal('maximum_score', 8, 2)->default(20);
            $table->timestamp('recorded_at')->nullable();
        });

        Schema::table('bulletins', function (Blueprint $table): void {
            $table->foreignUuid('school_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignUuid('enrollment_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('file_path')->nullable();
            $table->timestamp('published_at')->nullable();
        });

        Schema::table('attendances', function (Blueprint $table): void {
            $table->foreignUuid('school_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignUuid('enrollment_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('status')->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->text('note')->nullable();
        });

        Schema::table('homework', function (Blueprint $table): void {
            $table->foreignUuid('school_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignUuid('school_class_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title')->nullable();
            $table->text('instructions')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->boolean('allow_submissions')->default(true);
        });

        Schema::table('homework_submissions', function (Blueprint $table): void {
            $table->foreignUuid('homework_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignUuid('enrollment_id')->nullable()->constrained()->cascadeOnDelete();
            $table->text('body')->nullable();
            $table->string('file_path')->nullable();
            $table->string('status')->default('submitted');
            $table->timestamp('submitted_at')->nullable();
            $table->unique(['homework_id', 'enrollment_id'], 'homework_submission_student_unique');
        });

        Schema::table('documents', function (Blueprint $table): void {
            $table->foreignUuid('school_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignUuid('student_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('title')->nullable();
            $table->string('file_path')->nullable();
            $table->boolean('parent_accessible')->default(false);
            $table->boolean('student_accessible')->default(false);
        });

        Schema::table('timetables', function (Blueprint $table): void {
            $table->foreignUuid('school_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignUuid('school_class_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name')->nullable();
            $table->string('status')->default('draft');
        });

        Schema::table('timetable_slots', function (Blueprint $table): void {
            $table->foreignUuid('timetable_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignUuid('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('day_of_week')->nullable();
            $table->time('starts_at')->nullable();
            $table->time('ends_at')->nullable();
            $table->string('room')->nullable();
        });

        Schema::table('fees', function (Blueprint $table): void {
            $table->foreignUuid('school_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->decimal('amount', 12, 2)->nullable();
            $table->char('currency', 3)->default('XOF');
            $table->timestamp('due_at')->nullable();
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->foreignUuid('school_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('reference')->nullable();
            $table->decimal('amount', 12, 2)->nullable();
            $table->char('currency', 3)->default('XOF');
            $table->string('status')->default('completed');
            $table->timestamp('paid_at')->nullable();
        });

        Schema::table('payment_allocations', function (Blueprint $table): void {
            $table->foreignUuid('payment_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignUuid('fee_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('enrollment_id')->nullable()->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2)->nullable();
        });

        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->uuidMorphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['notifiable_type', 'notifiable_id', 'read_at'], 'notifications_owner_read_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::table('payment_allocations', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('payment_id');
            $table->dropConstrainedForeignId('fee_id');
            $table->dropConstrainedForeignId('enrollment_id');
            $table->dropColumn('amount');
        });
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('school_id');
            $table->dropColumn(['reference', 'amount', 'currency', 'status', 'paid_at']);
        });
        Schema::table('fees', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('school_id');
            $table->dropColumn(['name', 'amount', 'currency', 'due_at']);
        });
        Schema::table('timetable_slots', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('timetable_id');
            $table->dropConstrainedForeignId('subject_id');
            $table->dropColumn(['day_of_week', 'starts_at', 'ends_at', 'room']);
        });
        Schema::table('timetables', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('school_id');
            $table->dropConstrainedForeignId('school_class_id');
            $table->dropColumn(['name', 'status']);
        });
        Schema::table('documents', fn (Blueprint $table) => $table->dropConstrainedForeignId('school_id'));
        Schema::table('documents', fn (Blueprint $table) => $table->dropConstrainedForeignId('student_id'));
        Schema::dropIfExists('personal_access_tokens');
        Schema::dropIfExists('student_login_events');
        Schema::dropIfExists('school_auth_settings');
        Schema::dropIfExists('parent_student_permission_histories');
        Schema::dropIfExists('parent_student_permissions');
        Schema::dropIfExists('school_student_identifiers');
        Schema::table('enrollments', function (Blueprint $table): void {
            $table->dropIndex('enrollments_school_student_status_index');
            $table->dropConstrainedForeignId('school_id');
            $table->dropConstrainedForeignId('student_id');
            $table->dropConstrainedForeignId('academic_year_id');
            $table->dropConstrainedForeignId('school_class_id');
            $table->dropColumn(['status', 'started_at', 'ended_at']);
        });
        Schema::table('parent_students', function (Blueprint $table): void {
            $table->dropUnique('parent_students_parent_student_unique');
            $table->dropConstrainedForeignId('parent_profile_id');
            $table->dropConstrainedForeignId('student_id');
            $table->dropConstrainedForeignId('created_by_user_id');
            $table->dropColumn(['relationship_type', 'relationship_details', 'status']);
        });
        Schema::table('parent_profiles', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn('status');
        });
        Schema::table('homework_submissions', function (Blueprint $table): void {
            $table->dropUnique('homework_submission_student_unique');
            $table->dropConstrainedForeignId('homework_id');
            $table->dropConstrainedForeignId('enrollment_id');
            $table->dropColumn(['body', 'file_path', 'status', 'submitted_at']);
        });
        Schema::table('homework', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('school_id');
            $table->dropConstrainedForeignId('school_class_id');
            $table->dropColumn(['title', 'instructions', 'due_at', 'allow_submissions']);
        });
        Schema::table('attendances', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('school_id');
            $table->dropConstrainedForeignId('enrollment_id');
            $table->dropColumn(['status', 'occurred_at', 'note']);
        });
        Schema::table('bulletins', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('school_id');
            $table->dropConstrainedForeignId('enrollment_id');
            $table->dropColumn(['file_path', 'published_at']);
        });
        Schema::table('grades', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('school_id');
            $table->dropConstrainedForeignId('enrollment_id');
            $table->dropConstrainedForeignId('evaluation_id');
            $table->dropColumn(['score', 'maximum_score', 'recorded_at']);
        });
        Schema::table('subjects', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('school_id');
            $table->dropColumn(['name', 'code']);
        });
        Schema::table('school_classes', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('school_id');
            $table->dropConstrainedForeignId('academic_year_id');
            $table->dropColumn(['name', 'level']);
        });
        Schema::table('academic_years', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('school_id');
            $table->dropColumn(['name', 'starts_on', 'ends_on', 'status']);
        });
        Schema::dropIfExists('student_profiles');
        Schema::table('students', fn (Blueprint $table) => $table->dropColumn(['first_name', 'last_name', 'date_of_birth']));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['is_active', 'must_change_password']));
    }
};
