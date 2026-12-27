<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeacherCourseTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_create_a_course_without_creating_sample_records(): void
    {
        $teacher = User::factory()->create();
        $this->actingAs($teacher);

        $this->post(route('courses.store'), [
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'ENTREP 102',
            'course_title' => 'Entrepreneurship',
            'section' => 'ENTREP 102-A',
            'schedule_day' => 'MWF',
            'schedule_time' => '9:00 AM',
            'credits' => 3,
            'room' => '201',
            'department' => 'Business',
        ])->assertRedirect(route('dashboard'))
            ->assertSessionHas('success', 'Course created and selected.');

        $course = $teacher->courses()->firstOrFail();
        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'schedule' => 'MWF · 9:00 AM',
        ]);
        $this->assertDatabaseCount('students', 0);
        $this->assertDatabaseCount('assessments', 0);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('ENTREP 102')
            ->assertSessionHas('active_course_id', $course->id);
    }

    public function test_teacher_can_edit_course_day_and_time(): void
    {
        $teacher = User::factory()->create();
        $course = $this->createCourse($teacher, 'ENTREP 102', 'ENTREP 102-A');
        $course->update(['schedule' => 'MTH · 7:00–8:30 AM']);

        $this->actingAs($teacher)
            ->get(route('courses.edit', $course))
            ->assertOk()
            ->assertSee('name="schedule_day" value="MTH"', false)
            ->assertSee('name="schedule_time" value="7:00-8:30 AM"', false)
            ->assertSee('name="passing_threshold"', false);

        $this->patch(route('courses.update', $course), [
            'semester' => $course->semester,
            'academic_year' => $course->academic_year,
            'course_code' => $course->course_code,
            'course_title' => $course->course_title,
            'section' => $course->section,
            'schedule_day' => 'MWF',
            'schedule_time' => '8:00 – 9:30 AM',
            'credits' => $course->credits,
            'room' => $course->room,
            'department' => $course->department,
            'passing_threshold' => 67.5,
        ])->assertRedirect(route('courses.index'));

        $course->refresh();
        $this->assertSame('MWF · 8:00 – 9:30 AM', $course->schedule);
        $this->assertSame('67.50', $course->passing_threshold);
    }

    public function test_first_course_route_opens_the_creation_modal_on_the_course_list(): void
    {
        $this->actingAs(User::factory()->create());
        $modalUrl = route('courses.index', ['create' => 1]);

        $this->get(route('courses.create'))
            ->assertRedirect($modalUrl);

        $this->get(route('dashboard'))
            ->assertRedirect($modalUrl);

        $this->get($modalUrl)
            ->assertOk()
            ->assertSee('data-auto-open', false)
            ->assertSee('Add a course');
    }

    public function test_course_add_modal_reopens_after_validation_errors(): void
    {
        $teacher = User::factory()->create();
        $this->createCourse($teacher, 'ENTREP 102', 'ENTREP 102-A');
        $this->actingAs($teacher);

        $this->get(route('courses.index'))
            ->assertOk()
            ->assertSee('data-open-modal="add-course"', false)
            ->assertSee('id="add-course"', false);

        $this->from(route('courses.index'))
            ->followingRedirects()
            ->post(route('courses.store'), [])
            ->assertOk()
            ->assertSee('data-auto-open', false)
            ->assertSee('The semester field is required.');
    }

    public function test_teacher_can_switch_courses_without_exposing_other_course_records(): void
    {
        $teacher = User::factory()->create();
        $firstCourse = $this->createCourse($teacher, 'ENTREP 102', 'ENTREP 102-A');
        $secondCourse = $this->createCourse($teacher, 'HIST 101', 'HIST 101-A');
        $firstCourse->students()->create([
            'student_number' => 'TEST-STUDENT-ONE',
            'last_name' => 'First',
            'first_name' => 'Student',
        ]);
        $secondCourse->students()->create([
            'student_number' => 'TEST-STUDENT-TWO',
            'last_name' => 'Second',
            'first_name' => 'Student',
        ]);
        $this->actingAs($teacher);

        $this->post(route('courses.activate'), ['course_id' => $secondCourse->id])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('active_course_id', $secondCourse->id);

        $this->get(route('students.index'))
            ->assertOk()
            ->assertSee('TEST-STUDENT-TWO')
            ->assertDontSee('TEST-STUDENT-ONE');

        $this->get(route('workbook.show', 'student-names'))
            ->assertOk()
            ->assertSee('TEST-STUDENT-TWO')
            ->assertDontSee('TEST-STUDENT-ONE');
    }

    public function test_teacher_cannot_activate_another_teachers_course(): void
    {
        $teacher = User::factory()->create();
        $otherTeacher = User::factory()->create();
        $course = $this->createCourse($otherTeacher, 'HIST 101', 'HIST 101-A');
        $ownedCourse = $this->createCourse($teacher, 'ENTREP 102', 'ENTREP 102-A');
        $this->actingAs($teacher);

        $this->from(route('courses.index'))
            ->post(route('courses.activate'), ['course_id' => $course->id])
            ->assertSessionHasErrors('course_id');

        $this->assertSame($ownedCourse->id, session('active_course_id'));
    }

    private function createCourse(User $teacher, string $code, string $section): Course
    {
        return $teacher->courses()->create([
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => $code,
            'course_title' => $code.' Course',
            'section' => $section,
            'credits' => 3,
        ]);
    }
}
