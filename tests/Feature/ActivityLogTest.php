<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_all_activity_while_other_oversight_roles_only_see_grade_and_profile_activity(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->createActivity($admin, ActivityLog::CATEGORY_RECORDS, 'course.updated', 'Course details updated.');
        $this->createActivity($admin, ActivityLog::CATEGORY_GRADES, 'scores.saved', 'Assessment scores saved.');
        $this->createActivity($admin, ActivityLog::CATEGORY_PROFILE, 'account.profile_updated', 'Email field changed.');

        $this->actingAs($admin)
            ->get(route('activity.index'))
            ->assertOk()
            ->assertSee('Course details updated.')
            ->assertSee('Assessment scores saved.')
            ->assertSee('Email field changed.');

        foreach ([User::ROLE_REGISTRAR, User::ROLE_DEAN, User::ROLE_MIS] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get(route('activity.index'))
                ->assertOk()
                ->assertSee('Assessment scores saved.')
                ->assertSee('Email field changed.')
                ->assertDontSee('Course details updated.')
                ->assertSee(route('activity.index'));
        }

        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);

        $this->actingAs($teacher)
            ->get(route('activity.index'))
            ->assertForbidden();
    }

    public function test_grade_and_profile_changes_are_logged_without_sensitive_field_values(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $course = $teacher->courses()->create([
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'BIO 101',
            'course_title' => 'Biology',
            'section' => 'BIO 101-A',
            'credits' => 3,
        ]);
        $student = $course->students()->create([
            'student_number' => 'BIO-001',
            'first_name' => 'Alex',
            'last_name' => 'Rivera',
        ]);
        $assessment = $course->assessments()->create([
            'term' => 'midterm',
            'category' => 'written',
            'title' => 'Quiz 1',
            'max_score' => 20,
            'position' => 1,
        ]);

        $this->actingAs($teacher)
            ->post(route('assessments.scores', $assessment), [
                'scores' => [$student->id => 17],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => $teacher->id,
            'category' => ActivityLog::CATEGORY_GRADES,
            'event' => 'scores.saved',
        ]);
        $scoreActivity = ActivityLog::query()->where('event', 'scores.saved')->firstOrFail();
        $this->assertSame(['Alex Rivera'], $scoreActivity->student_names);

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)
            ->get(route('activity.index', ['q' => 'Alex Rivera']))
            ->assertOk()
            ->assertSee('Student: Alex Rivera');

        $newEmail = 'updated-teacher@example.test';
        $newPassword = 'New-Secret-Password-321';

        $this->actingAs($teacher)
            ->from(route('profile.edit'))
            ->patch(route('profile.update'), [
                'name' => $teacher->name,
                'email' => $newEmail,
                'password' => $newPassword,
                'password_confirmation' => $newPassword,
            ])
            ->assertRedirect(route('profile.edit'));

        $profileActivity = ActivityLog::query()
            ->where('actor_id', $teacher->id)
            ->where('event', 'account.profile_updated')
            ->firstOrFail();

        $this->assertStringContainsString('email, password changed', $profileActivity->description);
        $this->assertStringNotContainsString($newEmail, $profileActivity->description);
        $this->assertStringNotContainsString($newPassword, $profileActivity->description);
    }

    public function test_activity_log_search_matches_actor_event_and_description(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $teacher = User::factory()->create([
            'name' => 'Morgan Teacher',
            'role' => User::ROLE_TEACHER,
        ]);
        $this->createActivity($teacher, ActivityLog::CATEGORY_GRADES, 'scores.saved', 'Saved Biology quiz scores.');
        $this->createActivity($admin, ActivityLog::CATEGORY_RECORDS, 'course.updated', 'Updated History course.');

        $this->actingAs($admin)
            ->get(route('activity.index', ['q' => 'Morgan']))
            ->assertOk()
            ->assertSee('data-server-table', false)
            ->assertSee('Morgan Teacher')
            ->assertDontSee('Updated History course.')
            ->assertSee('value="Morgan"', false);

        $this->get(route('activity.index', ['q' => 'course.updated']))
            ->assertOk()
            ->assertSee('Updated History course.')
            ->assertDontSee('Saved Biology quiz scores.');
    }

    public function test_roster_and_attendance_activity_records_student_names(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $course = $teacher->courses()->create([
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'BIO 101',
            'course_title' => 'Biology',
            'section' => 'BIO 101-A',
            'credits' => 3,
        ]);

        $this->actingAs($teacher)
            ->post(route('students.store'), [
                'student_number' => 'BIO-002',
                'program' => 'BPA',
                'first_name' => 'Jamie',
                'last_name' => 'Lee',
            ])
            ->assertRedirect(route('students.index'));

        $student = $course->students()->firstOrFail();
        $studentActivity = ActivityLog::query()->where('event', 'student.created')->firstOrFail();
        $this->assertSame([$student->fullName()], $studentActivity->student_names);

        $this->post(route('attendance.store'), [
            'date' => '2026-12-01',
            'term' => 'midterm',
            'absent' => [$student->id],
        ])->assertRedirect(route('attendance.index', ['date' => '2026-12-01', 'term' => 'midterm']));

        $attendanceActivity = ActivityLog::query()->where('event', 'attendance.saved')->firstOrFail();
        $this->assertSame([$student->fullName()], $attendanceActivity->student_names);
    }

    private function createActivity(User $actor, string $category, string $event, string $description): ActivityLog
    {
        return ActivityLog::query()->create([
            'actor_id' => $actor->id,
            'actor_name' => $actor->name,
            'actor_role' => $actor->activeRole(),
            'category' => $category,
            'event' => $event,
            'description' => $description,
            'student_names' => null,
        ]);
    }
}
