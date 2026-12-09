<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Services\ActivityLogger;
use App\Services\TransactionNotifier;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use RuntimeException;

class ProfileController extends Controller
{
    public function edit(): View
    {
        return view('profile.edit', ['user' => request()->user()]);
    }

    public function update(
        Request $request,
        TransactionNotifier $notifier,
        ActivityLogger $activityLogger,
    ): RedirectResponse {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:12', 'confirmed'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
        $changedFields = [];
        $oldProfilePhotoPath = $user->profile_photo_path;

        foreach (['name', 'email'] as $field) {
            if ($user->{$field} !== $data[$field]) {
                $changedFields[] = $field;
            }
        }

        $user->name = $data['name'];
        $user->email = $data['email'];

        if (filled($data['password'] ?? null)) {
            $user->password = $data['password'];
            $changedFields[] = 'password';
        }

        if ($request->hasFile('avatar')) {
            $profilePhotoPath = $request->file('avatar')->storePublicly('profile-photos', 'public');

            if (! is_string($profilePhotoPath)) {
                throw new RuntimeException('Unable to store the uploaded profile photo.');
            }

            $user->profile_photo_path = $profilePhotoPath;
            $changedFields[] = 'profile picture';
        }

        $user->save();

        if (
            $oldProfilePhotoPath !== null
            && $oldProfilePhotoPath !== $user->profile_photo_path
            && ! Storage::disk('public')->delete($oldProfilePhotoPath)
        ) {
            Log::warning('Unable to delete a replaced profile photo.', ['user_id' => $user->id]);
        }

        if ($changedFields !== []) {
            $activityLogger->record(
                $user,
                ActivityLog::CATEGORY_PROFILE,
                'account.profile_updated',
                'Updated profile for '.$user->name.' ('.implode(', ', $changedFields).' changed).',
            );
        }

        $notifier->notifyUsers(
            [$user],
            'account.profile_updated',
            'Account details updated',
            'Your account details were updated.',
            route('home', [], false),
        );

        return back()->with('success', 'Your account details were updated.');
    }
}
