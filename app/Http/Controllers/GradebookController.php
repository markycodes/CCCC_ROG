<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Assessment;
use App\Models\AttendanceEntry;
use App\Models\Course;
use App\Models\GradeChangeRequest;
use App\Models\Student;
use App\Models\StudentScore;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\AttendanceCalculator;
use App\Services\GradeCalculator;
use App\Services\TransactionNotifier;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class GradebookController extends Controller
{
    public function dashboard(GradeCalculator $calculator): View
    {
        $course = $this->currentCourse();
        $students = $course->students()->with(['course.assessments', 'scores.assessment'])->orderBy('last_name')->get();
        $results = $students->map(fn (Student $student): array => [
            'student' => $student,
            'result' => $calculator->finalResult($student),
        ]);
        $activeResults = $results->filter(fn (array $row): bool => $row['student']->status === 'active');
        $activeCount = $activeResults->count();
        $gradedActiveResults = $activeResults->filter(fn (array $row): bool => $row['student']->scores->contains(
            fn (StudentScore $score): bool => $score->score !== null
                && (int) $score->assessment?->course_id === (int) $course->id,
        ));
        $gradedActiveCount = $gradedActiveResults->count();
        $ungradedActiveCount = $activeCount - $gradedActiveCount;
        $sessionCount = $course->attendanceSessions()->count();
        $attendanceCount = AttendanceEntry::whereHas('session', fn ($query) => $query->where('course_id', $course->id))->count();
        $absentCount = AttendanceEntry::whereHas('session', fn ($query) => $query->where('course_id', $course->id))
            ->where('is_absent', true)
            ->count();
        $assessmentsCount = $course->assessments()->count();
        $enteredScores = $calculator->enteredScoreCount($students);
        $averageMidterm = $activeResults->avg(fn (array $row): float => $row['result']['midterm']['grade']) ?? 0;
        $averageFinal = $gradedActiveResults->avg(fn (array $row): float => $row['result']['final_grade']);
        $passingThreshold = (float) $course->passing_threshold;
        $atRiskCount = $gradedActiveResults->filter(fn (array $row): bool => $row['result']['final_grade'] < $passingThreshold)->count();
        $distribution = collect([
            ['label' => 'A range', 'count' => $gradedActiveResults->filter(fn (array $row): bool => $row['result']['rounded_grade'] >= 92)->count(), 'color' => 'mint'],
            ['label' => 'B range', 'count' => $gradedActiveResults->filter(fn (array $row): bool => $row['result']['rounded_grade'] >= 83 && $row['result']['rounded_grade'] < 92)->count(), 'color' => 'blue'],
            ['label' => 'C range', 'count' => $gradedActiveResults->filter(fn (array $row): bool => $row['result']['rounded_grade'] >= 75 && $row['result']['rounded_grade'] < 83)->count(), 'color' => 'amber'],
            ['label' => 'Below 75', 'count' => $gradedActiveResults->filter(fn (array $row): bool => $row['result']['rounded_grade'] < 75)->count(), 'color' => 'rose'],
        ])->map(function (array $band) use ($gradedActiveCount): array {
            $band['percent'] = $gradedActiveCount > 0 ? ($band['count'] / $gradedActiveCount) * 100 : 0;

            return $band;
        });
        $chartPlot = ['left' => 70.0, 'right' => 615.0, 'top' => 24.0, 'bottom' => 250.0];
        $chartBandCount = $distribution->count();
        $chartPoints = $distribution->values()->map(function (array $band, int $index) use ($chartBandCount, $chartPlot): array {
            $x = $chartPlot['left'] + (($chartPlot['right'] - $chartPlot['left']) * ($index / max(1, $chartBandCount - 1)));

            return [
                'label' => $band['label'],
                'count' => $band['count'],
                'percent' => $band['percent'],
                'x' => $x,
                'y' => $chartPlot['bottom'] - (($band['percent'] / 100) * ($chartPlot['bottom'] - $chartPlot['top'])),
                'tooltipX' => max($chartPlot['left'], min($x - 78, $chartPlot['right'] - 156)),
                'tooltipY' => $band['percent'] >= 70
                    ? $chartPlot['top'] + 16
                    : $chartPlot['bottom'] - (($band['percent'] / 100) * ($chartPlot['bottom'] - $chartPlot['top'])) - 68,
            ];
        })->all();
        $formatChartCoordinate = static fn (float $coordinate): string => number_format($coordinate, 2, '.', '');
        $firstChartPoint = $chartPoints[0];
        $chartLinePath = 'M '.$formatChartCoordinate($firstChartPoint['x']).' '.$formatChartCoordinate($firstChartPoint['y']);

        for ($index = 1; $index < count($chartPoints); $index++) {
            $previousPoint = $chartPoints[$index - 1];
            $currentPoint = $chartPoints[$index];
            $horizontalDistance = $currentPoint['x'] - $previousPoint['x'];
            $chartLinePath .= ' C '
                .$formatChartCoordinate($previousPoint['x'] + ($horizontalDistance / 3)).' '.$formatChartCoordinate($previousPoint['y']).' '
                .$formatChartCoordinate($previousPoint['x'] + (2 * $horizontalDistance / 3)).' '.$formatChartCoordinate($currentPoint['y']).' '
                .$formatChartCoordinate($currentPoint['x']).' '.$formatChartCoordinate($currentPoint['y']);
        }

        $lastChartPoint = $chartPoints[array_key_last($chartPoints)];
        $chartAreaPath = $chartLinePath
            .' L '.$formatChartCoordinate($lastChartPoint['x']).' '.$formatChartCoordinate($chartPlot['bottom'])
            .' L '.$formatChartCoordinate($firstChartPoint['x']).' '.$formatChartCoordinate($chartPlot['bottom'])
            .' Z';
        $gradeChart = [
            'plot' => $chartPlot,
            'points' => $chartPoints,
            'ticks' => collect([100, 75, 50, 25, 0])->map(fn (int $percent): array => [
                'label' => $percent.'%',
                'y' => $chartPlot['bottom'] - (($percent / 100) * ($chartPlot['bottom'] - $chartPlot['top'])),
            ])->all(),
            'linePath' => $chartLinePath,
            'areaPath' => $chartAreaPath,
        ];

        return view('dashboard', [
            'course' => $course,
            'instructor' => auth()->user()->name,
            'activeCount' => $activeCount,
            'gradedActiveCount' => $gradedActiveCount,
            'ungradedActiveCount' => $ungradedActiveCount,
            'sessionCount' => $sessionCount,
            'attendanceRate' => $attendanceCount > 0 ? 100 - (($absentCount / $attendanceCount) * 100) : null,
            'assessmentsCount' => $assessmentsCount,
            'enteredScores' => $enteredScores,
            'scoreCapacity' => $activeCount * $assessmentsCount,
            'averageMidterm' => $averageMidterm,
            'averageFinal' => $averageFinal,
            'atRiskCount' => $atRiskCount,
            'distribution' => $distribution,
            'gradeChart' => $gradeChart,
            'topStudents' => $activeResults->sortByDesc(fn (array $row): float => $row['result']['final_grade'])->take(5),
            'recentSessions' => $course->attendanceSessions()->withCount('entries')->orderByDesc('date')->take(5)->get(),
        ]);
    }

    public function students(Request $request): View
    {
        $course = $this->currentCourse();
        $programOptions = $this->programOptions();
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'program' => ['nullable', 'string', Rule::in(array_keys($programOptions))],
            'sort' => ['nullable', 'string', Rule::in(['name', 'student_number'])],
        ]);
        $search = trim($filters['q'] ?? '');
        $program = $filters['program'] ?? '';
        $sort = $filters['sort'] ?? 'name';
        $studentsQuery = $course->students()
            ->withCount(['scores' => fn ($query) => $query->whereHas(
                'assessment',
                fn ($assessmentQuery) => $assessmentQuery->where('course_id', $course->id),
            )])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('student_number', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('first_name', 'like', "%{$search}%")
                        ->orWhere('middle_initial', 'like', "%{$search}%");
                });
            })
            ->when($program !== '', fn ($query) => $query->where('program', $program));

        if ($sort === 'student_number') {
            $studentsQuery->orderBy('student_number')->orderBy('last_name');
        } else {
            $studentsQuery->orderBy('last_name')->orderBy('first_name')->orderBy('student_number');
        }

        $students = $studentsQuery->paginate(15)->withQueryString();

        return view('students.index', [
            'students' => $students,
            'search' => $search,
            'course' => $course,
            'courseStudentCount' => $course->students()->count(),
            'assessmentCount' => $course->assessments()->count(),
            'filterProgram' => $program,
            'sort' => $sort,
            'programOptions' => $programOptions,
        ]);
    }

    public function storeStudent(
        Request $request,
        TransactionNotifier $notifier,
        ActivityLogger $activityLogger,
    ): RedirectResponse {
        $course = $this->currentCourse();
        abort_if($course->grades_submitted_at !== null, 403, 'The student roster is locked after course grades are submitted.');
        $data = $request->validate([
            'student_number' => [
                'required',
                'string',
                'max:32',
                Rule::unique('students', 'student_number')->where('course_id', $course->id),
            ],
            'program' => ['required', Rule::in(array_keys(config('prospectus.templates')))],
            'last_name' => ['required', 'string', 'max:100'],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_initial' => ['nullable', 'string', 'max:20'],
        ]);

        $student = $course->students()->create($data);
        $activityLogger->record(
            $request->user(),
            ActivityLog::CATEGORY_RECORDS,
            'student.created',
            'Added a student to '.$course->course_code.' · '.$course->section.'.',
            [$student->fullName()],
        );
        $notifier->notifyCourseParticipants(
            $request->user(),
            $course,
            'student.created',
            'Student added',
            'A student was added to '.$course->course_code.' · '.$course->section.'.',
            route('students.index', [], false),
        );

        return redirect()->route('students.index')->with('success', 'Student added to the roster.');
    }

    public function editStudent(Student $student): View
    {
        $course = $this->currentCourse();
        $student = $course->students()->findOrFail($student->id);

        return view('students.edit', [
            'student' => $student,
            'course' => $course,
            'programOptions' => $this->programOptions(),
        ]);
    }

    public function updateStudent(
        Request $request,
        Student $student,
        TransactionNotifier $notifier,
        ActivityLogger $activityLogger,
    ): RedirectResponse {
        $course = $this->currentCourse();
        abort_if($course->grades_submitted_at !== null, 403, 'The student roster is locked after course grades are submitted.');
        $student = $course->students()->findOrFail($student->id);
        $data = $request->validate([
            'student_number' => [
                'required',
                'string',
                'max:32',
                Rule::unique('students', 'student_number')->where('course_id', $course->id)->ignore($student->id),
            ],
            'program' => ['required', Rule::in(array_keys(config('prospectus.templates')))],
            'last_name' => ['required', 'string', 'max:100'],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_initial' => ['nullable', 'string', 'max:20'],
            'status' => ['required', Rule::in(['active', 'dropped', 'loa'])],
        ]);

        $student->update($data);
        $activityLogger->record(
            $request->user(),
            ActivityLog::CATEGORY_RECORDS,
            'student.updated',
            'Updated a student record in '.$course->course_code.' · '.$course->section.'.',
            [$student->fullName()],
        );
        $notifier->notifyCourseParticipants(
            $request->user(),
            $course,
            'student.updated',
            'Student record updated',
            'A student record was updated in '.$course->course_code.' · '.$course->section.'.',
            route('students.index', [], false),
        );

        return redirect()->route('students.index')->with('success', 'Student details updated.');
    }

    public function updateStudentStatus(
        Request $request,
        Student $student,
        TransactionNotifier $notifier,
        ActivityLogger $activityLogger,
    ): RedirectResponse {
        $course = $this->currentCourse();
        abort_if($course->grades_submitted_at !== null, 403, 'The student roster is locked after course grades are submitted.');
        $student = $course->students()->findOrFail($student->id);
        $data = $request->validate([
            'status' => ['required', Rule::in(['active', 'dropped', 'loa'])],
        ]);

        $student->update($data);
        $activityLogger->record(
            $request->user(),
            ActivityLog::CATEGORY_RECORDS,
            'student.status_updated',
            'Updated a student status in '.$course->course_code.' · '.$course->section.'.',
            [$student->fullName()],
        );
        $notifier->notifyCourseParticipants(
            $request->user(),
            $course,
            'student.status_updated',
            'Student status updated',
            'A student status was updated in '.$course->course_code.' · '.$course->section.'.',
            route('students.index', [], false),
        );

        return back()->with('success', 'Student status updated.');
    }

    public function attendance(Request $request, AttendanceCalculator $calculator): View
    {
        $course = $this->currentCourse();
        $data = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $date = $data['date'] ?? now()->toDateString();
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $activePeriod = $user->activeGradingPeriod();
        $session = $course->attendanceSessions()->with('entries')->whereDate('date', $date)->first();
        $term = $session?->term ?? $activePeriod;

        $students = $course->students()
            ->with('attendanceEntries.session')
            ->orderBy('last_name')
            ->get();
        $attendanceStatuses = $session?->entries
            ->mapWithKeys(fn (AttendanceEntry $entry): array => [$entry->student_id => $entry->status])
            ->all() ?? [];
        $attendanceCounts = $students->countBy(
            fn (Student $student): string => $attendanceStatuses[$student->id] ?? AttendanceEntry::STATUS_PRESENT
        );

        return view('attendance.index', [
            'course' => $course,
            'students' => $students,
            'attendanceResults' => $students->mapWithKeys(fn (Student $student): array => [
                $student->id => $calculator->forStudent($student),
            ]),
            'date' => $date,
            'activePeriod' => $activePeriod,
            'activePeriodLabel' => User::GRADING_PERIODS[$activePeriod],
            'term' => $term,
            'sessionPeriodMismatch' => $session !== null && $session->term !== $activePeriod,
            'session' => $session,
            'attendanceStatuses' => $attendanceStatuses,
            'attendanceCounts' => $attendanceCounts,
            'recentSessions' => $course->attendanceSessions()->withCount(['entries as absent_count' => fn ($query) => $query->where('is_absent', true)])
                ->orderByDesc('date')
                ->take(7)
                ->get(),
        ]);
    }

    public function saveAttendance(
        Request $request,
        TransactionNotifier $notifier,
        ActivityLogger $activityLogger,
    ): RedirectResponse {
        $course = $this->currentCourse();
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'statuses' => ['nullable', 'array'],
            'statuses.*' => ['required', Rule::in(array_keys(AttendanceEntry::STATUSES))],
            'absent' => ['nullable', 'array'],
            'absent.*' => ['integer', 'distinct', Rule::exists('students', 'id')->where('course_id', $course->id)],
        ]);
        $studentIds = $course->students()->pluck('id')->map(fn ($studentId): int => (int) $studentId);
        $submittedStatuses = $data['statuses'] ?? null;

        if (is_array($submittedStatuses)) {
            $invalidStudentIds = array_diff(
                array_map('strval', array_keys($submittedStatuses)),
                $studentIds->map(fn (int $studentId): string => (string) $studentId)->all()
            );

            if ($invalidStudentIds !== []) {
                throw ValidationException::withMessages([
                    'statuses' => 'Attendance can only be recorded for students in this course.',
                ]);
            }

            $statusByStudentId = $studentIds
                ->mapWithKeys(fn (int $studentId): array => [
                    $studentId => $submittedStatuses[$studentId] ?? AttendanceEntry::STATUS_PRESENT,
                ])
                ->all();
        } else {
            $absentStudentIds = array_map('intval', $data['absent'] ?? []);
            $statusByStudentId = $studentIds
                ->mapWithKeys(fn (int $studentId): array => [
                    $studentId => in_array($studentId, $absentStudentIds, true)
                        ? AttendanceEntry::STATUS_ABSENT
                        : AttendanceEntry::STATUS_PRESENT,
                ])
                ->all();
        }

        $absentCount = count(array_filter(
            $statusByStudentId,
            fn (string $status): bool => $status === AttendanceEntry::STATUS_ABSENT
        ));
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $activePeriod = $user->activeGradingPeriod();

        DB::transaction(function () use ($data, $statusByStudentId, $course, $activePeriod): void {
            $session = $course->attendanceSessions()
                ->whereDate('date', $data['date'])
                ->lockForUpdate()
                ->first();

            if ($session !== null && $session->term !== $activePeriod) {
                throw ValidationException::withMessages([
                    'period' => 'This register is saved under '.User::GRADING_PERIODS[$session->term].'. Switch to that active grading period before editing it.',
                ]);
            }

            if ($session === null) {
                $session = $course->attendanceSessions()->create([
                    'date' => $data['date'],
                    'term' => $activePeriod,
                ]);
            }

            $timestamp = now();
            $entries = collect($statusByStudentId)->map(fn (string $status, int $studentId): array => [
                'attendance_session_id' => $session->id,
                'student_id' => $studentId,
                'is_absent' => $status === AttendanceEntry::STATUS_ABSENT,
                'status' => $status,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ])->values()->all();

            if ($entries !== []) {
                AttendanceEntry::upsert(
                    $entries,
                    ['attendance_session_id', 'student_id'],
                    ['is_absent', 'status', 'updated_at']
                );
            }
        });

        $studentNames = $course->students()
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get()
            ->map(fn (Student $student): string => $student->fullName())
            ->all();
        $activityLogger->record(
            $request->user(),
            ActivityLog::CATEGORY_RECORDS,
            'attendance.saved',
            'Saved '.$user->activeGradingPeriod().' attendance for '.$course->course_code.' · '.$course->section.' on '.$data['date'].'.',
            $studentNames,
        );
        $notifier->notifyCourseParticipants(
            $request->user(),
            $course,
            'attendance.saved',
            'Attendance saved',
            'Attendance was saved for '.$course->course_code.' · '.$course->section.' on '.$data['date'].'.',
            route('attendance.index', ['date' => $data['date']], false),
        );

        return redirect()->route('attendance.index', ['date' => $data['date']])
            ->with('success', 'Attendance saved for '.$absentCount.' absent students.');
    }

    public function assessments(Request $request): View
    {
        $course = $this->currentCourse();
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $term = $user->activeGradingPeriod();
        $assessments = $course->assessments()->where('term', $term)->orderBy('position')->get();
        $selectedAssessment = $assessments->firstWhere('id', (int) $request->query('assessment'))
            ?? $assessments->first();
        $latestChangeRequest = $course->gradeChangeRequests()
            ->with(['students', 'deanApprover', 'misApprover'])
            ->latest('id')
            ->first();
        $activeChangeRequest = $course->gradeChangeRequests()
            ->whereIn('status', [
                GradeChangeRequest::STATUS_PENDING_DEAN,
                GradeChangeRequest::STATUS_PENDING_MIS,
                GradeChangeRequest::STATUS_APPROVED,
            ])
            ->with('students')
            ->latest('id')
            ->first();
        $editableStudentIds = $course->grades_submitted_at === null
            ? $course->students()->pluck('id')->map(fn ($id): int => (int) $id)->all()
            : [];

        if (
            $course->grades_submitted_at !== null
            && $activeChangeRequest?->status === GradeChangeRequest::STATUS_APPROVED
            && $selectedAssessment !== null
            && ! $activeChangeRequest->assessments()->whereKey($selectedAssessment->id)->exists()
        ) {
            $editableStudentIds = $activeChangeRequest->students->pluck('id')->map(fn ($id): int => (int) $id)->all();
        }

        return view('assessments.index', [
            'course' => $course,
            'term' => $term,
            'assessments' => $assessments,
            'hasAssessments' => $course->assessments()->exists(),
            'selectedAssessment' => $selectedAssessment,
            'students' => $course->students()->orderBy('last_name')->get(),
            'editableStudentIds' => $editableStudentIds,
            'latestChangeRequest' => $latestChangeRequest,
            'activeChangeRequest' => $activeChangeRequest,
            'scores' => $selectedAssessment
                ? StudentScore::where('assessment_id', $selectedAssessment->id)
                    ->whereIn('student_id', $course->students()->select('id'))
                    ->pluck('score', 'student_id')
                : collect(),
            'categoryWeights' => GradeCalculator::weightsFor($term),
            'categoryLabels' => [
                'written' => 'Written works',
                'performance' => 'Performance tasks',
                'major' => 'Major exam',
                'final_output' => 'Final output',
            ],
        ]);
    }

    public function storeAssessment(
        Request $request,
        TransactionNotifier $notifier,
        ActivityLogger $activityLogger,
    ): RedirectResponse {
        $course = $this->currentCourse();
        abort_if($course->grades_submitted_at !== null, 403, 'Assessment details are locked after course grades are submitted.');
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $term = $user->activeGradingPeriod();
        $data = $request->validate([
            'category' => ['required', Rule::in(['written', 'performance', 'major', 'final_output'])],
            'title' => [
                'required',
                'string',
                'max:120',
                Rule::unique('assessments', 'title')
                    ->where('course_id', $course->id)
                    ->where('term', $term),
            ],
            'max_score' => ['required', 'numeric', 'gt:0', 'max:10000'],
        ]);

        if ($data['category'] === 'final_output' && $term !== 'final') {
            return back()->withErrors(['category' => 'Final output is only available in the final term.'])->withInput();
        }

        $position = (int) $course->assessments()->where('term', $term)->max('position') + 1;
        $assessment = $course->assessments()->create(['term' => $term] + $data + ['position' => $position]);
        $activityLogger->record(
            $request->user(),
            ActivityLog::CATEGORY_RECORDS,
            'assessment.created',
            'Created assessment '.$assessment->title.' in '.$course->course_code.' · '.$course->section.'.',
            $course->students()
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->get()
                ->map(fn (Student $student): string => $student->fullName())
                ->all(),
        );
        $notifier->notifyCourseParticipants(
            $request->user(),
            $course,
            'assessment.created',
            'Assessment created',
            'An assessment was created for '.$course->course_code.' · '.$course->section.'.',
            route('assessments.index', ['term' => $assessment->term, 'assessment' => $assessment->id], false),
        );

        return redirect()->route('assessments.index', [
            'term' => $assessment->term,
            'assessment' => $assessment->id,
        ])->with('success', 'Assessment created. You can now enter student scores.');
    }

    public function editAssessment(Assessment $assessment): View
    {
        $course = $this->currentCourse();
        abort_if($course->grades_submitted_at !== null, 403, 'Assessment details are locked after course grades are submitted.');
        $assessment = $course->assessments()->findOrFail($assessment->id);
        $user = request()->user();
        abort_unless($user instanceof User, 401);
        abort_unless($assessment->term === $user->activeGradingPeriod(), 404);

        return view('assessments.edit', compact('assessment', 'course'));
    }

    public function updateAssessment(
        Request $request,
        Assessment $assessment,
        TransactionNotifier $notifier,
        ActivityLogger $activityLogger,
    ): RedirectResponse {
        $course = $this->currentCourse();
        abort_if($course->grades_submitted_at !== null, 403, 'Assessment details are locked after course grades are submitted.');
        $assessment = $course->assessments()->findOrFail($assessment->id);
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        abort_unless($assessment->term === $user->activeGradingPeriod(), 404);

        $data = $request->validate([
            'category' => ['required', Rule::in(['written', 'performance', 'major', 'final_output'])],
            'title' => [
                'required',
                'string',
                'max:120',
                Rule::unique('assessments', 'title')
                    ->where('course_id', $course->id)
                    ->where('term', $assessment->term)
                    ->ignore($assessment->id),
            ],
            'max_score' => ['required', 'numeric', 'gt:0', 'max:10000'],
        ]);

        if ($data['category'] === 'final_output' && $assessment->term !== 'final') {
            return back()->withErrors(['category' => 'Final output is only available in the final term.'])->withInput();
        }

        $highestSavedScore = StudentScore::where('assessment_id', $assessment->id)->max('score');

        if ($highestSavedScore !== null && $data['max_score'] < $highestSavedScore) {
            return back()->withErrors([
                'max_score' => 'Maximum score cannot be lower than an already saved student score.',
            ])->withInput();
        }

        $assessment->update($data);
        $activityLogger->record(
            $request->user(),
            ActivityLog::CATEGORY_RECORDS,
            'assessment.updated',
            'Updated assessment '.$assessment->title.' in '.$course->course_code.' · '.$course->section.'.',
            $course->students()
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->get()
                ->map(fn (Student $student): string => $student->fullName())
                ->all(),
        );
        $notifier->notifyCourseParticipants(
            $request->user(),
            $course,
            'assessment.updated',
            'Assessment updated',
            'An assessment was updated for '.$course->course_code.' · '.$course->section.'.',
            route('assessments.index', ['term' => $assessment->term, 'assessment' => $assessment->id], false),
        );

        return redirect()->route('assessments.index', [
            'term' => $assessment->term,
            'assessment' => $assessment->id,
        ])->with('success', 'Assessment details updated.');
    }

    public function saveScores(
        Request $request,
        Assessment $assessment,
        TransactionNotifier $notifier,
        ActivityLogger $activityLogger,
    ): RedirectResponse {
        $course = $this->currentCourse();
        $assessment = $course->assessments()->findOrFail($assessment->id);
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        abort_unless($assessment->term === $user->activeGradingPeriod(), 403);

        $data = $request->validate([
            'scores' => ['nullable', 'array'],
            'scores.*' => ['nullable', 'numeric', 'min:0', 'max:'.$assessment->max_score],
        ]);
        $scores = $data['scores'] ?? [];
        $submittedStudentIds = array_map('intval', array_keys($scores));

        DB::transaction(function () use ($course, $assessment, $scores, $submittedStudentIds): void {
            $lockedCourse = Course::query()->lockForUpdate()->findOrFail($course->id);
            $lockedAssessment = $lockedCourse->assessments()->lockForUpdate()->findOrFail($assessment->id);
            $studentIds = $lockedCourse->students()->pluck('id')->map(fn ($id): int => (int) $id)->all();

            if (array_diff($submittedStudentIds, $studentIds) !== []) {
                throw ValidationException::withMessages(['scores' => 'Scores included an unknown student.']);
            }

            $approvedChangeRequest = null;

            if ($lockedCourse->grades_submitted_at !== null) {
                $approvedChangeRequest = $lockedCourse->gradeChangeRequests()
                    ->where('status', GradeChangeRequest::STATUS_APPROVED)
                    ->lockForUpdate()
                    ->first();

                if ($approvedChangeRequest === null) {
                    throw ValidationException::withMessages(['scores' => 'Course grades have been submitted and are locked.']);
                }

                if ($approvedChangeRequest->assessments()->whereKey($lockedAssessment->id)->exists()) {
                    throw ValidationException::withMessages(['scores' => 'This assessment has already used its approved grade change.']);
                }

                $approvedStudentIds = $approvedChangeRequest->students()
                    ->pluck('students.id')
                    ->map(fn ($id): int => (int) $id)
                    ->all();

                if ($submittedStudentIds === [] || array_diff($submittedStudentIds, $approvedStudentIds) !== []) {
                    throw ValidationException::withMessages(['scores' => 'Only approved student scores can be changed while course grades are locked.']);
                }
            }

            foreach ($studentIds as $studentId) {
                $key = (string) $studentId;

                if (! array_key_exists($key, $scores) && ! array_key_exists($studentId, $scores)) {
                    continue;
                }

                $value = $scores[$studentId] ?? $scores[$key];

                if ($value === null || $value === '') {
                    if ($lockedCourse->grades_submitted_at !== null) {
                        throw ValidationException::withMessages([
                            'scores' => 'Previously submitted scores cannot be cleared. Enter a replacement score through the approved grade-change workflow.',
                        ]);
                    }

                    StudentScore::where('student_id', $studentId)
                        ->where('assessment_id', $lockedAssessment->id)
                        ->delete();

                    continue;
                }

                StudentScore::updateOrCreate(
                    ['student_id' => $studentId, 'assessment_id' => $lockedAssessment->id],
                    ['score' => $value]
                );
            }

            if ($approvedChangeRequest !== null) {
                $approvedChangeRequest->assessments()->attach($lockedAssessment->id, ['used_at' => now()]);
                $courseAssessmentIds = $lockedCourse->assessments()->pluck('id')->map(fn ($id): int => (int) $id)->all();
                $usedAssessmentIds = $approvedChangeRequest->assessments()
                    ->pluck('assessments.id')
                    ->map(fn ($id): int => (int) $id)
                    ->all();

                if (array_diff($courseAssessmentIds, $usedAssessmentIds) === []) {
                    $approvedChangeRequest->update(['status' => GradeChangeRequest::STATUS_CONSUMED]);
                }
            }
        });

        $studentNames = $course->students()
            ->whereKey($submittedStudentIds)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get()
            ->map(fn (Student $student): string => $student->fullName())
            ->all();
        $activityLogger->record(
            $request->user(),
            ActivityLog::CATEGORY_GRADES,
            'scores.saved',
            'Saved scores for '.$assessment->title.' in '.$course->course_code.' · '.$course->section.'.',
            $studentNames,
        );
        $notifier->notifyCourseParticipants(
            $request->user(),
            $course,
            'scores.saved',
            'Assessment scores saved',
            'Scores were saved for an assessment in '.$course->course_code.' · '.$course->section.'.',
            route('assessments.index', ['term' => $assessment->term, 'assessment' => $assessment->id], false),
        );

        return redirect()->route('assessments.index', [
            'term' => $assessment->term,
            'assessment' => $assessment->id,
        ])->with('success', 'Scores saved for '.$assessment->title.'.');
    }

    public function grades(Request $request, GradeCalculator $calculator): View
    {
        $course = $this->currentCourse();
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $term = $user->activeGradingPeriod();
        $students = $course->students()
            ->with(['course.assessments', 'scores.assessment'])
            ->orderBy('last_name')
            ->get();
        $rows = $students->map(function (Student $student) use ($calculator, $term): array {
            $result = $calculator->finalResult($student);
            $termEquivalent = $calculator->equivalent(
                $term === 'midterm' ? $result['midterm']['grade'] : $result['final_grade'],
                $term
            );

            return [
                'student' => $student,
                'result' => $result,
                'term_equivalent' => $termEquivalent,
                'remarks' => match ($student->status) {
                    'dropped' => 'Dropped',
                    'loa' => 'LOA',
                    default => $termEquivalent['remarks'],
                },
            ];
        });

        $activeRows = $rows->filter(fn (array $row): bool => $row['student']->status === 'active');

        return view('grades.index', compact('term', 'rows', 'activeRows', 'course'));
    }

    private function currentCourse(): Course
    {
        $course = request()->attributes->get('activeCourse');

        abort_unless($course instanceof Course, 404);

        return $course;
    }

    /**
     * @return array<string, string>
     */
    private function programOptions(): array
    {
        $options = [];

        foreach (config('prospectus.templates') as $program => $template) {
            $programConfig = require $template['config'];
            $options[$program] = $programConfig['header']['program'];
        }

        return $options;
    }
}
