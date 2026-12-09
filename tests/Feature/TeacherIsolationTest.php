<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Database\Seeders\GradebookSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeacherIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_cannot_read_or_change_another_teachers_records(): void
    {
        $this->seed(GradebookSeeder::class);
        $course = Course::whereNull('teacher_id')->firstOrFail();
        $teacher = User::factory()->create();
        $course->teacher()->associate($teacher);
        $course->save();

        $otherTeacher = User::factory()->create();
        $otherCourse = $otherTeacher->courses()->create([
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'HIST 101',
            'course_title' => 'World History',
            'section' => 'HIST 101-A',
            'credits' => 3,
        ]);
        $otherStudent = $otherCourse->students()->create([
            'student_number' => 'TEST-OTHER-STUDENT',
            'last_name' => 'Other',
            'first_name' => 'Student',
        ]);
        $otherAssessment = $otherCourse->assessments()->create([
            'term' => 'midterm',
            'category' => 'written',
            'title' => 'Other course quiz',
            'max_score' => 10,
            'position' => 1,
        ]);

        $this->actingAs($teacher)
            ->get(route('students.edit', $otherStudent))
            ->assertNotFound();

        $this->patch(route('students.update', $otherStudent), [
            'student_number' => $otherStudent->student_number,
            'program' => 'BPA',
            'last_name' => $otherStudent->last_name,
            'first_name' => $otherStudent->first_name,
            'middle_initial' => $otherStudent->middle_initial,
            'status' => 'dropped',
        ])->assertNotFound();

        $this->get(route('assessments.edit', $otherAssessment))
            ->assertNotFound();

        $this->patch(route('assessments.update', $otherAssessment), [
            'term' => 'midterm',
            'category' => 'written',
            'title' => 'Changed by another teacher',
            'max_score' => 10,
        ])->assertNotFound();

        $this->patch(route('students.status', $otherStudent), ['status' => 'dropped'])
            ->assertNotFound();

        $this->post(route('assessments.scores', $otherAssessment), [
            'scores' => [$otherStudent->id => 8],
        ])->assertNotFound();

        $this->assertDatabaseHas('students', [
            'id' => $otherStudent->id,
            'status' => 'active',
        ]);
        $this->assertDatabaseMissing('student_scores', [
            'student_id' => $otherStudent->id,
            'assessment_id' => $otherAssessment->id,
        ]);
    }
}
