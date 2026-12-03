<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('teacher_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('semester', 40);
            $table->string('academic_year', 20);
            $table->string('course_code', 40);
            $table->string('course_title', 180);
            $table->string('section', 80);
            $table->string('schedule', 120)->nullable();
            $table->unsignedTinyInteger('credits')->default(3);
            $table->string('room', 60)->nullable();
            $table->string('department', 120)->nullable();
            $table->timestamps();
            $table->unique(['course_code', 'section', 'academic_year']);
        });

        $courseId = null;
        $hasExistingGradebookData = collect(['students', 'assessments', 'attendance_sessions'])
            ->contains(fn (string $tableName): bool => DB::table($tableName)->exists());

        if ($hasExistingGradebookData) {
            $now = now();

            DB::table('courses')->insert([
                'semester' => '1st Semester',
                'academic_year' => '2026-2027',
                'course_code' => 'GED 1009',
                'course_title' => 'Life and Works of Rizal',
                'section' => 'ENTREP 102',
                'schedule' => 'MTH · 7:00–8:30 AM',
                'credits' => 3,
                'room' => '102',
                'department' => 'IABME',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $courseId = DB::table('courses')
                ->where('course_code', 'GED 1009')
                ->where('section', 'ENTREP 102')
                ->where('academic_year', '2026-2027')
                ->value('id');
        }

        foreach (['students', 'assessments', 'attendance_sessions'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->foreignId('course_id')->nullable()->constrained()->cascadeOnDelete();
            });

            if ($courseId !== null) {
                DB::table($tableName)->whereNull('course_id')->update(['course_id' => $courseId]);
            }
        }

        Schema::table('students', function (Blueprint $table): void {
            $table->dropUnique('students_student_number_unique');
            $table->unique(['course_id', 'student_number']);
        });

        Schema::table('assessments', function (Blueprint $table): void {
            $table->dropUnique('assessments_term_title_unique');
            $table->unique(['course_id', 'term', 'title']);
        });

        Schema::table('attendance_sessions', function (Blueprint $table): void {
            $table->dropUnique('attendance_sessions_date_unique');
            $table->unique(['course_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::table('attendance_sessions', function (Blueprint $table): void {
            $table->dropUnique(['course_id', 'date']);
            $table->dropForeign(['course_id']);
            $table->dropColumn('course_id');
            $table->unique('date');
        });

        Schema::table('assessments', function (Blueprint $table): void {
            $table->dropUnique(['course_id', 'term', 'title']);
            $table->dropForeign(['course_id']);
            $table->dropColumn('course_id');
            $table->unique(['term', 'title']);
        });

        Schema::table('students', function (Blueprint $table): void {
            $table->dropUnique(['course_id', 'student_number']);
            $table->dropForeign(['course_id']);
            $table->dropColumn('course_id');
            $table->unique('student_number');
        });

        Schema::dropIfExists('courses');
    }
};
