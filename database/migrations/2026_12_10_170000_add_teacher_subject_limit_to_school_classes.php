<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('school_classes', function (Blueprint $table): void {
            $table->unsignedSmallInteger('teacher_subject_limit')->nullable()->default(1);
        });

        DB::table('school_classes')
            ->join('school_levels', 'school_levels.id', '=', 'school_classes.school_level_id')
            ->whereRaw('LOWER(school_levels.cycle) LIKE ?', ['%prim%'])
            ->update(['school_classes.teacher_subject_limit' => null]);
    }

    public function down(): void
    {
        Schema::table('school_classes', function (Blueprint $table): void {
            $table->dropColumn('teacher_subject_limit');
        });
    }
};
