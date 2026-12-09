<?php

namespace Tests\Feature\Oversight;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeacherOversightTest extends TestCase
{
    use RefreshDatabase;

    public function test_program_head_dashboard_includes_a_read_only_records_tour(): void
    {
        $programHead = User::factory()->create(['role' => User::ROLE_PROGRAM_HEAD]);

        $this->actingAs($programHead)
            ->get(route('oversight.dashboard'))
            ->assertOk()
            ->assertSee('data-tour-page="oversight.dashboard"', false)
            ->assertSee('Start with your teacher overview')
            ->assertSee('data-page-tour-step', false)
            ->assertSee("Find a teacher's records", false)
            ->assertSee('Explore workbook sheets')
            ->assertSee('data-tour-user="'.$programHead->id.'"', false)
            ->assertDontSee('administrator')
            ->assertDontSee('registrar');
    }

    public function test_dean_has_the_mis_sidebar_and_read_only_oversight_access(): void
    {
        $dean = User::factory()->create(['role' => User::ROLE_DEAN]);
        $teacher = $this->createTeacher('teacher@example.test', null);
        $course = $teacher->courses()->firstOrFail();

        $this->actingAs($dean)
            ->get(route('approvals.index'))
            ->assertOk()
            ->assertSee(route('oversight.dashboard'))
            ->assertSee(route('oversight.teachers.index'))
            ->assertSee(route('oversight.workbook.index'))
            ->assertSee(route('approvals.index'));

        $this->get(route('oversight.dashboard'))
            ->assertOk()
            ->assertSee($teacher->email)
            ->assertSee('first-stage grade approvals');

        $this->get(route('oversight.teachers.index'))
            ->assertOk()
            ->assertSee('DEAN')
            ->assertSee($teacher->email);

        $this->get(route('oversight.teachers.show', $teacher))
            ->assertOk()
            ->assertSee('Read-only class overview')
            ->assertDontSee('Assign program head')
            ->assertDontSee('Add class/course');

        $this->get(route('oversight.workbook.index'))
            ->assertOk()
            ->assertSee($course->course_code);
    }

    public function test_program_head_can_view_only_assigned_teachers_and_their_workbook_read_only(): void
    {
        $programHead = User::factory()->create(['role' => User::ROLE_PROGRAM_HEAD]);
        $otherProgramHead = User::factory()->create(['role' => User::ROLE_PROGRAM_HEAD]);
        $assignedTeacher = $this->createTeacher('assigned@example.test', $programHead);
        $otherTeacher = $this->createTeacher('other@example.test', $otherProgramHead);
        $assignedCourse = $assignedTeacher->courses()->firstOrFail();
        $otherCourse = $otherTeacher->courses()->firstOrFail();

        $this->actingAs($programHead)
            ->get(route('oversight.teachers.index'))
            ->assertOk()
            ->assertSee('data-tour-page="oversight.teachers.index"', false)
            ->assertSee('Review your assigned teachers')
            ->assertSee('data-page-tour-step', false)
            ->assertSee($assignedTeacher->email)
            ->assertDontSee($otherTeacher->email);

        $this->get(route('oversight.teachers.show', $assignedTeacher))
            ->assertOk()
            ->assertSee('data-tour-page="oversight.teachers.show"', false)
            ->assertSee('Check the teacher and class')
            ->assertSee('data-page-tour-step', false)
            ->assertSee('Read-only class overview')
            ->assertDontSee('Assign program head')
            ->assertDontSee('Add class/course');

        $this->get(route('oversight.teachers.show', $otherTeacher))
            ->assertNotFound();

        $this->get(route('oversight.workbook.show', [
            'sheet' => 'student-names',
            'course' => $assignedCourse->id,
        ]))
            ->assertOk()
            ->assertSee($assignedTeacher->name)
            ->assertSee('ACADEMIC YEAR')
            ->assertSee('FROM DATE')
            ->assertSee('TO DATE');

        $this->get(route('oversight.workbook.show', [
            'sheet' => 'student-names',
            'course' => $otherCourse->id,
        ]))
            ->assertNotFound();

        $this->get(route('dashboard'))->assertRedirect(route('oversight.dashboard'));
        $this->post(route('admin.teachers.store'), [])->assertForbidden();
        $this->patch(route('admin.teachers.program-head.update', $assignedTeacher), [
            'program_head_id' => '',
        ])->assertForbidden();
        $this->post(route('admin.teachers.courses.store', $assignedTeacher), [])->assertForbidden();
    }

    public function test_registrar_can_view_all_teacher_records_but_cannot_edit_them(): void
    {
        $programHead = User::factory()->create(['role' => User::ROLE_PROGRAM_HEAD]);
        $firstTeacher = $this->createTeacher('first@example.test', $programHead);
        $secondTeacher = $this->createTeacher('second@example.test', null);
        $registrar = User::factory()->create(['role' => User::ROLE_REGISTRAR]);

        $this->actingAs($registrar)
            ->get(route('oversight.teachers.index'))
            ->assertOk()
            ->assertDontSee('data-workflow-tour', false)
            ->assertDontSee('data-page-tour-replay', false)
            ->assertSee($firstTeacher->email)
            ->assertSee($secondTeacher->email);

        $this->get(route('oversight.teachers.show', $secondTeacher))->assertOk();
        $this->get(route('oversight.workbook.show', [
            'sheet' => 'student-names',
            'course' => $secondTeacher->courses()->firstOrFail()->id,
        ]))
            ->assertOk()
            ->assertSee('ACADEMIC YEAR')
            ->assertSee('FROM DATE')
            ->assertSee('TO DATE');
        $this->get(route('dashboard'))->assertRedirect(route('oversight.dashboard'));
        $this->post(route('attendance.store'), [])->assertForbidden();
        $this->get(route('admin.teachers.index'))->assertForbidden();
        $this->patch(route('admin.teachers.program-head.update', $secondTeacher), [
            'program_head_id' => '',
        ])->assertForbidden();
        $this->post(route('admin.teachers.courses.store', $secondTeacher), [])->assertForbidden();
    }

    public function test_mis_can_view_all_teacher_records_but_cannot_edit_them(): void
    {
        $programHead = User::factory()->create(['role' => User::ROLE_PROGRAM_HEAD]);
        $firstTeacher = $this->createTeacher('mis.first@example.test', $programHead);
        $secondTeacher = $this->createTeacher('mis.second@example.test', null);
        $mis = User::factory()->create(['role' => User::ROLE_MIS]);

        $this->actingAs($mis)
            ->get(route('oversight.teachers.index'))
            ->assertOk()
            ->assertSee($firstTeacher->email)
            ->assertSee($secondTeacher->email)
            ->assertDontSee('data-workflow-tour', false);

        $this->get(route('oversight.teachers.show', $secondTeacher))
            ->assertOk()
            ->assertSee('Read-only class overview')
            ->assertDontSee('Assign program head')
            ->assertDontSee('Add class/course');

        $this->get(route('oversight.workbook.show', [
            'sheet' => 'student-names',
            'course' => $secondTeacher->courses()->firstOrFail()->id,
        ]))->assertOk();

        $this->post(route('attendance.store'), [])->assertForbidden();
        $this->post(route('admin.teachers.store'), [])->assertForbidden();
        $this->patch(route('admin.teachers.program-head.update', $secondTeacher), [
            'program_head_id' => '',
        ])->assertForbidden();
    }

    public function test_program_head_and_registrar_sign_in_to_their_oversight_directory(): void
    {
        $programHead = User::factory()->create(['role' => User::ROLE_PROGRAM_HEAD]);
        $this->actingAs($programHead)
            ->get(route('home'))
            ->assertRedirect(route('oversight.dashboard'));
        $this->get(route('dashboard'))
            ->assertRedirect(route('oversight.dashboard'));

        $registrar = User::factory()->create(['role' => User::ROLE_REGISTRAR]);
        $this->actingAs($registrar)
            ->get(route('home'))
            ->assertRedirect(route('oversight.dashboard'));
        $this->get(route('dashboard'))
            ->assertRedirect(route('oversight.dashboard'));
    }

    public function test_program_head_login_does_not_redirect_to_an_intended_teacher_dashboard(): void
    {
        $programHead = User::factory()->create(['role' => User::ROLE_PROGRAM_HEAD]);

        $this->get(route('dashboard'))->assertRedirect(route('login'));

        $this->post(route('login.store'), [
            'email' => $programHead->email,
            'password' => 'password',
        ])->assertRedirect(route('oversight.dashboard'));
    }

    private function createTeacher(string $email, ?User $programHead): User
    {
        $teacher = User::factory()->create([
            'email' => $email,
            'role' => User::ROLE_TEACHER,
            'program_head_id' => $programHead?->id,
        ]);
        $teacher->courses()->create([
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'ENTREP '.$teacher->id,
            'course_title' => 'Entrepreneurship',
            'section' => 'ENTREP '.$teacher->id.'-A',
            'credits' => 3,
        ]);

        return $teacher;
    }
}
