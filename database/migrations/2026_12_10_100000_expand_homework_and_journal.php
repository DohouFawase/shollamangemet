<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('homework', function (Blueprint $table): void {
            $table->foreignUuid('subject_id')->nullable()->after('school_class_id')->constrained('subjects')->nullOnDelete();
            $table->string('status')->default('published');
            $table->foreignUuid('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->index(['school_id', 'school_class_id', 'status', 'due_at'], 'homework_class_status_due_index');
        });

        Schema::table('homework_submissions', function (Blueprint $table): void {
            $table->string('completion_status')->nullable();
            $table->text('completion_note')->nullable();
            $table->timestamp('completion_marked_at')->nullable();
            $table->foreignUuid('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('teacher_feedback')->nullable();
            $table->timestamp('reviewed_at')->nullable();
        });

        Schema::create('homework_attachments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('homework_id')->constrained('homework')->cascadeOnDelete();
            $table->foreignUuid('uploaded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('original_name');
            $table->string('file_path');
            $table->string('mime_type', 150)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->timestamps();
            $table->index(['homework_id', 'created_at']);
        });

        Schema::create('class_journal_entries', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('school_class_id')->constrained('school_classes')->cascadeOnDelete();
            $table->foreignUuid('subject_id')->constrained('subjects')->restrictOnDelete();
            $table->foreignUuid('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('studied_on');
            $table->text('lesson');
            $table->text('observations')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'school_class_id', 'studied_on'], 'journal_school_class_date_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_journal_entries');
        Schema::dropIfExists('homework_attachments');
        Schema::table('homework_submissions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('reviewed_by_user_id');
            $table->dropColumn(['completion_status', 'completion_note', 'completion_marked_at', 'teacher_feedback', 'reviewed_at']);
        });
        Schema::table('homework', function (Blueprint $table): void {
            $table->dropIndex('homework_class_status_due_index');
            $table->dropConstrainedForeignId('subject_id');
            $table->dropConstrainedForeignId('created_by_user_id');
            $table->dropColumn(['status', 'published_at', 'archived_at']);
        });
    }
};
