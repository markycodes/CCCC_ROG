<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilePhotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_authenticated_roles_can_open_the_profile_and_account_menu(): void
    {
        $roles = [
            User::ROLE_ADMIN,
            User::ROLE_TEACHER,
            User::ROLE_PROGRAM_HEAD,
            User::ROLE_REGISTRAR,
            User::ROLE_DEAN,
            User::ROLE_MIS,
        ];

        foreach ($roles as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get(route('profile.edit'))
                ->assertOk()
                ->assertSee('data-profile-menu-toggle', false)
                ->assertSee('title="Open account menu"', false)
                ->assertSee('profile-menu-name', false)
                ->assertSee(route('logout'), false)
                ->assertSee('My account');
        }
    }

    public function test_user_can_upload_a_profile_photo_and_old_photo_is_removed(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $oldPhotoPath = 'profile-photos/old-photo.jpg';
        Storage::disk('public')->put($oldPhotoPath, 'old photo');
        $user->forceFill(['profile_photo_path' => $oldPhotoPath])->save();
        $photo = UploadedFile::fake()->createWithContent(
            'avatar.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC'),
        );

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => $photo,
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('success', 'Your account details were updated.');

        $savedPhotoPath = $user->fresh()->profile_photo_path;
        $this->assertIsString($savedPhotoPath);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'profile_photo_path' => $savedPhotoPath,
        ]);
        Storage::disk('public')->assertExists($savedPhotoPath);
        Storage::disk('public')->assertMissing($oldPhotoPath);

        $activity = ActivityLog::query()->where('actor_id', $user->id)->sole();
        $this->assertSame(
            'Updated profile for '.$user->name.' (profile picture changed).',
            $activity->description,
        );

        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee(Storage::disk('public')->url($savedPhotoPath), false);
    }

    public function test_non_image_profile_photo_is_rejected_without_changing_the_account(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => UploadedFile::fake()->createWithContent('avatar.svg', '<svg></svg>'),
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors('avatar');

        $this->assertNull($user->fresh()->profile_photo_path);
        Storage::disk('public')->assertEmpty();
    }
}
