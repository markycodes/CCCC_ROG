<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RoleSwitchController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $data = $request->validate([
            'role' => ['required', Rule::in($user->assignedRoles())],
        ]);

        $request->session()->put('active_role', $data['role']);

        return redirect()->route($user->homeRouteName());
    }
}
