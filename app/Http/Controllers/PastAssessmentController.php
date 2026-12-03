<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PastAssessmentController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $assessments = Assessment::query()
            ->whereHas('course', fn (Builder $course): Builder => $course->where('teacher_id', $request->user()->id))
            ->with('course')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%")
                        ->orWhere('term', 'like', "%{$search}%")
                        ->orWhereHas('course', function (Builder $course) use ($search): void {
                            $course->where('course_code', 'like', "%{$search}%")
                                ->orWhere('course_title', 'like', "%{$search}%")
                                ->orWhere('section', 'like', "%{$search}%")
                                ->orWhere('semester', 'like', "%{$search}%")
                                ->orWhere('academic_year', 'like', "%{$search}%");
                        });
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('past-assessments.index', [
            'assessments' => $assessments,
            'search' => $search,
        ]);
    }

    public function show(Request $request, Assessment $assessment): View
    {
        $search = trim((string) $request->query('q', ''));
        $assessment = Assessment::query()
            ->whereKey($assessment->id)
            ->whereHas('course', fn (Builder $course): Builder => $course->where('teacher_id', $request->user()->id))
            ->with('course')
            ->firstOrFail();
        $students = $assessment->course->students()
            ->with(['scores' => function (HasMany $scores) use ($assessment): void {
                $scores->where('assessment_id', $assessment->id);
            }])
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(15)
            ->withQueryString();

        return view('past-assessments.show', [
            'assessment' => $assessment,
            'students' => $students,
            'search' => $search,
        ]);
    }
}
