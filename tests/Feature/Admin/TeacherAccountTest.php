<?php

namespace Tests\Feature\Admin;

use App\Models\ActivityLog;
use App\Models\AttendanceEntry;
use App\Models\Course;
use App\Models\User;
use Database\Seeders\GradebookSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeacherAccountTest extends TestCase
{
    use RefreshDatabase;

    private function signInAsAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->role = 'admin';
        $admin->save();
        $this->actingAs($admin);

        return $admin;
    }

    public function test_admin_can_create_a_teacher_account_and_assign_the_imported_class(): void
    {
        $this->seed(GradebookSeeder::class);
        $admin = $this->signInAsAdmin();
        $course = Course::whereNull('teacher_id')->firstOrFail();

        $response = $this->post(route('admin.teachers.store'), [
            'role' => 'teacher',
            'name' => 'Dario Abrenica',
            'email' => 'dario@example.test',
            'password' => 'Secure-Teacher-Password-27',
            'password_confirmation' => 'Secure-Teacher-Password-27',
            'existing_course_id' => $course->id,
        ]);

        $teacher = User::where('email', 'dario@example.test')->firstOrFail();

        $response->assertRedirect(route('admin.teachers.show', $teacher));
        $this->assertSame('teacher', $teacher->role);
        $this->assertSame($teacher->id, $course->fresh()->teacher_id);
        $this->assertSame(42, $course->students()->count());
        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => $admin->id,
            'category' => ActivityLog::CATEGORY_PROFILE,
            'event' => 'account.created',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => $admin->id,
            'category' => ActivityLog::CATEGORY_RECORDS,
            'event' => 'course.assigned',
        ]);
        $activityDescriptions = ActivityLog::query()->pluck('description')->implode(' ');
        $this->assertStringNotContainsString('dario@example.test', $activityDescriptions);
        $this->assertStringNotContainsString('Secure-Teacher-Password-27', $activityDescriptions);
    }

    public function test_admin_can_create_a_teacher_account_with_a_new_course(): void
    {
        $this->signInAsAdmin();

        $response = $this->post(route('admin.teachers.store'), [
            'role' => 'teacher',
            'name' => 'Taylor Rivera',
            'email' => 'taylor@example.test',
            'password' => 'Secure-Teacher-Password-27',
            'password_confirmation' => 'Secure-Teacher-Password-27',
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'HIST 101',
            'course_title' => 'World History',
            'section' => 'HIST 101-A',
            'schedule' => 'MWF · 9:00 AM',
            'credits' => 3,
            'room' => '201',
            'department' => 'Arts',
        ]);

        $teacher = User::where('email', 'taylor@example.test')->firstOrFail();

        $response->assertRedirect(route('admin.teachers.show', $teacher));
        $this->assertSame('teacher', $teacher->role);
        $this->assertSame('HIST 101-A', $teacher->courses()->firstOrFail()->section);
        $this->assertNull($teacher->program_head_id);
        $this->assertDatabaseCount('students', 0);
    }

    public function test_teacher_account_modal_reopens_after_validation_errors(): void
    {
        $this->signInAsAdmin();

        $this->get(route('admin.teachers.index'))
            ->assertOk()
            ->assertDontSee('data-workflow-tour', false)
            ->assertDontSee('data-page-tour-replay', false)
            ->assertSee('data-open-modal="create-teacher-account"', false)
            ->assertSee('id="create-teacher-account"', false)
            ->assertSee('name="roles[]"', false)
            ->assertSee('Program head');

        $modalUrl = route('admin.teachers.index', ['create' => 1]);
        $this->get($modalUrl)
            ->assertOk()
            ->assertSee('data-auto-open', false);

        $this->from($modalUrl)
            ->followingRedirects()
            ->post(route('admin.teachers.store'), [])
            ->assertOk()
            ->assertSee('data-auto-open', false)
            ->assertSee('The name field is required.');
    }

    public function test_teacher_create_route_opens_the_creation_modal_on_the_directory(): void
    {
        $this->signInAsAdmin();
        $modalUrl = route('admin.teachers.index', ['create' => 1]);

        $this->get(route('admin.teachers.create'))
            ->assertRedirect($modalUrl);

        $this->get($modalUrl)
            ->assertOk()
            ->assertSee('data-auto-open', false)
            ->assertSee('Create an account');
    }

    public function test_admin_can_search_the_teacher_directory_by_course(): void
    {
        $teacher = User::factory()->create([
            'name' => 'Ada Santos',
            'email' => 'ada@example.test',
            'role' => 'teacher',
        ]);
        $teacher->courses()->create([
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'ENTREP 102',
            'course_title' => 'Entrepreneurship',
            'section' => 'ENTREP 102-A',
            'credits' => 3,
        ]);
        User::factory()->create([
            'name' => 'Jordan Rivera',
            'email' => 'jordan@example.test',
            'role' => 'teacher',
        ]);
        $this->signInAsAdmin();

        $this->get(route('admin.teachers.index', ['q' => 'ENTREP 102']))
            ->assertOk()
            ->assertSee('Ada Santos')
            ->assertDontSee('Jordan Rivera');
    }

    public function test_admin_can_create_program_head_and_registrar_accounts(): void
    {
        $this->signInAsAdmin();
        $password = 'Secure-Role-Password-27';

        foreach ([
            ['role' => 'program_head', 'name' => 'Pat Morgan', 'email' => 'pat.programhead@example.test'],
            ['role' => 'registrar', 'name' => 'Riley Cruz', 'email' => 'riley.registrar@example.test'],
            ['role' => 'dean', 'name' => 'Drew Lee', 'email' => 'drew.dean@example.test'],
            ['role' => 'mis', 'name' => 'Morgan Chen', 'email' => 'morgan.mis@example.test'],
        ] as $account) {
            $this->post(route('admin.teachers.store'), [
                ...$account,
                'password' => $password,
                'password_confirmation' => $password,
            ])->assertRedirect(route('admin.teachers.index'));

            $this->assertDatabaseHas('users', [
                'email' => $account['email'],
                'role' => $account['role'],
            ]);
        }
    }

    public function test_admin_can_create_a_teacher_and_program_head_dual_role_account(): void
    {
        $admin = $this->signInAsAdmin();

        $this->post(route('admin.teachers.store'), [
            'roles' => [User::ROLE_TEACHER, User::ROLE_PROGRAM_HEAD],
            'name' => 'Jamie Morgan',
            'email' => 'jamie.dual@example.test',
            'password' => 'Secure-Dual-Role-Password-27',
            'password_confirmation' => 'Secure-Dual-Role-Password-27',
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'BIO 101',
            'course_title' => 'Biology',
            'section' => 'BIO 101-A',
            'credits' => 3,
        ])->assertRedirect();

        $account = User::where('email', 'jamie.dual@example.test')->firstOrFail();

        $this->assertSame(User::ROLE_TEACHER, $account->role);
        $this->assertSame([User::ROLE_TEACHER, User::ROLE_PROGRAM_HEAD], $account->assignedRoles());
        $this->assertSame($account->id, $account->courses()->firstOrFail()->teacher_id);
        $this->assertContains('account.created', $admin->notifications()->get()->pluck('data.event')->all());
        $this->assertSame('account.created', $account->notifications()->firstOrFail()->data['event']);
    }

    public function test_admin_cannot_create_an_unapproved_role_combination(): void
    {
        $this->signInAsAdmin();

        $this->from(route('admin.teachers.index', ['create' => 1]))
            ->post(route('admin.teachers.store'), [
                'roles' => [User::ROLE_TEACHER, User::ROLE_DEAN],
                'name' => 'Invalid Combination',
                'email' => 'invalid.roles@example.test',
                'password' => 'Secure-Role-Password-27',
                'password_confirmation' => 'Secure-Role-Password-27',
                'semester' => '1st Semester',
                'academic_year' => '2026-2027',
                'course_code' => 'BIO 101',
                'course_title' => 'Biology',
                'section' => 'BIO 101-A',
                'credits' => 3,
            ])
            ->assertRedirect(route('admin.teachers.index', ['create' => 1]))
            ->assertSessionHasErrors('roles');

        $this->assertDatabaseMissing('users', ['email' => 'invalid.roles@example.test']);
    }

    public function test_admin_can_assign_an_existing_program_head_when_creating_a_teacher(): void
    {
        $programHead = User::factory()->create(['role' => 'program_head']);
        $this->signInAsAdmin();

        $this->post(route('admin.teachers.store'), [
            'role' => 'teacher',
            'name' => 'Alex Santos',
            'email' => 'alex.teacher@example.test',
            'password' => 'Secure-Teacher-Password-27',
            'password_confirmation' => 'Secure-Teacher-Password-27',
            'program_head_id' => $programHead->id,
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'ENTREP 102',
            'course_title' => 'Entrepreneurship',
            'section' => 'ENTREP 102-A',
            'credits' => 3,
        ])->assertRedirect();

        $this->assertDatabaseHas('users', [
            'email' => 'alex.teacher@example.test',
            'role' => 'teacher',
            'program_head_id' => $programHead->id,
        ]);
    }

    public function test_admin_can_assign_and_clear_a_program_head_for_an_existing_teacher(): void
    {
        $programHead = User::factory()->create(['role' => User::ROLE_PROGRAM_HEAD]);
        $teacher = User::factory()->create([
            'role' => User::ROLE_TEACHER,
            'program_head_id' => null,
        ]);
        $this->signInAsAdmin();

        $this->patch(route('admin.teachers.program-head.update', $teacher), [
            'program_head_id' => $programHead->id,
        ])->assertRedirect(route('admin.teachers.show', $teacher));

        $this->assertSame($programHead->id, $teacher->fresh()->program_head_id);

        $this->patch(route('admin.teachers.program-head.update', $teacher), [
            'program_head_id' => '',
        ])->assertRedirect(route('admin.teachers.show', $teacher));

        $this->assertNull($teacher->fresh()->program_head_id);
    }

    public function test_admin_cannot_assign_a_non_program_head_to_an_existing_teacher(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $notProgramHead = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $this->signInAsAdmin();

        $this->patch(route('admin.teachers.program-head.update', $teacher), [
            'program_head_id' => $notProgramHead->id,
        ])
            ->assertRedirect(route('admin.teachers.show', ['teacher' => $teacher, 'modal' => 'program-head']))
            ->assertSessionHasErrorsIn('programHead', 'program_head_id');

        $this->assertNull($teacher->fresh()->program_head_id);
    }

    public function test_admin_can_add_a_course_to_an_existing_teacher(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $this->signInAsAdmin();

        $response = $this->post(route('admin.teachers.courses.store', $teacher), [
            'semester' => '2nd Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'HIST 101',
            'course_title' => 'World History',
            'section' => 'HIST 101-A',
            'schedule' => 'MWF · 9:00 AM',
            'credits' => 3,
            'room' => '201',
            'department' => 'Arts',
        ]);

        $course = $teacher->courses()->firstOrFail();
        $response->assertRedirect(route('admin.teachers.show', [
            'teacher' => $teacher,
            'course' => $course->id,
        ]));
        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'teacher_id' => $teacher->id,
            'course_code' => 'HIST 101',
            'section' => 'HIST 101-A',
        ]);
    }

    public function test_duplicate_course_is_rejected_and_reopens_the_add_course_modal(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $course = $teacher->courses()->create([
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'HIST 101',
            'course_title' => 'World History',
            'section' => 'HIST 101-A',
            'credits' => 3,
        ]);
        $this->signInAsAdmin();

        $this->post(route('admin.teachers.courses.store', [
            'teacher' => $teacher,
            'course' => $course->id,
        ]), [
            'semester' => '2nd Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'HIST 101',
            'course_title' => 'World History II',
            'section' => 'HIST 101-A',
            'credits' => 3,
        ])
            ->assertRedirect(route('admin.teachers.show', [
                'teacher' => $teacher,
                'course' => $course->id,
                'modal' => 'course',
            ]))
            ->assertSessionHasErrorsIn('course', 'course_code');

        $this->get(route('admin.teachers.show', [
            'teacher' => $teacher,
            'course' => $course->id,
            'modal' => 'course',
        ]))
            ->assertOk()
            ->assertSee('data-auto-open', false);
        $this->assertSame(1, $teacher->courses()->count());
    }

    public function test_admin_cannot_assign_a_teacher_as_a_program_head(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $this->signInAsAdmin();

        $this->from(route('admin.teachers.index', ['create' => 1]))
            ->post(route('admin.teachers.store'), [
                'role' => 'teacher',
                'name' => 'Casey Jones',
                'email' => 'casey.teacher@example.test',
                'password' => 'Secure-Teacher-Password-27',
                'password_confirmation' => 'Secure-Teacher-Password-27',
                'program_head_id' => $teacher->id,
                'semester' => '1st Semester',
                'academic_year' => '2026-2027',
                'course_code' => 'ENTREP 102',
                'course_title' => 'Entrepreneurship',
                'section' => 'ENTREP 102-A',
                'credits' => 3,
            ])
            ->assertRedirect(route('admin.teachers.index', ['create' => 1]))
            ->assertSessionHasErrors('program_head_id');

        $this->assertDatabaseMissing('users', ['email' => 'casey.teacher@example.test']);
    }

    public function test_admin_cannot_create_another_admin_through_the_account_form(): void
    {
        $this->signInAsAdmin();

        $this->from(route('admin.teachers.index', ['create' => 1]))
            ->post(route('admin.teachers.store'), [
                'role' => 'admin',
                'name' => 'Extra administrator',
                'email' => 'extra.admin@example.test',
                'password' => 'Secure-Admin-Password-27',
                'password_confirmation' => 'Secure-Admin-Password-27',
            ])
            ->assertRedirect(route('admin.teachers.index', ['create' => 1]))
            ->assertSessionHasErrors('roles.0');

        $this->assertDatabaseMissing('users', ['email' => 'extra.admin@example.test']);
    }

    public function test_admin_can_review_teacher_roster_attendance_and_assessments(): void
    {
        $this->seed(GradebookSeeder::class);
        $course = Course::whereNull('teacher_id')->firstOrFail();
        $teacher = User::factory()->create();
        $course->teacher()->associate($teacher);
        $course->save();

        $session = $course->attendanceSessions()->create(['date' => '2026-12-01']);
        $student = $course->students()->firstOrFail();
        AttendanceEntry::create([
            'attendance_session_id' => $session->id,
            'student_id' => $student->id,
            'is_absent' => true,
        ]);

        $this->signInAsAdmin();

        $this->get(route('admin.teachers.index'))
            ->assertOk()
            ->assertSee($teacher->name)
            ->assertSee('GED 1009');

        $this->get(route('admin.teachers.show', $teacher))
            ->assertOk()
            ->assertDontSee('data-workflow-tour', false)
            ->assertSee($student->student_number)
            ->assertSee('Attendance history')
            ->assertSee('Class assessments')
            ->assertSee('Assign program head')
            ->assertSee('Add class/course')
            ->assertSee('Read only');

        $this->assertDatabaseHas('attendance_entries', [
            'attendance_session_id' => $session->id,
            'student_id' => $student->id,
            'is_absent' => true,
        ]);
    }

    public function test_admin_can_open_blank_workbook_sheets(): void
    {
        $this->signInAsAdmin();

        $this->get(route('admin.workbook.index'))
            ->assertOk()
            ->assertDontSee('data-workflow-tour', false)
            ->assertSee('Student Names')
            ->assertSee('ROG FINAL Grade');

        $this->get(route('admin.workbook.show', 'rog-final-grade'))
            ->assertOk()
            ->assertDontSee('data-workflow-tour', false)
            ->assertSee('Grade conversion scale')
            ->assertSee('No saved records yet for this course.');
    }

    public function test_admin_does_not_receive_tutorials(): void
    {
        $this->signInAsAdmin();

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('data-workflow-tour', false)
            ->assertDontSee('data-tour-replay', false)
            ->assertDontSee('data-page-tour-replay', false);
    }

    public function test_admin_can_review_a_teachers_saved_workbook_data(): void
    {
        $this->seed(GradebookSeeder::class);
        $course = Course::whereNull('teacher_id')->firstOrFail();
        $teacher = User::factory()->create();
        $course->teacher()->associate($teacher);
        $course->save();
        $this->signInAsAdmin();

        $this->get(route('admin.workbook.index', ['course' => $course->id]))
            ->assertOk()
            ->assertSee('Review saved workbook data')
            ->assertSee('ACADEMIC YEAR')
            ->assertSee('TEACHER COURSE')
            ->assertSee('FROM DATE')
            ->assertSee('TO DATE');

        $this->get(route('admin.workbook.show', [
            'sheet' => 'student-names',
            'course' => $course->id,
        ]))
            ->assertOk()
            ->assertSee('DEMO-0001')
            ->assertSee($teacher->name);

        $this->get(route('admin.workbook.show', [
            'sheet' => 'student-names',
            'course' => $course->id + 999,
        ]))->assertNotFound();
    }

    public function test_admin_routes_reject_teacher_role(): void
    {
        $teacher = User::factory()->create();

        $this->actingAs($teacher)
            ->get(route('admin.teachers.index'))
            ->assertForbidden();
    }

    public function test_teacher_routes_reject_admin_role(): void
    {
        $admin = User::factory()->create();
        $admin->role = 'admin';
        $admin->save();

        $this->actingAs($admin)
            ->get(route('students.index'))
            ->assertForbidden();

        $this->get(route('dashboard'))
            ->assertRedirect(route('admin.dashboard'));
    }
}
