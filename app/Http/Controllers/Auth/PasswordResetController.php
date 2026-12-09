<?php

namespace App\Http\Controllers\Auth;

use App\Exceptions\PasswordResetMailException;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\TransactionNotifier;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function createRequest(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        try {
            Password::sendResetLink($validated);
        } catch (PasswordResetMailException $exception) {
            $cause = $exception->getPrevious();

            Log::error('Password reset email delivery failed.', [
                'error' => $cause?->getMessage() ?? $exception->getMessage(),
                'exception_class' => $cause ? $cause::class : $exception::class,
            ]);

            return back()
                ->withErrors(['email' => 'We could not send a password reset email. Please contact your administrator.'])
                ->onlyInput('email');
        }

        return back()->with(
            'status',
            'If an account exists for that email address, a reset link will be sent when eligible. If you requested one recently, wait at least one minute before trying again.'
        );
    }

    public function showResetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'email' => $request->query('email'),
            'token' => $token,
        ]);
    }

    public function resetPassword(
        Request $request,
        TransactionNotifier $notifier,
        ActivityLogger $activityLogger,
    ): RedirectResponse {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        $resetUser = null;
        $status = Password::reset(
            $validated,
            function (User $user, string $password) use (&$resetUser): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                ])->setRememberToken(Str::random(60));

                $user->save();
                $resetUser = $user;

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PasswordReset) {
            if (! $resetUser instanceof User) {
                throw new \LogicException('A successful password reset did not return its user.');
            }

            $activityLogger->record(
                $resetUser,
                ActivityLog::CATEGORY_PROFILE,
                'account.password_reset',
                'Reset the account password for '.$resetUser->name.'.',
            );
            $notifier->notifyUsers(
                [$resetUser],
                'account.password_reset',
                'Password reset',
                'Your account password was reset.',
                route('home', [], false),
            );

            return redirect()
                ->route('login')
                ->with('status', 'Your password has been reset. Sign in with your new password.');
        }

        return back()
            ->withErrors(['email' => 'This password reset link is invalid or has expired.'])
            ->withInput($request->only('email'));
    }
}
