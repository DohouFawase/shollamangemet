<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_capabilities', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->restrictOnDelete();
            $table->string('capability_key', 100);
            $table->boolean('enabled')->default(false);
            $table->timestamps();
            $table->unique(['school_id', 'capability_key']);
        });
        $this->tenantCatalog('faculties', function (Blueprint $table): void {
            $table->string('code', 50);
            $table->string('name');
            $table->text('description')->nullable();
            $table->foreignUuid('responsible_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
        });
        $this->tenantCatalog('departments', function (Blueprint $table): void {
            $table->foreignUuid('faculty_id')->constrained()->restrictOnDelete();
            $table->string('code', 50);
            $table->string('name');
            $table->text('description')->nullable();
            $table->foreignUuid('responsible_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
        });
        $this->tenantCatalog('programs', function (Blueprint $table): void {
            $table->string('code', 50);
            $table->string('name');
            $table->string('award_level', 50);
            $table->string('program_type', 50)->default('degree');
            $table->unsignedSmallInteger('duration_value')->nullable();
            $table->string('duration_unit', 30)->nullable();
            $table->json('admission_criteria')->nullable();
            $table->decimal('required_credits', 8, 3)->nullable();
        });
        Schema::create('department_program', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('department_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('program_id')->constrained()->restrictOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
            $table->unique(['department_id', 'program_id']);
        });
        $this->tenantCatalog('academic_levels', function (Blueprint $table): void {
            $table->foreignUuid('program_id')->constrained()->restrictOnDelete();
            $table->string('code', 30);
            $table->string('name');
            $table->unsignedSmallInteger('position');
            $table->decimal('target_credits', 8, 3)->nullable();
        });
        $this->tenantCatalog('program_enrollments', function (Blueprint $table): void {
            $table->foreignUuid('student_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('program_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('current_academic_level_id')->nullable()->constrained('academic_levels')->nullOnDelete();
            $table->string('student_number', 80);
            $table->date('admitted_on')->nullable();
            $table->date('ended_on')->nullable();
            $table->json('admission_snapshot')->nullable();
            $table->unique(['school_id', 'student_number']);
            $table->index(['school_id', 'student_id', 'status']);
        });
        $this->tenantCatalog('teaching_units', function (Blueprint $table): void {
            $table->foreignUuid('program_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('academic_level_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('academic_period_id')->constrained('academic_periods')->restrictOnDelete();
            $table->string('code', 50);
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('coefficient', 8, 3)->default(1);
            $table->decimal('credits', 8, 3)->default(0);
            $table->decimal('hour_volume', 8, 2)->nullable();
            $table->boolean('is_mandatory')->default(true);
            $table->unsignedSmallInteger('catalogue_version')->default(1);
            $table->unique(['school_id', 'program_id', 'academic_year_id', 'code']);
        });
        $this->tenantCatalog('teaching_elements', function (Blueprint $table): void {
            $table->foreignUuid('teaching_unit_id')->constrained()->restrictOnDelete();
            $table->string('code', 50);
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('coefficient', 8, 3)->default(1);
            $table->decimal('credits', 8, 3)->nullable();
            $table->decimal('hour_volume', 8, 2)->nullable();
            $table->string('course_type', 20)->nullable();
            $table->foreignUuid('responsible_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->unique(['teaching_unit_id', 'code']);
        });
        $this->tenantCatalog('program_prerequisites', function (Blueprint $table): void {
            $table->foreignUuid('program_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('required_program_id')->constrained('programs')->restrictOnDelete();
            $table->unique(['program_id', 'required_program_id']);
        });
        $this->tenantCatalog('course_registrations', function (Blueprint $table): void {
            $table->foreignUuid('enrollment_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('program_enrollment_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('program_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('academic_level_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('academic_period_id')->constrained('academic_periods')->restrictOnDelete();
            $table->string('status')->default('draft');
            $table->timestamp('registered_at')->nullable();
            $table->timestamp('validated_at')->nullable();
            $table->foreignUuid('validated_by_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->unique(['enrollment_id', 'academic_period_id', 'program_id']);
        }, false);
        $this->tenantCatalog('course_registration_items', function (Blueprint $table): void {
            $table->foreignUuid('course_registration_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('teaching_unit_id')->constrained()->restrictOnDelete();
            $table->string('status')->default('registered');
            $table->string('option_group')->nullable();
            $table->unsignedSmallInteger('attempt_number')->default(1);
            $table->timestamp('registered_at')->nullable();
            $table->unique(['course_registration_id', 'teaching_unit_id', 'attempt_number']);
        }, false);
        $this->tenantCatalog('examinations', function (Blueprint $table): void {
            $table->foreignUuid('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('academic_period_id')->constrained('academic_periods')->restrictOnDelete();
            $table->foreignUuid('teaching_element_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('teacher_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->string('name');
            $table->string('assessment_type', 40);
            $table->string('session_code', 40)->default('normal');
            $table->timestamp('scheduled_at')->nullable();
            $table->string('room')->nullable();
            $table->decimal('maximum_score', 8, 3);
            $table->decimal('coefficient', 8, 3)->default(1);
        });
        $this->tenantCatalog('academic_rule_sets', function (Blueprint $table): void {
            $table->foreignUuid('program_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('version');
            $table->unsignedSmallInteger('schema_version')->default(1);
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->json('rules');
            $table->foreignUuid('approved_by_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('status')->default('draft');
            $table->unique(['school_id', 'program_id', 'version']);
        }, false);
        $this->tenantCatalog('academic_results', function (Blueprint $table): void {
            $table->foreignUuid('course_registration_item_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('examination_id')->constrained()->restrictOnDelete();
            $table->decimal('score', 8, 3)->nullable();
            $table->decimal('maximum_score', 8, 3);
            $table->string('mark_status')->default('graded');
            $table->foreignUuid('entered_by_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->foreignUuid('validated_by_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->text('comment')->nullable();
            $table->string('status')->default('draft');
            $table->unique(['course_registration_item_id', 'examination_id']);
        }, false);
        Schema::create('academic_result_audits', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('academic_result_id')->constrained()->restrictOnDelete();
            $table->decimal('old_score', 8, 3)->nullable();
            $table->decimal('new_score', 8, 3)->nullable();
            $table->foreignUuid('changed_by_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->text('reason');
            $table->timestamp('created_at')->useCurrent();
        });
        $this->tenantCatalog('academic_outcomes', function (Blueprint $table): void {
            $table->foreignUuid('course_registration_id')->constrained()->restrictOnDelete();
            $table->string('scope_type', 30);
            $table->uuid('scope_id');
            $table->unsignedSmallInteger('attempt_number')->default(1);
            $table->decimal('average', 8, 3)->nullable();
            $table->decimal('credits_attempted', 8, 3)->default(0);
            $table->decimal('credits_earned', 8, 3)->default(0);
            $table->string('decision', 50);
            $table->foreignUuid('academic_rule_set_id')->constrained()->restrictOnDelete();
            $table->json('calculation_snapshot');
            $table->foreignUuid('validated_by_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->unique(['course_registration_id', 'scope_type', 'scope_id', 'attempt_number']);
        });
        $this->tenantCatalog('transcripts', function (Blueprint $table): void {
            $table->foreignUuid('program_enrollment_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('academic_period_id')->nullable()->constrained('academic_periods')->restrictOnDelete();
            $table->string('transcript_number', 100);
            $table->string('kind', 30);
            $table->unsignedSmallInteger('version')->default(1);
            $table->string('jury_decision', 50)->nullable();
            $table->json('snapshot')->nullable();
            $table->string('file_path')->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->unique(['school_id', 'transcript_number']);
        });
        $this->tenantCatalog('transcript_lines', function (Blueprint $table): void {
            $table->foreignUuid('transcript_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('teaching_unit_id')->constrained()->restrictOnDelete();
            $table->string('unit_code');
            $table->string('unit_name');
            $table->decimal('credits', 8, 3);
            $table->decimal('average', 8, 3)->nullable();
            $table->decimal('credits_earned', 8, 3)->default(0);
            $table->string('decision', 50);
            $table->unique(['transcript_id', 'teaching_unit_id']);
        });
        $this->tenantCatalog('internships', function (Blueprint $table): void {
            $table->foreignUuid('program_enrollment_id')->constrained()->restrictOnDelete();
            $table->string('company_name');
            $table->string('topic')->nullable();
            $table->string('external_supervisor')->nullable();
            $table->foreignUuid('supervisor_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->decimal('evaluation', 8, 3)->nullable();
            $table->string('report_path')->nullable();
        });
        $this->tenantCatalog('theses', function (Blueprint $table): void {
            $table->foreignUuid('program_enrollment_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('academic_level_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->text('abstract')->nullable();
            $table->date('defense_date')->nullable();
            $table->decimal('evaluation', 8, 3)->nullable();
            $table->string('jury_decision', 50)->nullable();
            $table->string('document_path')->nullable();
        });
        foreach (['thesis_supervisors', 'thesis_jury_members'] as $tableName) {
            $this->tenantCatalog($tableName, function (Blueprint $table) use ($tableName): void {
                $table->foreignUuid('thesis_id')->constrained()->restrictOnDelete();
                $table->foreignUuid('school_membership_id')->nullable()->constrained()->nullOnDelete();
                $table->string('external_name')->nullable();
                $table->string('role', 30)->default($tableName === 'thesis_jury_members' ? 'member' : 'supervisor');
            });
        }
        $this->tenantCatalog('graduations', function (Blueprint $table): void {
            $table->foreignUuid('program_enrollment_id')->constrained()->restrictOnDelete();
            $table->string('award_name');
            $table->string('diploma_number', 100);
            $table->date('issued_on')->nullable();
            $table->string('jury_decision', 50)->nullable();
            $table->decimal('credits_snapshot', 8, 3)->nullable();
            $table->string('document_path')->nullable();
            $table->unique(['school_id', 'diploma_number']);
        });
    }

    private function tenantCatalog(string $name, Closure $columns, bool $withStatus = true): void
    {
        Schema::create($name, function (Blueprint $table) use ($columns, $withStatus): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->restrictOnDelete();
            $columns($table);
            if ($withStatus) {
                $table->string('status')->default('active');
            } $table->timestamps();
            $table->index(['school_id', 'status']);
        });
    }

    public function down(): void
    {
        foreach ([
            'graduations', 'thesis_jury_members', 'thesis_supervisors', 'theses', 'internships', 'transcript_lines', 'transcripts',
            'academic_outcomes', 'academic_result_audits', 'academic_results', 'academic_rule_sets', 'examinations',
            'course_registration_items', 'course_registrations', 'program_prerequisites', 'teaching_elements', 'teaching_units',
            'program_enrollments', 'academic_levels', 'department_program', 'programs', 'departments', 'faculties', 'school_capabilities',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
