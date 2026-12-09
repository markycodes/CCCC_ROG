<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\Student;
use App\Services\ActivityLogger;
use App\Services\TransactionNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GradeSubmissionController extends Controller
{
    public function store(
        Request $request,
        TransactionNotifier $notifier,
        ActivityLogger $activityLogger,
    ): RedirectResponse {
        $course = $request->attributes->get('activeCourse');
        abort_unless($course instanceof Course, 404);

        DB::transaction(function () use ($course): void {
            $lockedCourse = Course::query()->lockForUpdate()->findOrFail($course->id);

            if ($lockedCourse->grades_submitted_at !== null) {
                throw ValidationException::withMessages([
                    'grades' => 'Course grades have already been submitted and locked.',
                ]);
            }

            if (! $lockedCourse->assessments()->exists()) {
                throw ValidationException::withMessages([
                    'grades' => 'Create at least one assessment before submitting course grades.',
                ]);
            }

            $lockedCourse->grades_submitted_at = now();
            $lockedCourse->save();
        });

        $studentNames = $course->students()
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get()
            ->map(fn (Student $student): string => $student->fullName())
            ->all();
        $activityLogger->record(
            $request->user(),
            ActivityLog::CATEGORY_GRADES,
            'grades.submitted',
            'Submitted course grades for '.$course->course_code.' · '.$course->section.'.',
            $studentNames,
        );
        $notifier->notifyCourseParticipants(
            $request->user(),
            $course,
            'grades.submitted',
            'Course grades submitted',
            'Grades were submitted for '.$course->course_code.' · '.$course->section.'.',
            route('home', [], false),
        );

        return redirect()->route('assessments.index')
            ->with('success', 'All course grades have been submitted and locked.');
    }
}
