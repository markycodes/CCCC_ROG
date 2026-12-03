<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_shows_school_wide_metrics_and_records(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $teacher = $this->createTeacher('Teacher One', 'teacher-one@example.test');
        $course = $teacher->courses()->firstOrFail();
        $course->students()->create([
            'student_number' => 'STUDENT-001',
            'first_name' => 'Alex',
            'last_name' => 'Student',
            'status' => 'active',
        ]);
        $course->assessments()->create([
            'term' => 'Midterm',
            'category' => 'Written Works',
            'title' => 'Quiz 1',
            'max_score' => 20,
            'position' => 1,
        ]);
        $course->attendanceSessions()->create([
            'date' => '2026-12-01',
            'term' => 'Midterm',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('A school-wide snapshot')
            ->assertSee($teacher->email)
            ->assertViewHas('teacherCount', 1)
            ->assertViewHas('courseCount', 1)
            ->assertViewHas('activeStudentCount', 1)
            ->assertViewHas('assessmentCount', 1)
            ->assertViewHas('attendanceSessionCount', 1);
    }

    public function test_program_head_dashboard_only_includes_assigned_teacher_data(): void
    {
        $programHead = User::factory()->create(['role' => User::ROLE_PROGRAM_HEAD]);
        $otherProgramHead = User::factory()->create(['role' => User::ROLE_PROGRAM_HEAD]);
        $assignedTeacher = $this->createTeacher('Assigned Teacher', 'assigned@example.test', $programHead);
        $otherTeacher = $this->createTeacher('Other Teacher', 'other@example.test', $otherProgramHead);

        $this->actingAs($programHead)
            ->get(route('oversight.dashboard'))
            ->assertOk()
            ->assertSee($assignedTeacher->email)
            ->assertDontSee($otherTeacher->email)
            ->assertViewHas('teacherCount', 1)
            ->assertViewHas('courseCount', 1);
    }

    public function test_registrar_dashboard_includes_all_teacher_records(): void
    {
        $registrar = User::factory()->create(['role' => User::ROLE_REGISTRAR]);
        $firstTeacher = $this->createTeacher('First Teacher', 'first@example.test');
        $secondTeacher = $this->createTeacher('Second Teacher', 'second@example.test');

        $this->actingAs($registrar)
            ->get(route('oversight.dashboard'))
            ->assertOk()
            ->assertSee($firstTeacher->email)
            ->assertSee($secondTeacher->email)
            ->assertViewHas('teacherCount', 2)
            ->assertViewHas('courseCount', 2);
    }

    public function test_dashboard_search_filters_teacher_records(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $match = $this->createTeacher('Search Match', 'match@example.test');
        $other = $this->createTeacher('Other Teacher', 'other@example.test');

        $this->actingAs($admin)
            ->get(route('admin.dashboard', ['q' => 'match@example.test']))
            ->assertOk()
            ->assertSee($match->email)
            ->assertDontSee($other->email)
            ->assertViewHas('teacherCount', 2);
    }

    public function test_dashboard_search_does_not_render_untrusted_names_as_html(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $teacher = $this->createTeacher('<script>alert(1)</script>', 'safe-email@example.test');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee($teacher->name)
            ->assertDontSee($teacher->name, false);
    }

    public function test_dashboard_routes_require_the_matching_account_role(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);

        $this->actingAs($teacher)
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('oversight.dashboard'))
            ->assertForbidden();
    }

    private function createTeacher(string $name, string $email, ?User $programHead = null): User
    {
        $teacher = User::factory()->create([
            'name' => $name,
            'email' => $email,
            'role' => User::ROLE_TEACHER,
            'program_head_id' => $programHead?->id,
        ]);

        $teacher->courses()->create([
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'COURSE-'.$teacher->id,
            'course_title' => 'Test course',
            'section' => 'SECTION-'.$teacher->id,
            'credits' => 3,
        ]);

        return $teacher;
    }
}
