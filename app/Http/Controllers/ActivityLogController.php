<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless(
            $user instanceof User
            && ($user->isAdmin() || $user->isRegistrar() || $user->isDean() || $user->isMis()),
            403,
        );

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
        ]);
        $search = trim($filters['q'] ?? '');

        $activities = ActivityLog::query()
            ->when(! $user->isAdmin(), fn (Builder $query): Builder => $query->whereIn('category', [
                ActivityLog::CATEGORY_GRADES,
                ActivityLog::CATEGORY_PROFILE,
            ]))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('actor_name', 'like', "%{$search}%")
                        ->orWhere('actor_role', 'like', "%{$search}%")
                        ->orWhere('event', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('student_names', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('activity.index', [
            'activities' => $activities,
            'isAdmin' => $user->isAdmin(),
            'search' => $search,
        ]);
    }
}
