<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\StudentScore;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_manta_assistant_answers_from_the_active_teacher_course(): void
    {
        config(['services.openai.api_key' => null]);
        $teacher = $this->createTeacher('Manta Teacher', 'manta.teacher@example.test');
        $course = $teacher->courses()->firstOrFail();
        $course->students()->create([
            'student_number' => 'MANTA-001',
            'first_name' => 'Alex',
            'last_name' => 'Student',
            'status' => 'active',
        ]);

        $this->actingAs($teacher)
            ->withSession(['active_course_id' => $course->id])
            ->postJson(route('manta.ask'), [
                'question' => 'What is happening in my class?',
            ])
            ->assertOk()
            ->assertJsonStructure(['answer', 'suggestions']);
    }

    public function test_manta_requires_authentication(): void
    {
        $this->postJson(route('manta.ask'), ['question' => 'hello'])
            ->assertUnauthorized();
    }

    #[DataProvider('mantaRoles')]
    public function test_every_role_can_start_a_manta_conversation(string $role): void
    {
        config(['services.openai.api_key' => null]);
        $user = User::factory()->create(['role' => $role]);
        $firstName = explode(' ', $user->name)[0];

        $this->actingAs($user)
            ->postJson(route('manta.ask'), ['question' => 'hello'])
            ->assertOk()
            ->assertJsonPath(
                'answer',
                "Hi {$firstName}! I'm Manta. We can chat, or I can help with your {$user->roleLabel($role)} workspace."
            );
    }

    public static function mantaRoles(): array
    {
        return [
            'administrator' => [User::ROLE_ADMIN],
            'teacher' => [User::ROLE_TEACHER],
            'program head' => [User::ROLE_PROGRAM_HEAD],
            'registrar' => [User::ROLE_REGISTRAR],
            'dean' => [User::ROLE_DEAN],
            'MIS' => [User::ROLE_MIS],
        ];
    }

    public function test_manta_only_summarizes_program_head_assigned_teachers(): void
    {
        $programHead = User::factory()->create(['role' => User::ROLE_PROGRAM_HEAD]);
        $otherProgramHead = User::factory()->create(['role' => User::ROLE_PROGRAM_HEAD]);
        $this->createTeacher('Assigned Teacher', 'assigned-manta@example.test', $programHead);
        $this->createTeacher('Other Teacher', 'other-manta@example.test', $otherProgramHead);

        $response = $this->actingAs($programHead)
            ->postJson(route('manta.ask'), ['question' => 'Give me an overview of my program']);

        $response->assertOk();
        $this->assertStringContainsString('1 assigned teacher(s)', $response->json('answer'));
        $this->assertStringContainsString('1 course(s)', $response->json('answer'));
    }

    public function test_admin_manta_summary_uses_school_wide_account_data(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $firstTeacher = $this->createTeacher('First Manta Teacher', 'first-manta@example.test');
        $secondTeacher = $this->createTeacher('Second Manta Teacher', 'second-manta@example.test');
        $firstTeacher->courses()->firstOrFail()->students()->create([
            'student_number' => 'MANTA-ADMIN-001',
            'first_name' => 'Jordan',
            'last_name' => 'Learner',
            'status' => 'active',
        ]);

        $response = $this->actingAs($admin)
            ->postJson(route('manta.ask'), ['question' => 'Give me a school overview']);

        $response->assertOk();
        $this->assertStringContainsString('2 teacher(s)', $response->json('answer'));
        $this->assertStringContainsString('2 course(s)', $response->json('answer'));
        $this->assertStringContainsString('1 student(s) (1 active)', $response->json('answer'));
    }

    public function test_teacher_dashboard_renders_the_shared_manta_chat(): void
    {
        $teacher = $this->createTeacher('Manta Teacher', 'manta-dashboard@example.test');
        $course = $teacher->courses()->firstOrFail();

        $this->actingAs($teacher)
            ->withSession(['active_course_id' => $course->id])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Workspace')
            ->assertSee('Assessments')
            ->assertSee('Tools')
            ->assertSee('class="search-form topbar-quick-search-form"', false)
            ->assertSee('action="'.route('students.index').'"', false)
            ->assertSee('<details class="sidebar-group" open>', false)
            ->assertSee('class="welcome-manta"', false)
            ->assertSee('id="manta-assistant-sheet"', false)
            ->assertSee('data-manta-form', false);
    }

    public function test_teacher_dashboard_distributes_only_entered_active_student_grades(): void
    {
        $teacher = $this->createTeacher('Snapshot Teacher', 'snapshot@example.test');
        $course = $teacher->courses()->firstOrFail();
        $topStudent = $course->students()->create([
            'student_number' => 'SNAPSHOT-001',
            'first_name' => 'Avery',
            'last_name' => 'Student',
            'status' => 'active',
        ]);
        $lowStudent = $course->students()->create([
            'student_number' => 'SNAPSHOT-002',
            'first_name' => 'Blair',
            'last_name' => 'Student',
            'status' => 'active',
        ]);
        $course->students()->create([
            'student_number' => 'SNAPSHOT-003',
            'first_name' => 'Casey',
            'last_name' => 'Student',
            'status' => 'active',
        ]);

        $assessments = collect([
            ['term' => 'midterm', 'category' => 'written'],
            ['term' => 'midterm', 'category' => 'performance'],
            ['term' => 'midterm', 'category' => 'major'],
            ['term' => 'final', 'category' => 'written'],
            ['term' => 'final', 'category' => 'performance'],
            ['term' => 'final', 'category' => 'major'],
            ['term' => 'final', 'category' => 'final_output'],
        ])->map(fn (array $attributes, int $index): Assessment => $course->assessments()->create([
            ...$attributes,
            'title' => 'Snapshot assessment '.($index + 1),
            'max_score' => 100,
            'position' => $index + 1,
        ]));

        foreach ($assessments as $assessment) {
            StudentScore::query()->create([
                'student_id' => $topStudent->id,
                'assessment_id' => $assessment->id,
                'score' => 100,
            ]);
            StudentScore::query()->create([
                'student_id' => $lowStudent->id,
                'assessment_id' => $assessment->id,
                'score' => 0,
            ]);
        }

        $this->actingAs($teacher)
            ->withSession(['active_course_id' => $course->id])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('GRADE SNAPSHOT')
            ->assertSee('Class performance')
            ->assertSee('Final grade distribution across 3 active students.')
            ->assertSee('View grade report')
            ->assertSee(route('grades.index'), false)
            ->assertSee('class="grade-area-chart"', false)
            ->assertSee('Final grade distribution chart')
            ->assertSee('Share of graded students')
            ->assertSee('aria-label="A range: 1 student, 50.0%"', false)
            ->assertSee('Hover or focus a point for details')
            ->assertSee('50.0%')
            ->assertSee('1 active student has no entered scores')
            ->assertSee('aria-label="Grade band details"', false)
            ->assertViewHas('gradedActiveCount', 2)
            ->assertViewHas('ungradedActiveCount', 1)
            ->assertViewHas('averageFinal', 75.0)
            ->assertViewHas('gradeChart', function (array $gradeChart): bool {
                return count($gradeChart['points']) === 4
                    && round($gradeChart['points'][0]['percent'], 1) === 50.0
                    && str_starts_with($gradeChart['linePath'], 'M ')
                    && str_ends_with($gradeChart['areaPath'], ' Z');
            })
            ->assertViewHas('distribution', function ($distribution): bool {
                return $distribution->pluck('count')->all() === [1, 0, 0, 1]
                    && round($distribution->first()['percent'], 1) === 50.0
                    && round($distribution->last()['percent'], 1) === 50.0;
            });
    }

    public function test_teacher_dashboard_shows_an_empty_average_when_no_active_students_have_scores(): void
    {
        $teacher = $this->createTeacher('Empty Snapshot Teacher', 'empty-snapshot@example.test');
        $course = $teacher->courses()->firstOrFail();
        $course->students()->create([
            'student_number' => 'SNAPSHOT-EMPTY-001',
            'first_name' => 'No',
            'last_name' => 'Scores',
            'status' => 'active',
        ]);

        $this->actingAs($teacher)
            ->withSession(['active_course_id' => $course->id])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Average final grade')
            ->assertSee('1 active student has no entered scores')
            ->assertViewHas('averageFinal', null)
            ->assertViewHas('distribution', function ($distribution): bool {
                return $distribution->pluck('count')->all() === [0, 0, 0, 0]
                    && $distribution->pluck('percent')->every(fn (float $percent): bool => $percent === 0.0);
            });
    }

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
            ->assertDontSee('class="registrar-dashboard"', false)
            ->assertSee('<summary class="sidebar-group-label">Workspace</summary>', false)
            ->assertSee('<summary class="sidebar-group-label">Tools</summary>', false)
            ->assertSee('action="'.route('admin.teachers.index').'"', false)
            ->assertSee('A school-wide snapshot')
            ->assertSee($teacher->email)
            ->assertSee('id="manta-assistant-sheet"', false)
            ->assertSee('data-manta-form', false)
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
            ->assertSee('<summary class="sidebar-group-label">Workspace</summary>', false)
            ->assertSee('<summary class="sidebar-group-label">Tools</summary>', false)
            ->assertSee('action="'.route('oversight.dashboard').'"', false)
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
            ->assertSee('class="registrar-dashboard"', false)
            ->assertSee('action="'.route('registrar.checklist.index').'"', false)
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
