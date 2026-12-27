<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ActiveGradingPeriodController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'period' => ['required', 'string', Rule::in(array_keys(User::GRADING_PERIODS))],
        ]);
        $user = $request->user();

        abort_unless($user instanceof User && $user->isTeacher(), 403);

        $user->active_grading_period = $data['period'];
        $user->save();

        return back()->with(
            'success',
            'Active grading period set to '.User::GRADING_PERIODS[$data['period']].'.'
        );
    }
}
