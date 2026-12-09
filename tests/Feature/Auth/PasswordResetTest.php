<?php

namespace Tests\Feature\Auth;

use App\Exceptions\PasswordResetMailException;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\PhpMailerPasswordResetSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Mockery;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private const GENERIC_STATUS = 'If an account exists for that email address, a reset link will be sent when eligible. If you requested one recently, wait at least one minute before trying again.';

    public function test_login_links_to_the_forgot_password_form(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('password.request'));

        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Forgot your password?')
            ->assertSee(route('password.email'));
    }

    public function test_existing_user_receives_a_reset_link_through_the_phpmailer_sender(): void
    {
        $user = User::factory()->create();
        $sender = Mockery::mock(PhpMailerPasswordResetSender::class);
        $sender->shouldReceive('send')
            ->once()
            ->withArgs(fn (User $notifiable, string $token): bool => $notifiable->is($user) && $token !== '');
        $this->app->instance(PhpMailerPasswordResetSender::class, $sender);

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status', self::GENERIC_STATUS);

        $this->assertDatabaseHas('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_unknown_email_gets_the_same_generic_response_without_sending_mail(): void
    {
        $sender = Mockery::mock(PhpMailerPasswordResetSender::class);
        $sender->shouldNotReceive('send');
        $this->app->instance(PhpMailerPasswordResetSender::class, $sender);

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'unknown@example.test'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status', self::GENERIC_STATUS);

        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_mail_delivery_failure_is_reported_to_the_user(): void
    {
        $user = User::factory()->create();
        $sender = Mockery::mock(PhpMailerPasswordResetSender::class);
        $sender->shouldReceive('send')
            ->once()
            ->andThrow(new PasswordResetMailException('SMTP unavailable.'));
        $this->app->instance(PhpMailerPasswordResetSender::class, $sender);

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors('email');
    }

    public function test_user_can_reset_their_password_with_a_valid_token(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->from(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->post(route('password.update'), [
                'token' => $token,
                'email' => $user->email,
                'password' => 'New-password-321',
                'password_confirmation' => 'New-password-321',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Your password has been reset. Sign in with your new password.');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Your password has been reset. Sign in with your new password.');

        $this->assertTrue(Hash::check('New-password-321', $user->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
        $activity = ActivityLog::query()->where('event', 'account.password_reset')->firstOrFail();
        $this->assertSame($user->id, $activity->actor_id);
        $this->assertStringNotContainsString('New-password-321', $activity->description);
    }

    public function test_password_reset_requires_a_long_confirmed_password(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);
        $resetUrl = route('password.reset', ['token' => $token, 'email' => $user->email]);

        foreach ([
            ['password' => 'short', 'password_confirmation' => 'short'],
            ['password' => 'New-password-321', 'password_confirmation' => 'Different-password-321'],
        ] as $passwords) {
            $this->from($resetUrl)
                ->post(route('password.update'), [
                    'token' => $token,
                    'email' => $user->email,
                    ...$passwords,
                ])
                ->assertRedirect($resetUrl)
                ->assertSessionHasErrors('password');
        }

        $this->assertDatabaseHas('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_expired_reset_token_is_rejected(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);
        DB::table('password_reset_tokens')
            ->where('email', $user->email)
            ->update(['created_at' => now()->subMinutes(61)]);

        $this->from(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->post(route('password.update'), [
                'token' => $token,
                'email' => $user->email,
                'password' => 'New-password-321',
                'password_confirmation' => 'New-password-321',
            ])
            ->assertRedirect(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertSessionHasErrors('email');

        $this->assertFalse(Hash::check('New-password-321', $user->fresh()->password));
    }
}
