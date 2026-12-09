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
        Schema::table('report_exports', function (Blueprint $table): void {
            $table->foreignUuid('school_id')->after('id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->nullable()->after('school_id')->constrained()->nullOnDelete();
            $table->string('report_type', 40);
            $table->string('format', 10);
            $table->json('filters')->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->index(['school_id', 'report_type', 'generated_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('report_exports', function (Blueprint $table): void {
            $table->dropForeign(['school_id']);
            $table->dropForeign(['user_id']);
            $table->dropIndex(['school_id', 'report_type', 'generated_at']);
            $table->dropColumn(['school_id', 'user_id', 'report_type', 'format', 'filters', 'generated_at']);
        });
    }
};
