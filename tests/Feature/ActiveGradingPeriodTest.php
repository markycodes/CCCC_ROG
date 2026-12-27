<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\AttendanceEntry;
use App\Models\AttendanceSession;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ActiveGradingPeriodTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_period_is_persisted_and_used_after_the_teacher_reauthenticates(): void
    {
        ['teacher' => $teacher, 'course' => $course] = $this->createTeacherWithCourse();
        $course->assessments()->create([
            'term' => 'midterm',
            'category' => 'written',
            'title' => 'Midterm-only assessment',
            'max_score' => 20,
            'position' => 1,
        ]);
        $course->assessments()->create([
            'term' => 'final',
            'category' => 'written',
            'title' => 'Final-only assessment',
            'max_score' => 20,
            'position' => 1,
        ]);
        $otherTeacher = User::factory()->create();

        $this->actingAs($teacher)
            ->post(route('grading-period.update'), ['period' => 'final'])
            ->assertRedirect()
            ->assertSessionHas('success', 'Active grading period set to Final.');

        $this->assertDatabaseHas('users', [
            'id' => $teacher->id,
            'active_grading_period' => 'final',
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $otherTeacher->id,
            'active_grading_period' => 'midterm',
        ]);

        $this->actingAs(User::query()->findOrFail($teacher->id))
            ->withSession(['active_course_id' => $course->id])
            ->get(route('assessments.index', ['term' => 'midterm']))
            ->assertOk()
            ->assertSee('<option value="final" selected>Final</option>', false)
            ->assertSee('<button class="selected" type="submit" aria-pressed="true">Final', false)
            ->assertSee('Final-only assessment')
            ->assertDontSee('Midterm-only assessment');

        $this->get(route('grades.index'))
            ->assertOk()
            ->assertSee('<button class="selected" type="submit" aria-pressed="true">Final report', false);
    }

    public function test_teacher_cannot_select_an_unsupported_grading_period(): void
    {
        $teacher = User::factory()->create();

        $this->actingAs($teacher)
            ->from(route('dashboard'))
            ->post(route('grading-period.update'), ['period' => 'prelims'])
            ->assertSessionHasErrors([
                'period' => 'The selected period is invalid.',
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $teacher->id,
            'active_grading_period' => 'midterm',
        ]);
    }

    public function test_guest_must_sign_in_before_changing_the_active_grading_period(): void
    {
        $this->post(route('grading-period.update'), ['period' => 'final'])
            ->assertRedirect(route('login'));
    }

    public function test_teacher_without_courses_can_choose_a_period_from_the_course_workspace(): void
    {
        $teacher = User::factory()->create();

        $this->actingAs($teacher)
            ->get(route('courses.index'))
            ->assertOk()
            ->assertSee('id="active-grading-period"', false);

        $this->post(route('grading-period.update'), ['period' => 'final'])
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $teacher->id,
            'active_grading_period' => 'final',
        ]);
    }

    #[DataProvider('rolesWithoutTeacherAccess')]
    public function test_non_teacher_roles_cannot_change_the_active_grading_period(string $role): void
    {
        $user = User::factory()->create(['role' => $role]);

        $this->actingAs($user)
            ->post(route('grading-period.update'), ['period' => 'final'])
            ->assertForbidden();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'active_grading_period' => 'midterm',
        ]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function rolesWithoutTeacherAccess(): array
    {
        return [
            'administrator' => [User::ROLE_ADMIN],
            'program head' => [User::ROLE_PROGRAM_HEAD],
            'registrar' => [User::ROLE_REGISTRAR],
            'dean' => [User::ROLE_DEAN],
            'MIS' => [User::ROLE_MIS],
        ];
    }

    public function test_assessments_are_created_under_the_active_period_not_the_submitted_term(): void
    {
        ['teacher' => $teacher, 'course' => $course] = $this->createTeacherWithCourse('final');

        $response = $this->actingAs($teacher)
            ->withSession(['active_course_id' => $course->id])
            ->post(route('assessments.store'), [
                'term' => 'midterm',
                'category' => 'written',
                'title' => 'Final period assessment',
                'max_score' => 100,
            ]);

        $assessment = Assessment::query()->where('title', 'Final period assessment')->firstOrFail();
        $response->assertRedirect(route('assessments.index', [
            'term' => 'final',
            'assessment' => $assessment->id,
        ]))
            ->assertSessionHas('success', 'Assessment created. You can now enter student scores.');

        $this->assertDatabaseHas('assessments', [
            'id' => $assessment->id,
            'course_id' => $course->id,
            'term' => 'final',
            'title' => 'Final period assessment',
        ]);
    }

    public function test_scores_cannot_be_saved_for_an_assessment_outside_the_active_period(): void
    {
        ['teacher' => $teacher, 'course' => $course] = $this->createTeacherWithCourse('final');
        $student = $course->students()->create([
            'student_number' => 'ACTIVE-PERIOD-001',
            'first_name' => 'Period',
            'last_name' => 'Test',
        ]);
        $assessment = $course->assessments()->create([
            'term' => 'midterm',
            'category' => 'written',
            'title' => 'Midterm quiz',
            'max_score' => 10,
            'position' => 1,
        ]);

        $this->actingAs($teacher)
            ->withSession(['active_course_id' => $course->id])
            ->post(route('assessments.scores', $assessment), [
                'scores' => [$student->id => 8],
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('student_scores', [
            'student_id' => $student->id,
            'assessment_id' => $assessment->id,
        ]);
    }

    public function test_attendance_is_saved_under_the_active_period_not_the_submitted_term(): void
    {
        ['teacher' => $teacher, 'course' => $course] = $this->createTeacherWithCourse('final');
        $student = $course->students()->create([
            'student_number' => 'ACTIVE-PERIOD-002',
            'first_name' => 'Period',
            'last_name' => 'Test',
        ]);

        $this->actingAs($teacher)
            ->withSession(['active_course_id' => $course->id])
            ->post(route('attendance.store'), [
                'date' => '2026-10-20',
                'term' => 'midterm',
                'absent' => [$student->id],
            ])
            ->assertRedirect(route('attendance.index', ['date' => '2026-10-20']))
            ->assertSessionHasNoErrors();

        $session = AttendanceSession::query()->where('course_id', $course->id)->firstOrFail();
        $this->assertDatabaseHas('attendance_sessions', [
            'id' => $session->id,
            'term' => 'final',
        ]);
        $this->assertDatabaseHas('attendance_entries', [
            'attendance_session_id' => $session->id,
            'student_id' => $student->id,
            'is_absent' => true,
        ]);
    }

    public function test_attendance_cannot_be_changed_while_a_different_period_is_active(): void
    {
        ['teacher' => $teacher, 'course' => $course] = $this->createTeacherWithCourse('final');
        $student = $course->students()->create([
            'student_number' => 'ACTIVE-PERIOD-003',
            'first_name' => 'Period',
            'last_name' => 'Test',
        ]);
        $session = $course->attendanceSessions()->create([
            'date' => '2026-10-21',
            'term' => 'midterm',
        ]);
        AttendanceEntry::query()->create([
            'attendance_session_id' => $session->id,
            'student_id' => $student->id,
            'is_absent' => false,
        ]);

        $this->actingAs($teacher)
            ->withSession(['active_course_id' => $course->id])
            ->post(route('attendance.store'), [
                'date' => '2026-10-21',
                'absent' => [$student->id],
            ])
            ->assertSessionHasErrors([
                'period' => 'This register is saved under Midterm. Switch to that active grading period before editing it.',
            ]);

        $this->assertDatabaseHas('attendance_entries', [
            'attendance_session_id' => $session->id,
            'student_id' => $student->id,
            'is_absent' => false,
        ]);
    }

    /**
     * @return array{teacher: User, course: Course}
     */
    private function createTeacherWithCourse(string $activePeriod = 'midterm'): array
    {
        $teacher = User::factory()->create();
        $teacher->active_grading_period = $activePeriod;
        $teacher->save();

        return [
            'teacher' => $teacher,
            'course' => Course::factory()->for($teacher, 'teacher')->create(),
        ];
    }
}
