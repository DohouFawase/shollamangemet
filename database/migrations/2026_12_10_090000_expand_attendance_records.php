<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table): void {
            $table->date('attendance_date')->nullable()->after('enrollment_id');
            $table->unsignedSmallInteger('late_minutes')->nullable();
            $table->timestamp('early_departure_at')->nullable();
            $table->text('absence_reason')->nullable();
            $table->foreignUuid('justification_document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->string('justification_status')->default('not_required');
            $table->text('justification_review_note')->nullable();
            $table->foreignUuid('marked_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('justification_reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('justification_reviewed_at')->nullable();
            $table->unique(['school_id', 'enrollment_id', 'attendance_date'], 'attendance_school_enrollment_date_unique');
            $table->index(['school_id', 'attendance_date', 'status'], 'attendance_school_date_status_index');
        });

        DB::table('attendances')->whereNull('attendance_date')->whereNotNull('occurred_at')
            ->update(['attendance_date' => DB::raw('DATE(occurred_at)')]);
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table): void {
            $table->dropUnique('attendance_school_enrollment_date_unique');
            $table->dropIndex('attendance_school_date_status_index');
            $table->dropConstrainedForeignId('justification_document_id');
            $table->dropConstrainedForeignId('marked_by_user_id');
            $table->dropConstrainedForeignId('justification_reviewed_by_user_id');
            $table->dropColumn([
                'attendance_date', 'late_minutes', 'early_departure_at', 'absence_reason', 'justification_status',
                'justification_review_note', 'justification_reviewed_at',
            ]);
        });
    }
};
