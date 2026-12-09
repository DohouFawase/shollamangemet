<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enrollments', function (Blueprint $table): void {
            $table->string('enrollment_number', 80)->nullable();
            $table->text('rejection_reason')->nullable();
            $table->text('departure_reason')->nullable();
            $table->string('transferred_to_school')->nullable();
            $table->foreignUuid('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->decimal('registration_fee_amount', 12, 2)->nullable();
            $table->string('registration_fee_currency', 3)->default('XOF');
            $table->string('registration_fee_status')->default('not_recorded');
            $table->unique(['school_id', 'enrollment_number'], 'enrollment_school_number_unique');
        });

        Schema::create('enrollment_document_reviews', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('enrollment_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('document_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_verified')->default(false);
            $table->text('review_note')->nullable();
            $table->foreignUuid('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['enrollment_id', 'document_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollment_document_reviews');
        Schema::table('enrollments', function (Blueprint $table): void {
            $table->dropUnique('enrollment_school_number_unique');
            $table->dropConstrainedForeignId('reviewed_by_user_id');
            $table->dropColumn([
                'enrollment_number', 'rejection_reason', 'departure_reason', 'transferred_to_school', 'reviewed_at',
                'registration_fee_amount', 'registration_fee_currency', 'registration_fee_status',
            ]);
        });
    }
};
