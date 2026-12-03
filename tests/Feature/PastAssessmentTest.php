<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PastAssessmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_search_assessments_across_owned_courses_without_seeing_other_teachers_data(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $entrepreneurship = $this->createCourse($teacher, 'ENTREP 102', 'Entrepreneurship');
        $history = $this->createCourse($teacher, 'HIST 201', 'Philippine History');
        $this->createAssessment($entrepreneurship, 'Business Plan Quiz');
        $historyAssessment = $this->createAssessment($history, 'Rizal Reflection Paper');

        $otherTeacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $otherCourse = $this->createCourse($otherTeacher, 'ENTREP 202', 'Business Planning');
        $this->createAssessment($otherCourse, 'Business Plan Quiz');

        $response = $this->actingAs($teacher)
            ->get(route('past-assessments.index', ['q' => 'Philippine History']));

        $response->assertOk()
            ->assertSee('Past assessments')
            ->assertSee('Rizal Reflection Paper')
            ->assertSee('HIST 201')
            ->assertSee(route('past-assessments.show', $historyAssessment), false)
            ->assertDontSee('Business Plan Quiz')
            ->assertDontSee('ENTREP 202');

        $this->get(route('past-assessments.index', ['q' => 'Business Plan Quiz']))
            ->assertOk()
            ->assertSee('1 assessment')
            ->assertSee('ENTREP 102')
            ->assertDontSee('ENTREP 202');
    }

    public function test_teacher_without_courses_can_open_the_empty_assessment_archive(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);

        $this->actingAs($teacher)
            ->get(route('past-assessments.index'))
            ->assertOk()
            ->assertSee('No past assessments found');
    }

    public function test_teacher_can_open_a_past_assessment_and_view_every_students_score(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $course = $this->createCourse($teacher, 'ENTREP 102', 'Entrepreneurship');
        $assessment = $this->createAssessment($course, 'Business Plan Quiz');
        $otherAssessment = $this->createAssessment($course, 'Marketing Review', 2);
        $gradedStudent = $course->students()->create([
            'student_number' => 'DEMO-TEST-0001',
            'last_name' => 'Example',
            'first_name' => 'Alex',
        ]);
        $ungradedStudent = $course->students()->create([
            'student_number' => 'DEMO-TEST-0002',
            'last_name' => 'Example',
            'first_name' => 'Mara',
        ]);
        $assessment->scores()->create(['student_id' => $gradedStudent->id, 'score' => 18.5]);
        $otherAssessment->scores()->create(['student_id' => $ungradedStudent->id, 'score' => 10]);

        $otherTeacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $otherCourse = $this->createCourse($otherTeacher, 'HIST 201', 'Philippine History');
        $otherTeachersAssessment = $this->createAssessment($otherCourse, 'Private assessment');

        $this->actingAs($teacher)
            ->get(route('past-assessments.show', $assessment))
            ->assertOk()
            ->assertSee('Business Plan Quiz')
            ->assertSee('DEMO-TEST-0001')
            ->assertSee('DEMO-TEST-0002')
            ->assertSee('18.50')
            ->assertSee('Not graded')
            ->assertDontSee('10.00');

        $this->get(route('past-assessments.show', $otherTeachersAssessment))
            ->assertNotFound();
    }

    public function test_non_teacher_cannot_open_the_assessment_archive(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->get(route('past-assessments.index'))
            ->assertForbidden();
    }

    public function test_search_results_are_paginated_and_keep_the_search_query(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $course = $this->createCourse($teacher, 'ENTREP 102', 'Entrepreneurship');

        for ($position = 1; $position <= 16; $position++) {
            $this->createAssessment($course, sprintf('Assessment Archive %02d', $position), $position);
        }

        $this->actingAs($teacher)
            ->get(route('past-assessments.index', ['q' => 'Assessment Archive', 'page' => 2]))
            ->assertOk()
            ->assertSee('Assessment Archive 01')
            ->assertDontSee('Assessment Archive 16')
            ->assertSee('q=Assessment');
    }

    private function createCourse(User $teacher, string $courseCode, string $courseTitle): Course
    {
        return $teacher->courses()->create([
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => $courseCode,
            'course_title' => $courseTitle,
            'section' => $courseCode.'-A',
            'credits' => 3,
        ]);
    }

    private function createAssessment(Course $course, string $title, int $position = 1): Assessment
    {
        return $course->assessments()->create([
            'term' => 'midterm',
            'category' => 'written',
            'title' => $title,
            'max_score' => 100,
            'position' => $position,
        ]);
    }
}
