<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table): void {
            $table->foreignUuid('enrollment_id')->nullable()->after('student_id')->constrained()->nullOnDelete();
            $table->foreignUuid('teacher_membership_id')->nullable()->after('enrollment_id')->constrained('school_memberships')->nullOnDelete();
            $table->string('original_name')->nullable();
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->boolean('is_confidential')->default(false);
            $table->foreignUuid('uploaded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('archived_at')->nullable();
            $table->index(['school_id', 'category', 'archived_at'], 'documents_school_category_archive_index');
            $table->index(['school_id', 'teacher_membership_id'], 'documents_school_teacher_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table): void {
            $table->dropForeign(['enrollment_id']);
            $table->dropForeign(['teacher_membership_id']);
            $table->dropForeign(['uploaded_by_user_id']);
            $table->dropIndex('documents_school_category_archive_index');
            $table->dropIndex('documents_school_teacher_index');
            $table->dropColumn(['enrollment_id', 'teacher_membership_id', 'original_name', 'mime_type', 'file_size', 'is_confidential', 'uploaded_by_user_id', 'archived_at']);
        });
    }
};
