<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schoolColumns = [
            'logo_path' => fn (Blueprint $table) => $table->string('logo_path')->nullable(),
            'school_type' => fn (Blueprint $table) => $table->string('school_type')->nullable(),
            'phone' => fn (Blueprint $table) => $table->string('phone', 50)->nullable(),
            'email' => fn (Blueprint $table) => $table->string('email')->nullable(),
            'website' => fn (Blueprint $table) => $table->string('website')->nullable(),
            'address_line' => fn (Blueprint $table) => $table->string('address_line')->nullable(),
            'city' => fn (Blueprint $table) => $table->string('city')->nullable(),
            'commune' => fn (Blueprint $table) => $table->string('commune')->nullable(),
            'department' => fn (Blueprint $table) => $table->string('department')->nullable(),
            'country' => fn (Blueprint $table) => $table->string('country')->default('Bénin'),
            'director_name' => fn (Blueprint $table) => $table->string('director_name')->nullable(),
            'director_phone' => fn (Blueprint $table) => $table->string('director_phone', 50)->nullable(),
            'director_email' => fn (Blueprint $table) => $table->string('director_email')->nullable(),
            'promoter_name' => fn (Blueprint $table) => $table->string('promoter_name')->nullable(),
            'promoter_phone' => fn (Blueprint $table) => $table->string('promoter_phone', 50)->nullable(),
            'promoter_email' => fn (Blueprint $table) => $table->string('promoter_email')->nullable(),
            'archived_at' => fn (Blueprint $table) => $table->timestamp('archived_at')->nullable(),
        ];

        foreach ($schoolColumns as $column => $definition) {
            if (! Schema::hasColumn('schools', $column)) {
                Schema::table('schools', $definition);
            }
        }

        // academic_years and school_classes already receive their school-scoped columns
        // in 2026_12_09_130000_create_student_accounts_and_parent_access.
        if (! Schema::hasTable('school_levels')) {
            Schema::create('school_levels', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
                $table->string('cycle');
                $table->string('name');
                $table->string('code')->nullable();
                $table->unsignedSmallInteger('position')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->unique(['school_id', 'cycle', 'name']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('school_levels');
        Schema::table('schools', function (Blueprint $table): void {
            $columns = [
                'logo_path', 'school_type', 'phone', 'email', 'website', 'address_line', 'city', 'commune',
                'department', 'country', 'director_name', 'director_phone', 'director_email', 'promoter_name',
                'promoter_phone', 'promoter_email', 'archived_at',
            ];
            $existing = array_filter($columns, fn (string $column): bool => Schema::hasColumn('schools', $column));
            if ($existing !== []) {
                $table->dropColumn($existing);
            }
        });
    }
};
