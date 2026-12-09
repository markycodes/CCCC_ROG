<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\GradeChangeRequest;
use App\Models\Student;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\TransactionNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class GradeChangeRequestController extends Controller
{
    public function create(Request $request): View
    {
        $course = $request->attributes->get('activeCourse');
        abort_unless($course instanceof Course, 404);
        abort_if($course->grades_submitted_at === null, 403);

        $activeChangeRequest = $course->gradeChangeRequests()
            ->whereIn('status', [
                GradeChangeRequest::STATUS_PENDING_DEAN,
                GradeChangeRequest::STATUS_PENDING_MIS,
                GradeChangeRequest::STATUS_APPROVED,
            ])
            ->latest('id')
            ->first();

        return view('grade-change-requests.create', [
            'course' => $course,
            'students' => $course->students()->orderBy('last_name')->orderBy('first_name')->get(),
            'activeChangeRequest' => $activeChangeRequest,
        ]);
    }

    public function store(
        Request $request,
        TransactionNotifier $notifier,
        ActivityLogger $activityLogger,
    ): RedirectResponse {
        $course = $request->attributes->get('activeCourse');
        abort_unless($course instanceof Course, 404);
        abort_if($course->grades_submitted_at === null, 403);

        $data = $request->validate([
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('students', 'id')->where('course_id', $course->id),
            ],
        ]);
        $studentIds = array_map('intval', $data['student_ids']);

        DB::transaction(function () use ($course, $studentIds): void {
            $lockedCourse = Course::query()->lockForUpdate()->findOrFail($course->id);

            if ($lockedCourse->grades_submitted_at === null) {
                throw ValidationException::withMessages([
                    'student_ids' => 'Submit course grades before requesting a grade change.',
                ]);
            }

            $activeRequestExists = $lockedCourse->gradeChangeRequests()
                ->whereIn('status', [
                    GradeChangeRequest::STATUS_PENDING_DEAN,
                    GradeChangeRequest::STATUS_PENDING_MIS,
                    GradeChangeRequest::STATUS_APPROVED,
                ])
                ->lockForUpdate()
                ->exists();

            if ($activeRequestExists) {
                throw ValidationException::withMessages([
                    'student_ids' => 'Finish or wait for the current grade change request before creating another.',
                ]);
            }

            $changeRequest = $lockedCourse->gradeChangeRequests()->create([
                'status' => GradeChangeRequest::STATUS_PENDING_DEAN,
            ]);
            $changeRequest->students()->sync($studentIds);
        });

        $studentNames = $course->students()
            ->whereKey($studentIds)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get()
            ->map(fn (Student $student): string => $student->fullName())
            ->all();
        $activityLogger->record(
            $request->user(),
            ActivityLog::CATEGORY_GRADES,
            'grade_change.requested',
            'Requested a grade change for '.$course->course_code.' · '.$course->section.'.',
            $studentNames,
        );
        $notifier->notifyUsers(
            $notifier->courseParticipants($request->user(), $course),
            'grade_change.requested',
            'Grade change requested',
            'A grade change request was submitted for '.$course->course_code.' · '.$course->section.'.',
            route('home', [], false),
        );
        $notifier->notifyUsers(
            User::query()->withRole(User::ROLE_DEAN)->get(),
            'grade_change.pending_dean',
            'Grade change awaiting Dean review',
            'A teacher submitted a grade change request for Dean review.',
            route('approvals.index', [], false),
        );

        return redirect()->route('assessments.index')
            ->with('success', 'Grade change request sent to the Dean approval queue.');
    }
}
