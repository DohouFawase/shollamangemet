<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['grading_rules', 'rounding_rules', 'promotion_rules'] as $column) {
            if (! Schema::hasColumn('academic_years', $column)) {
                Schema::table('academic_years', fn (Blueprint $table) => $table->json($column)->nullable());
            }
        }

        $periodColumns = [
            'school_id' => fn (Blueprint $table) => $table->foreignUuid('school_id')->nullable()->constrained()->cascadeOnDelete(),
            'academic_year_id' => fn (Blueprint $table) => $table->foreignUuid('academic_year_id')->nullable()->constrained()->cascadeOnDelete(),
            'name' => fn (Blueprint $table) => $table->string('name')->nullable(),
            'type' => fn (Blueprint $table) => $table->string('type')->default('custom'),
            'starts_on' => fn (Blueprint $table) => $table->date('starts_on')->nullable(),
            'ends_on' => fn (Blueprint $table) => $table->date('ends_on')->nullable(),
            'grade_entry_deadline' => fn (Blueprint $table) => $table->date('grade_entry_deadline')->nullable(),
            'bulletin_publish_at' => fn (Blueprint $table) => $table->date('bulletin_publish_at')->nullable(),
            'status' => fn (Blueprint $table) => $table->string('status')->default('planned'),
            'closed_at' => fn (Blueprint $table) => $table->timestamp('closed_at')->nullable(),
        ];
        foreach ($periodColumns as $column => $definition) {
            if (! Schema::hasColumn('academic_periods', $column)) {
                Schema::table('academic_periods', $definition);
            }
        }

        $evaluationColumns = [
            'school_id' => fn (Blueprint $table) => $table->foreignUuid('school_id')->nullable()->constrained()->cascadeOnDelete(),
            'academic_year_id' => fn (Blueprint $table) => $table->foreignUuid('academic_year_id')->nullable()->constrained()->cascadeOnDelete(),
            'academic_period_id' => fn (Blueprint $table) => $table->foreignUuid('academic_period_id')->nullable()->constrained('academic_periods')->nullOnDelete(),
            'school_class_id' => fn (Blueprint $table) => $table->foreignUuid('school_class_id')->nullable()->constrained()->nullOnDelete(),
            'subject_id' => fn (Blueprint $table) => $table->foreignUuid('subject_id')->nullable()->constrained()->nullOnDelete(),
            'name' => fn (Blueprint $table) => $table->string('name')->nullable(),
            'type' => fn (Blueprint $table) => $table->string('type')->default('exam'),
            'scheduled_at' => fn (Blueprint $table) => $table->dateTime('scheduled_at')->nullable(),
            'maximum_score' => fn (Blueprint $table) => $table->decimal('maximum_score', 8, 2)->default(20),
            'coefficient' => fn (Blueprint $table) => $table->decimal('coefficient', 8, 2)->default(1),
            'description' => fn (Blueprint $table) => $table->text('description')->nullable(),
        ];
        foreach ($evaluationColumns as $column => $definition) {
            if (! Schema::hasColumn('evaluations', $column)) {
                Schema::table('evaluations', $definition);
            }
        }

        if (! Schema::hasTable('academic_decisions')) {
            Schema::create('academic_decisions', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
                $table->foreignUuid('academic_year_id')->constrained()->cascadeOnDelete();
                $table->foreignUuid('enrollment_id')->constrained()->cascadeOnDelete();
                $table->string('decision');
                $table->foreignUuid('next_school_class_id')->nullable()->constrained('school_classes')->nullOnDelete();
                $table->text('comment')->nullable();
                $table->foreignUuid('decided_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('decided_at')->nullable();
                $table->timestamps();
                $table->unique(['academic_year_id', 'enrollment_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_decisions');
        foreach ([
            'evaluations' => ['school_id', 'academic_year_id', 'academic_period_id', 'school_class_id', 'subject_id'],
            'academic_periods' => ['school_id', 'academic_year_id'],
        ] as $tableName => $foreignColumns) {
            foreach ($foreignColumns as $column) {
                if (Schema::hasColumn($tableName, $column)) {
                    Schema::table($tableName, fn (Blueprint $table) => $table->dropConstrainedForeignId($column));
                }
            }
        }

        foreach ([
            'evaluations' => ['name', 'type', 'scheduled_at', 'maximum_score', 'coefficient', 'description'],
            'academic_periods' => ['name', 'type', 'starts_on', 'ends_on', 'grade_entry_deadline', 'bulletin_publish_at', 'status', 'closed_at'],
            'academic_years' => ['grading_rules', 'rounding_rules', 'promotion_rules'],
        ] as $tableName => $columns) {
            $existing = array_values(array_filter($columns, fn (string $column): bool => Schema::hasColumn($tableName, $column)));
            if ($existing !== []) {
                Schema::table($tableName, fn (Blueprint $table) => $table->dropColumn($existing));
            }
        }
    }
};
