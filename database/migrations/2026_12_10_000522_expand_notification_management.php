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
        Schema::table('notification_preferences', function (Blueprint $table): void {
            $table->foreignUuid('school_id')->after('id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->after('school_id')->constrained()->cascadeOnDelete();
            $table->string('notification_type', 50);
            $table->json('channels')->nullable();
            $table->unique(['school_id', 'user_id', 'notification_type'], 'notification_preference_scope_unique');
        });

        Schema::create('school_announcements', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('author_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 180);
            $table->text('body');
            $table->string('audience', 20)->default('all');
            $table->string('status', 20)->default('published');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'status', 'published_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('school_announcements');
        Schema::table('notification_preferences', function (Blueprint $table): void {
            $table->dropForeign(['school_id']);
            $table->dropForeign(['user_id']);
            $table->dropUnique('notification_preference_scope_unique');
            $table->dropColumn(['school_id', 'user_id', 'notification_type', 'channels']);
        });
    }
};
