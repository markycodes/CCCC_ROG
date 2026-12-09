<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\TransactionNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_header_displays_unread_notifications_and_only_the_owner_can_open_them(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $otherAdmin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $admin->notify(new TransactionNotification(
            'course.updated',
            '<script>alert(1)</script>',
            'Course details were updated.',
            route('admin.dashboard', [], false),
        ));
        $notification = $admin->notifications()->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('notification-bell', false)
            ->assertSee('notification-badge', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);

        $this->actingAs($otherAdmin)
            ->get(route('notifications.open', $notification->id))
            ->assertNotFound();

        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'notifiable_id' => $admin->id,
            'read_at' => null,
        ]);

        $this->actingAs($admin)
            ->get(route('notifications.open', $notification->id))
            ->assertRedirect(route('admin.dashboard'));

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_course_transaction_notifies_teacher_and_program_head_but_not_unrelated_users(): void
    {
        $programHead = User::factory()->create(['role' => User::ROLE_PROGRAM_HEAD]);
        $teacher = User::factory()->create([
            'role' => User::ROLE_TEACHER,
            'program_head_id' => $programHead->id,
        ]);
        $unrelatedTeacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $teacher->courses()->create([
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'BIO 101',
            'course_title' => 'Biology',
            'section' => 'BIO 101-A',
            'credits' => 3,
        ]);

        $this->actingAs($teacher)
            ->post(route('students.store'), [
                'student_number' => 'BIO-001',
                'program' => 'BPA',
                'first_name' => 'Alex',
                'last_name' => 'Rivera',
            ])
            ->assertRedirect(route('students.index'));

        $this->assertSame(1, $teacher->notifications()->count());
        $this->assertSame(1, $programHead->notifications()->count());
        $this->assertSame(0, $unrelatedTeacher->notifications()->count());
        $this->assertSame(
            'student.created',
            $teacher->notifications()->firstOrFail()->data['event'],
        );
    }

    public function test_mark_all_read_only_updates_notifications_owned_by_the_signed_in_user(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $otherUser = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $user->notify(new TransactionNotification(
            'account.updated',
            'Account updated',
            'Your account details were updated.',
            route('admin.dashboard', [], false),
        ));
        $otherUser->notify(new TransactionNotification(
            'account.updated',
            'Account updated',
            'Your account details were updated.',
            route('admin.dashboard', [], false),
        ));
        $userNotification = $user->notifications()->firstOrFail();
        $otherNotification = $otherUser->notifications()->firstOrFail();

        $this->actingAs($user)
            ->post(route('notifications.read-all'))
            ->assertRedirect();

        $this->assertNotNull($userNotification->fresh()->read_at);
        $this->assertNull($otherNotification->fresh()->read_at);
    }

    public function test_notification_links_cannot_redirect_off_site(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $admin->notify(new TransactionNotification(
            'course.updated',
            'Course updated',
            'Course details were updated.',
            'https://example.test/untrusted',
        ));
        $notification = $admin->notifications()->firstOrFail();

        $this->actingAs($admin)
            ->get(route('notifications.open', $notification->id))
            ->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);
    }
}
