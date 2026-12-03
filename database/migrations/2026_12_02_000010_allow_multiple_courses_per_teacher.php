<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table): void {
            $table->index('teacher_id');
        });

        Schema::table('courses', function (Blueprint $table): void {
            $table->dropUnique('courses_teacher_id_unique');
        });
    }

    public function down(): void
    {
        $hasTeachersWithMultipleCourses = DB::table('courses')
            ->select('teacher_id')
            ->whereNotNull('teacher_id')
            ->groupBy('teacher_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasTeachersWithMultipleCourses) {
            throw new RuntimeException('Cannot restore one-course-per-teacher while teachers have multiple courses.');
        }

        Schema::table('courses', function (Blueprint $table): void {
            $table->unique('teacher_id');
        });

        Schema::table('courses', function (Blueprint $table): void {
            $table->dropIndex('courses_teacher_id_index');
        });
    }
};
