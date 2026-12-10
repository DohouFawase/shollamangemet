<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $profileColumns = [
            'school_membership_id' => fn (Blueprint $table) => $table->foreignUuid('school_membership_id')->unique()->constrained()->cascadeOnDelete(),
            'phone' => fn (Blueprint $table) => $table->string('phone', 50)->nullable(),
            'address' => fn (Blueprint $table) => $table->string('address')->nullable(),
            'qualifications' => fn (Blueprint $table) => $table->json('qualifications')->nullable(),
            'specialties' => fn (Blueprint $table) => $table->json('specialties')->nullable(),
            'professional_status' => fn (Blueprint $table) => $table->string('professional_status')->default('active'),
            'hired_on' => fn (Blueprint $table) => $table->date('hired_on')->nullable(),
            'left_on' => fn (Blueprint $table) => $table->date('left_on')->nullable(),
            'notes' => fn (Blueprint $table) => $table->text('notes')->nullable(),
        ];

        foreach ($profileColumns as $column => $definition) {
            if (! Schema::hasColumn('teacher_profiles', $column)) {
                Schema::table('teacher_profiles', $definition);
            }
        }

        if (! Schema::hasTable('teacher_availabilities')) {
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
                $table->index(['school_id', 'school_membership_id', 'day_of_week'], 'teacher_avail_school_member_day_idx');
            });
        }

        if (! Schema::hasTable('teacher_assignment_history')) {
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
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_assignment_history');
        Schema::dropIfExists('teacher_availabilities');
        if (Schema::hasColumn('teacher_profiles', 'school_membership_id')) {
            Schema::table('teacher_profiles', fn (Blueprint $table) => $table->dropConstrainedForeignId('school_membership_id'));
        }

        $profileColumns = ['phone', 'address', 'qualifications', 'specialties', 'professional_status', 'hired_on', 'left_on', 'notes'];
        $existingColumns = array_values(array_filter($profileColumns, fn (string $column): bool => Schema::hasColumn('teacher_profiles', $column)));
        if ($existingColumns !== []) {
            Schema::table('teacher_profiles', fn (Blueprint $table) => $table->dropColumn($existingColumns));
        }
    }
};
