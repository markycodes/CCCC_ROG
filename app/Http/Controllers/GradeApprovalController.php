<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\GradeChangeRequest;
use App\Models\Student;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\TransactionNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class GradeApprovalController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User && ($user->isDean() || $user->isMis()), 403);

        $status = $user->isDean()
            ? GradeChangeRequest::STATUS_PENDING_DEAN
            : GradeChangeRequest::STATUS_PENDING_MIS;
        $requests = GradeChangeRequest::query()
            ->with(['course.teacher', 'students', 'deanApprover'])
            ->where('status', $status)
            ->orderBy('created_at')
            ->orderBy('id')
            ->paginate(15);

        return view('approvals.index', [
            'requests' => $requests,
            'isDean' => $user->isDean(),
        ]);
    }

    public function approveAsDean(
        Request $request,
        GradeChangeRequest $gradeChangeRequest,
        TransactionNotifier $notifier,
        ActivityLogger $activityLogger,
    ): RedirectResponse {
        $approver = $this->approver($request);
        $updatedRequest = $this->decide($gradeChangeRequest, GradeChangeRequest::STATUS_PENDING_DEAN, [
            'status' => GradeChangeRequest::STATUS_PENDING_MIS,
            'dean_approved_by' => $approver->id,
            'dean_approved_at' => now(),
        ]);
        $updatedRequest->loadMissing(['course.teacher.programHead', 'students']);
        $course = $updatedRequest->course;
        $studentNames = $updatedRequest->students
            ->map(fn (Student $student): string => $student->fullName())
            ->all();
        $activityLogger->record(
            $approver,
            ActivityLog::CATEGORY_GRADES,
            'grade_change.dean_approved',
            'Approved the grade change request for '.$course->course_code.' · '.$course->section.'.',
            $studentNames,
        );
        $notifier->notifyUsers(
            $notifier->courseParticipants($approver, $course),
            'grade_change.dean_approved',
            'Grade change approved by Dean',
            'A grade change request for '.$course->course_code.' · '.$course->section.' was sent to MIS for final review.',
            route('home', [], false),
        );
        $notifier->notifyUsers(
            User::query()->withRole(User::ROLE_MIS)->get(),
            'grade_change.pending_mis',
            'Grade change awaiting MIS review',
            'A Dean-approved grade change request is waiting for final review.',
            route('approvals.index', [], false),
        );

        return redirect()->route('approvals.index')
            ->with('success', 'Request approved and sent to MIS for final approval.');
    }

    public function rejectAsDean(
        Request $request,
        GradeChangeRequest $gradeChangeRequest,
        TransactionNotifier $notifier,
        ActivityLogger $activityLogger,
    ): RedirectResponse {
        $approver = $this->approver($request);
        $updatedRequest = $this->decide($gradeChangeRequest, GradeChangeRequest::STATUS_PENDING_DEAN, [
            'status' => GradeChangeRequest::STATUS_REJECTED,
            'rejected_by' => $approver->id,
            'rejected_at' => now(),
        ]);
        $updatedRequest->loadMissing(['course.teacher.programHead', 'students']);
        $course = $updatedRequest->course;
        $studentNames = $updatedRequest->students
            ->map(fn (Student $student): string => $student->fullName())
            ->all();
        $activityLogger->record(
            $approver,
            ActivityLog::CATEGORY_GRADES,
            'grade_change.dean_rejected',
            'Rejected the grade change request for '.$course->course_code.' · '.$course->section.'.',
            $studentNames,
        );
        $notifier->notifyUsers(
            $notifier->courseParticipants($approver, $course),
            'grade_change.dean_rejected',
            'Grade change rejected by Dean',
            'A grade change request for '.$course->course_code.' · '.$course->section.' was rejected.',
            route('home', [], false),
        );

        return redirect()->route('approvals.index')->with('success', 'Grade change request rejected.');
    }

    public function approveAsMis(
        Request $request,
        GradeChangeRequest $gradeChangeRequest,
        TransactionNotifier $notifier,
        ActivityLogger $activityLogger,
    ): RedirectResponse {
        $approver = $this->approver($request);
        $updatedRequest = $this->decide($gradeChangeRequest, GradeChangeRequest::STATUS_PENDING_MIS, [
            'status' => GradeChangeRequest::STATUS_APPROVED,
            'mis_approved_by' => $approver->id,
            'mis_approved_at' => now(),
        ]);
        $updatedRequest->loadMissing(['course.teacher.programHead', 'deanApprover', 'students']);
        $course = $updatedRequest->course;
        $studentNames = $updatedRequest->students
            ->map(fn (Student $student): string => $student->fullName())
            ->all();
        $activityLogger->record(
            $approver,
            ActivityLog::CATEGORY_GRADES,
            'grade_change.mis_approved',
            'Granted final approval to the grade change request for '.$course->course_code.' · '.$course->section.'.',
            $studentNames,
        );
        $notifier->notifyUsers(
            [
                ...$notifier->courseParticipants($approver, $course),
                $updatedRequest->deanApprover,
            ],
            'grade_change.mis_approved',
            'Grade change approved by MIS',
            'A grade change request for '.$course->course_code.' · '.$course->section.' received final approval.',
            route('home', [], false),
        );

        return redirect()->route('approvals.index')
            ->with('success', 'Final approval granted. The teacher can now edit approved student scores.');
    }

    public function rejectAsMis(
        Request $request,
        GradeChangeRequest $gradeChangeRequest,
        TransactionNotifier $notifier,
        ActivityLogger $activityLogger,
    ): RedirectResponse {
        $approver = $this->approver($request);
        $updatedRequest = $this->decide($gradeChangeRequest, GradeChangeRequest::STATUS_PENDING_MIS, [
            'status' => GradeChangeRequest::STATUS_REJECTED,
            'rejected_by' => $approver->id,
            'rejected_at' => now(),
        ]);
        $updatedRequest->loadMissing(['course.teacher.programHead', 'deanApprover', 'students']);
        $course = $updatedRequest->course;
        $studentNames = $updatedRequest->students
            ->map(fn (Student $student): string => $student->fullName())
            ->all();
        $activityLogger->record(
            $approver,
            ActivityLog::CATEGORY_GRADES,
            'grade_change.mis_rejected',
            'Rejected the grade change request at final review for '.$course->course_code.' · '.$course->section.'.',
            $studentNames,
        );
        $notifier->notifyUsers(
            [
                ...$notifier->courseParticipants($approver, $course),
                $updatedRequest->deanApprover,
            ],
            'grade_change.mis_rejected',
            'Grade change rejected by MIS',
            'A grade change request for '.$course->course_code.' · '.$course->section.' was rejected.',
            route('home', [], false),
        );

        return redirect()->route('approvals.index')->with('success', 'Grade change request rejected.');
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function decide(
        GradeChangeRequest $gradeChangeRequest,
        string $expectedStatus,
        array $changes,
    ): GradeChangeRequest {
        return DB::transaction(function () use ($gradeChangeRequest, $expectedStatus, $changes): GradeChangeRequest {
            $lockedRequest = GradeChangeRequest::query()
                ->lockForUpdate()
                ->findOrFail($gradeChangeRequest->id);
            abort_unless($lockedRequest->status === $expectedStatus, 404);
            $lockedRequest->update($changes);

            return $lockedRequest;
        });
    }

    private function approver(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
