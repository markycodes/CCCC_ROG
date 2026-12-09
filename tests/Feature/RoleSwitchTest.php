<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleSwitchTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_and_program_head_can_switch_between_their_assigned_roles(): void
    {
        $account = User::factory()->create([
            'role' => User::ROLE_TEACHER,
            'additional_roles' => [User::ROLE_PROGRAM_HEAD],
        ]);

        $this->actingAs($account)
            ->get(route('home'))
            ->assertRedirect(route('dashboard'));

        $this->post(route('active-role.update'), ['role' => User::ROLE_PROGRAM_HEAD])
            ->assertRedirect(route('oversight.dashboard'));

        $this->assertSame(User::ROLE_PROGRAM_HEAD, $account->activeRole());
        $this->get(route('oversight.dashboard'))->assertOk();
        $this->get(route('dashboard'))->assertRedirect(route('oversight.dashboard'));

        $this->post(route('active-role.update'), ['role' => User::ROLE_TEACHER])
            ->assertRedirect(route('dashboard'));

        $this->assertSame(User::ROLE_TEACHER, $account->activeRole());
        $this->get(route('dashboard'))->assertRedirect(route('courses.index', ['create' => 1]));
    }

    public function test_user_cannot_switch_to_a_role_the_account_does_not_have(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);

        $this->actingAs($teacher)
            ->from(route('dashboard'))
            ->post(route('active-role.update'), ['role' => User::ROLE_DEAN])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHasErrors('role');

        $this->assertSame(User::ROLE_TEACHER, $teacher->activeRole());
        $this->get(route('approvals.index'))->assertForbidden();
    }
}
