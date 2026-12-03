<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TurnstileLoginTest extends TestCase
{
    use RefreshDatabase;

    private const SITEVERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public function test_login_page_renders_turnstile_only_when_enabled(): void
    {
        config(['services.cloudflare_turnstile.enabled' => false]);

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('cf-turnstile', false);

        $this->enableTurnstile();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('class="cf-turnstile"', false)
            ->assertSee('data-sitekey="test-site-key"', false)
            ->assertSee('data-action="login"', false)
            ->assertSee('data-size="flexible"', false)
            ->assertSee('https://challenges.cloudflare.com/turnstile/v0/api.js', false);
    }

    public function test_login_password_has_an_accessible_visibility_toggle(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('id="password" name="password" type="password"', false)
            ->assertSee('data-toggle-password', false)
            ->assertSee('aria-controls="password"', false)
            ->assertSee('aria-label="Show password"', false)
            ->assertSee('aria-pressed="false"', false);
    }

    public function test_login_requires_a_turnstile_token_before_calling_cloudflare(): void
    {
        $this->enableTurnstile();
        $this->createTeacher();
        $credentials = $this->loginPayload();
        unset($credentials['cf-turnstile-response']);

        Http::preventStrayRequests();
        Http::fake([
            self::SITEVERIFY_URL => Http::response(['success' => true]),
        ]);

        $this->from(route('login'))->post(route('login.store'), $credentials)
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('cf-turnstile-response');

        $this->assertGuest();
        Http::assertNothingSent();
    }

    public function test_login_rejects_a_turnstile_response_marked_unsuccessful(): void
    {
        $this->enableTurnstile();
        $this->createTeacher();

        Http::preventStrayRequests();
        Http::fake([
            self::SITEVERIFY_URL => Http::response(['success' => false, 'error-codes' => ['invalid-input-response']]),
        ]);

        $this->from(route('login'))->post(route('login.store'), $this->loginPayload())
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'cf-turnstile-response' => 'The security check could not be verified. Please try again.',
            ]);

        $this->assertGuest();
    }

    public function test_login_rejects_a_turnstile_response_for_another_action(): void
    {
        $this->enableTurnstile();
        $this->createTeacher();

        Http::preventStrayRequests();
        Http::fake([
            self::SITEVERIFY_URL => Http::response([
                'success' => true,
                'action' => 'registration',
                'hostname' => $this->appHostname(),
            ]),
        ]);

        $this->post(route('login.store'), $this->loginPayload())
            ->assertSessionHasErrors('cf-turnstile-response');

        $this->assertGuest();
    }

    public function test_login_rejects_a_turnstile_response_for_another_hostname(): void
    {
        $this->enableTurnstile();
        $this->createTeacher();

        Http::preventStrayRequests();
        Http::fake([
            self::SITEVERIFY_URL => Http::response([
                'success' => true,
                'action' => 'login',
                'hostname' => 'attacker.example.test',
            ]),
        ]);

        $this->post(route('login.store'), $this->loginPayload())
            ->assertSessionHasErrors('cf-turnstile-response');

        $this->assertGuest();
    }

    public function test_login_fails_closed_when_cloudflare_cannot_be_reached(): void
    {
        $this->enableTurnstile();
        $this->createTeacher();

        Http::preventStrayRequests();
        Http::fake([
            self::SITEVERIFY_URL => Http::failedConnection(),
        ]);

        $this->post(route('login.store'), $this->loginPayload())
            ->assertSessionHasErrors('cf-turnstile-response');

        $this->assertGuest();
    }

    public function test_login_authenticates_the_teacher_after_cloudflare_verifies_the_token(): void
    {
        $this->enableTurnstile();
        $teacher = $this->createTeacher();
        $loginUrl = route('login.store');
        $requestHostname = $this->appHostname();
        config(['app.url' => 'https://different-configured-host.example.test']);

        Http::preventStrayRequests();
        Http::fake([
            self::SITEVERIFY_URL => Http::response([
                'success' => true,
                'action' => 'login',
                'hostname' => $requestHostname,
            ]),
        ]);

        $this->post($loginUrl, $this->loginPayload('verified-test-token'))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($teacher);
        Http::assertSent(fn (ClientRequest $request): bool => $request->url() === self::SITEVERIFY_URL
            && $request['secret'] === 'test-secret-key'
            && $request['response'] === 'verified-test-token'
            && is_string($request['remoteip']));
    }

    private function enableTurnstile(): void
    {
        config([
            'services.cloudflare_turnstile.enabled' => true,
            'services.cloudflare_turnstile.site_key' => 'test-site-key',
            'services.cloudflare_turnstile.secret_key' => 'test-secret-key',
        ]);
    }

    private function createTeacher(): User
    {
        $teacher = User::factory()->create([
            'email' => 'turnstile.teacher@example.test',
            'password' => 'valid-test-password',
        ]);

        $teacher->courses()->create([
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'TEST 101',
            'course_title' => 'Test Course',
            'section' => 'TEST 101-A',
            'credits' => 3,
        ]);

        return $teacher;
    }

    /**
     * @return array{email: string, password: string, 'cf-turnstile-response': string}
     */
    private function loginPayload(string $token = 'invalid-test-token'): array
    {
        return [
            'email' => 'turnstile.teacher@example.test',
            'password' => 'valid-test-password',
            'cf-turnstile-response' => $token,
        ];
    }

    private function appHostname(): string
    {
        $hostname = parse_url((string) config('app.url'), PHP_URL_HOST);

        if (! is_string($hostname)) {
            throw new \LogicException('The test application URL must contain a hostname.');
        }

        return $hostname;
    }
}
