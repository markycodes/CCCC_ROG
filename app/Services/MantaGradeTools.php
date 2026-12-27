<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Assessment;
use App\Models\Course;
use App\Models\Student;
use App\Models\StudentScore;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MantaGradeTools
{
    private const MAX_DISPLAY_ROWS = 50;

    private const MAX_REPORT_ROWS = 500;

    private const CONFIRMATION_TTL_MINUTES = 10;

    public function __construct(
        private GradeCalculator $calculator,
        private ActivityLogger $activityLogger,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function definitions(): array
    {
        return [
            $this->functionTool(
                'list_students_by_status',
                'List students in the active class by roster status or database-configured grade status. At risk means a grade up to five points above the passing threshold.',
                [
                    'status' => [
                        'type' => 'string',
                        'enum' => ['active', 'dropped', 'loa', 'passed', 'failed', 'at_risk'],
                    ],
                ],
                ['status'],
            ),
            $this->functionTool(
                'get_student_grade',
                'Get the verified assignment, term, weighted grade, and pass status for one student in the active class. Use an exact student number or name.',
                [
                    'student_query' => ['type' => 'string'],
                ],
                ['student_query'],
            ),
            $this->functionTool(
                'get_class_summary',
                'Get verified active-student average, median, pass rate, failure count, and the passing threshold stored for the active class.',
                [],
                [],
            ),
            $this->functionTool(
                'update_student_grade',
                'Propose a score change for one student and assessment in the active class. This tool never saves a score; the teacher must confirm the exact proposal in the app.',
                [
                    'student_query' => ['type' => 'string'],
                    'assessment_query' => ['type' => 'string'],
                    'new_score' => ['type' => 'number'],
                ],
                ['student_query', 'assessment_query', 'new_score'],
            ),
            $this->functionTool(
                'export_grade_report',
                'Prepare a downloadable CSV report for the active class, filtered by roster or grade status.',
                [
                    'status' => [
                        'type' => 'string',
                        'enum' => ['all', 'active', 'dropped', 'loa', 'passed', 'failed', 'at_risk'],
                    ],
                ],
                ['status'],
            ),
        ];
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array{tool_output: string, display?: array<string, mixed>, confirmation?: array<string, mixed>}
     */
    public function execute(User $user, string $toolName, array $arguments): array
    {
        if (! $user->isTeacher()) {
            return $this->toolOutput(['error' => 'Grading tools are only available in the teacher workspace.']);
        }

        $course = $this->activeCourse($user);

        if ($course === null) {
            return $this->toolOutput(['error' => 'No course is assigned to this teacher account.']);
        }

        try {
            return match ($toolName) {
                'list_students_by_status' => $this->listStudents($user, $course, $arguments),
                'get_student_grade' => $this->getStudentGrade($user, $course, $arguments),
                'get_class_summary' => $this->getClassSummary($user, $course, $arguments),
                'update_student_grade' => $this->proposeGradeUpdate($user, $course, $arguments),
                'export_grade_report' => $this->exportGradeReport($user, $course, $arguments),
                default => $this->toolOutput(['error' => 'That tool is not available.']),
            };
        } catch (ValidationException $exception) {
            return $this->toolOutput([
                'error' => collect($exception->errors())->flatten()->first() ?? 'The tool arguments were invalid.',
            ]);
        }
    }

    /**
     * @return array{answer: string}
     */
    public function confirmGradeUpdate(User $user, string $confirmationId): array
    {
        abort_unless($user->isTeacher(), 403);

        $pending = session('manta.pending_grade_change');
        abort_unless(
            is_array($pending)
                && is_string($pending['confirmation_id'] ?? null)
                && hash_equals($pending['confirmation_id'], $confirmationId)
                && (int) ($pending['user_id'] ?? 0) === $user->id,
            404,
        );

        if ((int) ($pending['expires_at'] ?? 0) < now()->timestamp) {
            session()->forget('manta.pending_grade_change');

            throw ValidationException::withMessages([
                'confirmation_id' => 'This grade change proposal expired. Ask Manta to prepare it again.',
            ]);
        }

        $course = $this->activeCourse($user);

        if ($course === null || $course->id !== (int) ($pending['course_id'] ?? 0)) {
            session()->forget('manta.pending_grade_change');

            throw ValidationException::withMessages([
                'confirmation_id' => 'The active class changed. Ask Manta to prepare the grade change again.',
            ]);
        }

        try {
            $result = DB::transaction(function () use ($user, $pending, $course): array {
                $lockedCourse = Course::query()
                    ->whereBelongsTo($user, 'teacher')
                    ->lockForUpdate()
                    ->findOrFail($course->id);

                if ($lockedCourse->grades_submitted_at !== null) {
                    throw ValidationException::withMessages([
                        'confirmation_id' => 'Submitted course grades are locked. Use the approved grade-change workflow instead.',
                    ]);
                }

                $assessment = $lockedCourse->assessments()->lockForUpdate()->findOrFail((int) $pending['assessment_id']);
                $student = $lockedCourse->students()->lockForUpdate()->findOrFail((int) $pending['student_id']);

                if ($assessment->term !== $user->activeGradingPeriod()) {
                    throw ValidationException::withMessages([
                        'confirmation_id' => 'The assessment is not in your active grading period.',
                    ]);
                }

                $currentScore = StudentScore::query()
                    ->where('student_id', $student->id)
                    ->where('assessment_id', $assessment->id)
                    ->lockForUpdate()
                    ->value('score');
                $expectedScore = $pending['old_score'];

                if (! $this->scoresMatch($currentScore, $expectedScore)) {
                    throw ValidationException::withMessages([
                        'confirmation_id' => 'This score changed after the proposal was prepared. Ask Manta to review the latest score.',
                    ]);
                }

                $newScore = (float) $pending['new_score'];
                validator(
                    ['score' => $newScore],
                    ['score' => ['required', 'numeric', 'min:0', 'max:'.$assessment->max_score]],
                )->validate();

                StudentScore::updateOrCreate(
                    ['student_id' => $student->id, 'assessment_id' => $assessment->id],
                    ['score' => $newScore],
                );

                $this->activityLogger->record(
                    $user,
                    ActivityLog::CATEGORY_GRADES,
                    'manta.grade_update.confirmed',
                    sprintf(
                        'Confirmed an AI-assisted score update for %s in %s · %s, assessment %s: %s to %s.',
                        $student->fullName(),
                        $lockedCourse->course_code,
                        $lockedCourse->section,
                        $assessment->title,
                        $expectedScore === null ? 'not entered' : number_format((float) $expectedScore, 2),
                        number_format($newScore, 2),
                    ),
                    [$student->fullName()],
                );

                return [
                    'answer' => sprintf(
                        'Confirmed. %s’s score for %s is now %s out of %s.',
                        $student->fullName(),
                        $assessment->title,
                        number_format($newScore, 2),
                        number_format((float) $assessment->max_score, 2),
                    ),
                ];
            });
        } catch (ValidationException $exception) {
            session()->forget('manta.pending_grade_change');

            throw $exception;
        }

        session()->forget('manta.pending_grade_change');

        return $result;
    }

    public function cancelGradeUpdate(User $user, string $confirmationId): void
    {
        abort_unless($user->isTeacher(), 403);

        $pending = session('manta.pending_grade_change');

        abort_unless(
            is_array($pending)
                && is_string($pending['confirmation_id'] ?? null)
                && hash_equals($pending['confirmation_id'], $confirmationId)
                && (int) ($pending['user_id'] ?? 0) === $user->id,
            404,
        );

        $this->activityLogger->record(
            $user,
            ActivityLog::CATEGORY_GRADES,
            'manta.grade_update.cancelled',
            'Cancelled an AI-assisted grade update proposal.',
            [is_string($pending['student_name'] ?? null) ? $pending['student_name'] : ''],
        );

        session()->forget('manta.pending_grade_change');
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    private function listStudents(User $user, Course $course, array $arguments): array
    {
        $data = Validator::make($arguments, [
            'status' => ['required', 'string', 'in:active,dropped,loa,passed,failed,at_risk'],
        ])->validate();
        $threshold = (float) $course->passing_threshold;
        $students = $this->classStudents($course);
        $rows = $students
            ->map(fn (Student $student): array => $this->studentGradeRow($student, $threshold))
            ->filter(fn (array $row): bool => $this->matchesStatus($row, $data['status'], $threshold))
            ->values();
        $shownRows = $rows->take(self::MAX_DISPLAY_ROWS);
        $display = [
            'type' => 'table',
            'title' => 'Students · '.$course->course_code.' · '.$course->section,
            'columns' => ['Student', 'Student number', 'Final grade', 'Status'],
            'rows' => $shownRows->map(fn (array $row): array => [
                $row['name'],
                $row['student_number'],
                $row['grade'] === null ? '—' : number_format($row['grade'], 1).'%',
                $row['status'],
            ])->all(),
            'truncated' => $rows->count() > $shownRows->count(),
        ];

        $this->logRead($user, $course, 'list_students_by_status', $shownRows->pluck('name')->all());

        return [
            ...$this->toolOutput([
                'course' => $course->course_code.' · '.$course->section,
                'passing_threshold' => $threshold,
                'status' => $data['status'],
                'total_count' => $rows->count(),
                'students' => $shownRows->all(),
            ]),
            'display' => $display,
        ];
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    private function getStudentGrade(User $user, Course $course, array $arguments): array
    {
        $data = Validator::make($arguments, [
            'student_query' => ['required', 'string', 'min:1', 'max:120'],
        ])->validate();
        [$student, $matches] = $this->findStudent($course, $data['student_query']);

        if ($student === null) {
            return $this->toolOutput([
                'error' => $matches->isEmpty()
                    ? 'No student in the active class matches that name or student number.'
                    : 'More than one student matches. Ask the teacher to use the exact student number.',
                'matches' => $matches->take(10)->map(fn (Student $match): array => [
                    'name' => $match->fullName(),
                    'student_number' => $match->student_number,
                ])->all(),
            ]);
        }

        $student->setRelation('course', $course->loadMissing('assessments'));
        $scores = $student->scores->keyBy('assessment_id');
        $result = $this->calculator->finalResult($student);
        $threshold = (float) $course->passing_threshold;
        $hasScores = $student->scores->contains(fn (StudentScore $score): bool => $score->score !== null);
        $finalGrade = $hasScores ? $result['final_grade'] : null;
        $gradeStatus = $finalGrade === null
            ? 'Not graded'
            : ($finalGrade >= $threshold ? 'Passed' : 'Failed');
        $assessmentRows = $course->assessments
            ->sortBy(fn (Assessment $assessment): array => [$assessment->term, $assessment->position, $assessment->id])
            ->map(fn (Assessment $assessment): array => [
                $assessment->title,
                ucfirst($assessment->term),
                ucfirst(str_replace('_', ' ', $assessment->category)),
                ($scores->get($assessment->id)?->score === null ? '—' : number_format((float) $scores->get($assessment->id)->score, 2))
                    .' / '.number_format((float) $assessment->max_score, 2),
            ])->values()->all();
        $this->logRead($user, $course, 'get_student_grade', [$student->fullName()]);

        return [
            ...$this->toolOutput([
                'student' => $student->fullName(),
                'student_number' => $student->student_number,
                'course' => $course->course_code.' · '.$course->section,
                'passing_threshold' => $threshold,
                'midterm_grade' => $hasScores ? round($result['midterm']['grade'], 2) : null,
                'pre_final_grade' => $hasScores ? round($result['pre_final']['grade'], 2) : null,
                'final_grade' => $finalGrade === null ? null : round($finalGrade, 2),
                'status' => $gradeStatus,
                'assessment_rows' => $assessmentRows,
            ]),
            'display' => [
                'type' => 'table',
                'title' => $student->fullName().' · '.$course->course_code.' · '.$course->section,
                'summary' => sprintf(
                    '%s · %s · passing threshold: %s%%',
                    $finalGrade === null ? 'No scores entered' : 'Final grade: '.number_format($finalGrade, 1).'%',
                    $gradeStatus,
                    number_format($threshold, 1),
                ),
                'columns' => ['Assessment', 'Period', 'Category', 'Score / maximum'],
                'rows' => $assessmentRows,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    private function getClassSummary(User $user, Course $course, array $arguments): array
    {
        Validator::make($arguments, [])->validate();
        $threshold = (float) $course->passing_threshold;
        $activeRows = $this->classStudents($course)
            ->where('status', 'active')
            ->map(fn (Student $student): array => $this->studentGradeRow($student, $threshold));
        $grades = $activeRows->pluck('grade')->filter(fn (?float $grade): bool => $grade !== null)->sort()->values();
        $count = $grades->count();
        $median = $count === 0
            ? null
            : ($count % 2 === 1
                ? $grades->get(intdiv($count, 2))
                : ($grades->get(intdiv($count, 2) - 1) + $grades->get(intdiv($count, 2))) / 2);
        $passingCount = $grades->filter(fn (float $grade): bool => $grade >= $threshold)->count();
        $failedCount = $count - $passingCount;
        $average = $count > 0 ? $grades->avg() : null;
        $passRate = $count > 0 ? ($passingCount / $count) * 100 : null;

        $this->logRead($user, $course, 'get_class_summary');

        $metrics = [
            ['Active students', $activeRows->count()],
            ['Graded students', $count],
            ['Average final grade', $average === null ? 'No grades yet' : number_format($average, 1).'%'],
            ['Median final grade', $median === null ? 'No grades yet' : number_format($median, 1).'%'],
            ['Pass rate', $passRate === null ? 'No grades yet' : number_format($passRate, 1).'%'],
            ['Below passing', $failedCount],
            ['Passing threshold', number_format($threshold, 1).'%'],
        ];

        return [
            ...$this->toolOutput([
                'course' => $course->course_code.' · '.$course->section,
                'active_student_count' => $activeRows->count(),
                'graded_student_count' => $count,
                'average' => $average === null ? null : round($average, 2),
                'median' => $median === null ? null : round($median, 2),
                'pass_rate' => $passRate === null ? null : round($passRate, 2),
                'failure_count' => $failedCount,
                'passing_threshold' => $threshold,
            ]),
            'display' => [
                'type' => 'metrics',
                'title' => 'Class summary · '.$course->course_code.' · '.$course->section,
                'metrics' => $metrics,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    private function proposeGradeUpdate(User $user, Course $course, array $arguments): array
    {
        $existingProposal = session('manta.pending_grade_change');

        if (is_array($existingProposal) && (int) ($existingProposal['expires_at'] ?? 0) >= now()->timestamp) {
            return $this->toolOutput(['error' => 'A grade change is already awaiting teacher confirmation. Confirm or cancel it first.']);
        }

        $data = Validator::make($arguments, [
            'student_query' => ['required', 'string', 'min:1', 'max:120'],
            'assessment_query' => ['required', 'string', 'min:1', 'max:180'],
            'new_score' => ['required', 'numeric', 'min:0'],
        ])->validate();
        [$student, $matches] = $this->findStudent($course, $data['student_query']);

        if ($student === null) {
            return $this->toolOutput([
                'error' => $matches->isEmpty()
                    ? 'No student in the active class matches that name or student number.'
                    : 'More than one student matches. Use the exact student number.',
            ]);
        }

        $assessmentQuery = mb_strtolower(trim($data['assessment_query']));
        $assessmentMatches = $course->assessments()
            ->where(function ($query) use ($data, $assessmentQuery): void {
                if (ctype_digit($data['assessment_query'])) {
                    $query->whereKey((int) $data['assessment_query']);
                }

                $query->orWhereRaw('LOWER(title) = ?', [$assessmentQuery]);
            })
            ->get();

        if ($assessmentMatches->count() !== 1) {
            return $this->toolOutput([
                'error' => $assessmentMatches->isEmpty()
                    ? 'No assessment in the active class matches that title or ID.'
                    : 'More than one assessment matches. Use the exact assessment title.',
            ]);
        }

        /** @var Assessment $assessment */
        $assessment = $assessmentMatches->first();

        if ($assessment->term !== $user->activeGradingPeriod()) {
            return $this->toolOutput([
                'error' => 'The assessment is outside your active grading period. Change the active period before requesting this update.',
            ]);
        }

        if ($course->grades_submitted_at !== null) {
            return $this->toolOutput([
                'error' => 'Submitted course grades are locked. Use the approved grade-change workflow instead.',
            ]);
        }

        $newScore = (float) $data['new_score'];
        validator(
            ['score' => $newScore],
            ['score' => ['required', 'numeric', 'min:0', 'max:'.$assessment->max_score]],
        )->validate();

        $oldScore = $student->scores->firstWhere('assessment_id', $assessment->id)?->score;
        $confirmationId = (string) Str::uuid();
        $pending = [
            'confirmation_id' => $confirmationId,
            'user_id' => $user->id,
            'course_id' => $course->id,
            'student_id' => $student->id,
            'student_name' => $student->fullName(),
            'assessment_id' => $assessment->id,
            'assessment_title' => $assessment->title,
            'old_score' => $oldScore === null ? null : (float) $oldScore,
            'new_score' => $newScore,
            'expires_at' => now()->addMinutes(self::CONFIRMATION_TTL_MINUTES)->timestamp,
        ];
        session()->put('manta.pending_grade_change', $pending);
        $this->activityLogger->record(
            $user,
            ActivityLog::CATEGORY_GRADES,
            'manta.grade_update.proposed',
            sprintf(
                'Prepared an AI-assisted score update for %s in %s · %s, assessment %s: %s to %s; awaiting confirmation.',
                $student->fullName(),
                $course->course_code,
                $course->section,
                $assessment->title,
                $oldScore === null ? 'not entered' : number_format((float) $oldScore, 2),
                number_format($newScore, 2),
            ),
            [$student->fullName()],
        );

        $confirmation = [
            'confirmation_id' => $confirmationId,
            'student' => $student->fullName(),
            'assessment' => $assessment->title,
            'old_score' => $oldScore === null ? null : (float) $oldScore,
            'new_score' => $newScore,
            'maximum_score' => (float) $assessment->max_score,
        ];

        return [
            ...$this->toolOutput([
                'status' => 'awaiting_teacher_confirmation',
                'student' => $student->fullName(),
                'assessment' => $assessment->title,
                'old_score' => $oldScore,
                'new_score' => $newScore,
            ]),
            'confirmation' => $confirmation,
        ];
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    private function exportGradeReport(User $user, Course $course, array $arguments): array
    {
        $data = Validator::make($arguments, [
            'status' => ['required', 'string', 'in:all,active,dropped,loa,passed,failed,at_risk'],
        ])->validate();
        $threshold = (float) $course->passing_threshold;
        $allRows = $this->classStudents($course)
            ->map(fn (Student $student): array => $this->studentGradeRow($student, $threshold))
            ->filter(fn (array $row): bool => $data['status'] === 'all'
                || $this->matchesStatus($row, $data['status'], $threshold))
            ->values();
        $rows = $allRows->take(self::MAX_REPORT_ROWS);
        $truncated = $allRows->count() > self::MAX_REPORT_ROWS;
        $reportRows = $rows->map(fn (array $row): array => [
            $row['name'],
            $row['student_number'],
            $row['grade'] === null ? '' : number_format($row['grade'], 2),
            $row['status'],
        ])->all();

        $this->logRead($user, $course, 'export_grade_report', $rows->pluck('name')->all());

        return [
            ...$this->toolOutput([
                'course' => $course->course_code.' · '.$course->section,
                'filter' => $data['status'],
                'passing_threshold' => $threshold,
                'row_count' => $allRows->count(),
                'truncated' => $truncated,
            ]),
            'display' => [
                'type' => 'table',
                'title' => 'Grade report · '.$course->course_code.' · '.$course->section,
                'columns' => ['Student', 'Student number', 'Final grade (%)', 'Status'],
                'rows' => $reportRows,
                'download' => true,
                'truncated' => $truncated,
            ],
        ];
    }

    /**
     * @return Collection<int, Student>
     */
    private function classStudents(Course $course): Collection
    {
        $course->loadMissing('assessments');
        $assessmentIds = $course->assessments->modelKeys();

        return $course->students()
            ->with(['scores' => fn ($query) => $query->whereIn('assessment_id', $assessmentIds)])
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get()
            ->each(fn (Student $student) => $student->setRelation('course', $course));
    }

    /**
     * @return array{0: ?Student, 1: Collection<int, Student>}
     */
    private function findStudent(Course $course, string $query): array
    {
        $normalizedQuery = $this->normalize($query);
        $matches = $this->classStudents($course)->filter(function (Student $student) use ($normalizedQuery, $query): bool {
            return strcasecmp($student->student_number, trim($query)) === 0
                || $this->normalize($student->fullName()) === $normalizedQuery;
        })->values();

        return [$matches->count() === 1 ? $matches->first() : null, $matches];
    }

    /**
     * @return array{name: string, student_number: string, grade: ?float, status: string}
     */
    private function studentGradeRow(Student $student, float $threshold): array
    {
        $hasScores = $student->scores->contains(fn (StudentScore $score): bool => $score->score !== null);
        $grade = $student->status === 'active' && $hasScores
            ? $this->calculator->finalResult($student)['final_grade']
            : null;
        $status = match ($student->status) {
            'dropped' => 'Dropped',
            'loa' => 'On leave',
            default => $grade === null ? 'Not graded' : ($grade >= $threshold ? 'Passed' : 'Failed'),
        };

        return [
            'name' => $student->fullName(),
            'student_number' => $student->student_number,
            'grade' => $grade,
            'status' => $status,
            'roster_status' => $student->status,
        ];
    }

    /**
     * @param  array{name: string, student_number: string, grade: ?float, status: string, roster_status: string}  $row
     */
    private function matchesStatus(array $row, string $status, float $threshold): bool
    {
        if (in_array($status, ['active', 'dropped', 'loa'], true)) {
            return $row['roster_status'] === $status;
        }

        if ($row['roster_status'] !== 'active' || $row['grade'] === null) {
            return false;
        }

        return match ($status) {
            'passed' => $row['grade'] >= $threshold,
            'failed' => $row['grade'] < $threshold,
            'at_risk' => $row['grade'] >= $threshold && $row['grade'] < min(100, $threshold + 5),
            default => false,
        };
    }

    private function activeCourse(User $user): ?Course
    {
        $courseId = session('active_course_id');

        if (is_numeric($courseId)) {
            $course = $user->courses()->find((int) $courseId);

            if ($course instanceof Course) {
                return $course;
            }
        }

        return $user->courses()->orderBy('id')->first();
    }

    private function logRead(User $user, Course $course, string $toolName, array $studentNames = []): void
    {
        $this->activityLogger->record(
            $user,
            ActivityLog::CATEGORY_GRADES,
            'manta.tool.'.$toolName,
            'Manta used '.$toolName.' for '.$course->course_code.' · '.$course->section.'.',
            array_slice($studentNames, 0, 100),
        );
    }

    private function normalize(string $value): string
    {
        return mb_strtolower(trim(preg_replace('/[^\pL\pN]+/u', ' ', $value) ?? $value));
    }

    /**
     * @param  array<string, mixed>  $value
     * @return array{tool_output: string}
     */
    private function toolOutput(array $value): array
    {
        return [
            'tool_output' => json_encode($value, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) ?: '{"error":"Tool output could not be encoded."}',
        ];
    }

    /**
     * @param  array<string, array<string, mixed>>  $properties
     * @param  list<string>  $required
     * @return array<string, mixed>
     */
    private function functionTool(string $name, string $description, array $properties, array $required): array
    {
        return [
            'type' => 'function',
            'function' => [
                'name' => $name,
                'description' => $description,
                'strict' => true,
                'parameters' => [
                    'type' => 'object',
                    'properties' => $properties,
                    'required' => $required,
                    'additionalProperties' => false,
                ],
            ],
        ];
    }

    private function scoresMatch(mixed $currentScore, mixed $expectedScore): bool
    {
        if ($currentScore === null || $expectedScore === null) {
            return $currentScore === null && $expectedScore === null;
        }

        return number_format((float) $currentScore, 2, '.', '')
            === number_format((float) $expectedScore, 2, '.', '');
    }
}
