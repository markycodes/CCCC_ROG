<?php

namespace App\Http\Controllers;

use App\Services\CloudflareTurnstile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(CloudflareTurnstile $turnstile): View
    {
        $turnstile->ensureConfigured();

        return view('auth.login', [
            'turnstileEnabled' => $turnstile->enabled(),
            'turnstileSiteKey' => $turnstile->enabled() ? $turnstile->siteKey() : null,
        ]);
    }

    public function store(Request $request, CloudflareTurnstile $turnstile): RedirectResponse
    {
        $turnstile->ensureConfigured();

        $rules = [
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ];

        if ($turnstile->enabled()) {
            $rules['cf-turnstile-response'] = ['required', 'string', 'max:2048'];
        }

        $credentials = $request->validate($rules);

        if ($turnstile->enabled() && ! $turnstile->verify(
            $credentials['cf-turnstile-response'],
            $request->ip(),
            $request->getHost(),
        )) {
            return back()
                ->withErrors([
                    'cf-turnstile-response' => 'The security check could not be verified. Please try again.',
                ])
                ->onlyInput('email');
        }

        if (! Auth::attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
        ], $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Those credentials do not match our records.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();
        $request->session()->forget('active_role');
        $user = Auth::user();

        return $user->isTeacher()
            ? redirect()->intended(route($user->homeRouteName()))
            : redirect()->route($user->homeRouteName());
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
