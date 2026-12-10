<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_categories', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'name']);
        });

        Schema::table('fees', function (Blueprint $table): void {
            $table->foreignUuid('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('school_class_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('fee_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type')->default('tuition');
            $table->boolean('is_active')->default(true);
            $table->index(['school_id', 'academic_year_id', 'is_active']);
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->string('method')->default('cash');
            $table->string('receipt_number')->nullable()->unique();
            $table->foreignUuid('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('cancelled_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->index(['school_id', 'status', 'paid_at']);
        });

        Schema::table('payment_allocations', function (Blueprint $table): void {
            $table->index(['enrollment_id', 'fee_id']);
        });

        Schema::create('payment_audit_events', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('payment_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event');
            $table->json('details')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_audit_events');
        Schema::table('payment_allocations', function (Blueprint $table): void {
            $table->dropIndex(['enrollment_id', 'fee_id']);
        });
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropForeign(['recorded_by_user_id']);
            $table->dropForeign(['cancelled_by_user_id']);
            $table->dropIndex(['school_id', 'status', 'paid_at']);
            $table->dropUnique(['receipt_number']);
            $table->dropColumn(['method', 'receipt_number', 'recorded_by_user_id', 'cancelled_by_user_id', 'cancelled_at', 'cancellation_reason']);
        });
        Schema::table('fees', function (Blueprint $table): void {
            $table->dropForeign(['academic_year_id']);
            $table->dropForeign(['school_class_id']);
            $table->dropForeign(['fee_category_id']);
            $table->dropIndex(['school_id', 'academic_year_id', 'is_active']);
            $table->dropColumn(['academic_year_id', 'school_class_id', 'fee_category_id', 'type', 'is_active']);
        });
        Schema::dropIfExists('fee_categories');
    }
};
