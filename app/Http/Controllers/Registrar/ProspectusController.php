<?php

namespace App\Http\Controllers\Registrar;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\Student;
use App\Services\ActivityLogger;
use App\Services\GradeCalculator;
use App\Services\TransactionNotifier;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProspectusController extends Controller
{
    public function index(Request $request, GradeCalculator $calculator): View
    {
        $search = $request->query('q');
        $search = is_string($search) ? trim($search) : '';
        $programOptions = $this->programOptions();
        $selectedProgram = $request->query('program');
        $selectedProgram = is_string($selectedProgram) && array_key_exists($selectedProgram, $programOptions)
            ? $selectedProgram
            : '';
        $schoolYearOptions = Course::query()
            ->whereHas('students')
            ->distinct()
            ->orderByDesc('academic_year')
            ->pluck('academic_year')
            ->all();
        $selectedSchoolYear = $request->query('school_year');
        $selectedSchoolYear = is_string($selectedSchoolYear) && in_array($selectedSchoolYear, $schoolYearOptions, true)
            ? $selectedSchoolYear
            : '';
        $students = $this->studentRecordsQuery()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('student_number', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('first_name', 'like', "%{$search}%");
                });
            })
            ->when($selectedProgram !== '', fn (Builder $query) => $query->where('program', $selectedProgram))
            ->when($selectedSchoolYear !== '', fn (Builder $query) => $query->whereHas(
                'course',
                fn (Builder $query) => $query->where('academic_year', $selectedSchoolYear),
            ))
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(20)
            ->withQueryString();
        $enrollmentStatuses = $this->studentEnrollmentStatuses($students->pluck('student_number'));
        $studentProgress = [];
        $gradeRecordsByStudentNumber = $this->submittedCourseRecords($students->pluck('student_number')->all());

        foreach ($students as $studentRecord) {
            $template = $studentRecord->program !== null
                ? config('prospectus.templates.'.$studentRecord->program)
                : null;

            if ($template === null) {
                $studentProgress[$studentRecord->id] = ['completed' => 0, 'total' => 0, 'percent' => 0];

                continue;
            }

            $studentProgress[$studentRecord->id] = $this->studentProgress([
                'cfg' => require $template['config'],
                'courseGrades' => $this->courseGrades(
                    $gradeRecordsByStudentNumber->get($studentRecord->student_number, collect()),
                    $calculator,
                ),
            ]);
        }

        return view('registrar.checklist.index', [
            'students' => $students,
            'search' => $search,
            'programOptions' => $programOptions,
            'schoolYearOptions' => $schoolYearOptions,
            'selectedProgram' => $selectedProgram,
            'selectedSchoolYear' => $selectedSchoolYear,
            'enrollmentStatuses' => $enrollmentStatuses,
            'studentProgress' => $studentProgress,
            'teacherCourses' => Course::query()
                ->whereNotNull('teacher_id')
                ->with('teacher')
                ->orderBy('course_code')
                ->orderBy('section')
                ->get(),
        ]);
    }

    public function searchStudents(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('q', ''));

        $students = $this->studentRecordsQuery()
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('student_number', 'like', "%{$search}%")
                        ->orWhere('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('middle_initial', 'like', "%{$search}%");
                });
            })
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->limit(50)
            ->get();
        $assignedCoursesByStudentNumber = Student::query()
            ->whereIn('student_number', $students->pluck('student_number'))
            ->with('course.teacher')
            ->get()
            ->groupBy('student_number')
            ->map(fn (Collection $studentRecords): array => $studentRecords
                ->map(function (Student $studentRecord): ?array {
                    $course = $studentRecord->course;

                    if ($course === null) {
                        return null;
                    }

                    return [
                        'id' => $course->id,
                        'course_code' => $course->course_code,
                        'course_title' => $course->course_title,
                        'section' => $course->section,
                        'teacher_name' => $course->teacher?->name,
                    ];
                })
                ->filter()
                ->unique('id')
                ->values()
                ->all());

        return response()->json([
            'students' => $students->map(fn (Student $student): array => [
                'id' => $student->id,
                'label' => $student->fullName().' - '.$student->student_number,
                'assigned_courses' => $assignedCoursesByStudentNumber->get($student->student_number, []),
            ]),
        ]);
    }

    public function assign(
        Request $request,
        TransactionNotifier $notifier,
        ActivityLogger $activityLogger,
    ): RedirectResponse {
        $validated = $request->validate([
            'student_id' => ['required', 'integer', Rule::exists('students', 'id')],
            'course_id' => [
                'required',
                'integer',
                Rule::exists('courses', 'id')->where(fn ($query) => $query->whereNotNull('teacher_id')),
            ],
        ]);

        $student = Student::query()->findOrFail($validated['student_id']);
        $course = Course::query()->with('teacher')->findOrFail($validated['course_id']);
        $assignedStudent = DB::transaction(function () use ($student, $course): Student {
            $studentRecords = Student::query()
                ->where('student_number', $student->student_number)
                ->with('course')
                ->lockForUpdate()
                ->get();
            $sourceStudent = $studentRecords->firstWhere('id', $student->id);

            abort_unless($sourceStudent instanceof Student, 404);

            $courseCode = $this->normalizeCourseCode($course->course_code);
            $alreadyEnrolled = $studentRecords->contains(fn (Student $studentRecord): bool => $studentRecord->course !== null
                && $this->normalizeCourseCode($studentRecord->course->course_code) === $courseCode);

            if ($alreadyEnrolled) {
                throw ValidationException::withMessages([
                    'course_id' => "This student is already enrolled in this subject ({$course->course_code}).",
                ]);
            }

            $assignedStudent = $sourceStudent->replicate();
            $assignedStudent->course_id = $course->id;
            $assignedStudent->save();

            return $assignedStudent;
        });
        $course->load('teacher');

        $activityLogger->record(
            $request->user(),
            ActivityLog::CATEGORY_PROFILE,
            'student.teacher_assigned',
            'Assigned '.$assignedStudent->fullName().' to '.$course->course_code.' - '.$course->section.'.',
        );

        if ($course->teacher !== null) {
            $notifier->notifyUsers(
                [$course->teacher],
                'student.teacher_assigned',
                'Student assigned',
                $assignedStudent->fullName().' was assigned to your '.$course->course_code.' - '.$course->section.' class.',
                route('dashboard', [], false),
            );
        }

        return redirect()
            ->back()
            ->with('success', $assignedStudent->fullName().' was assigned to '.$course->teacher?->name.' for '.$course->course_code.' - '.$course->section.'.');
    }

    public function show(Student $student, GradeCalculator $calculator): View
    {
        $student->loadMissing('course');
        $assignedCourses = Student::query()
            ->where('student_number', $student->student_number)
            ->with('course.teacher')
            ->get()
            ->pluck('course')
            ->filter()
            ->unique('id')
            ->values();
        $assignedCourseCodes = $assignedCourses
            ->map(fn (Course $course): string => $this->normalizeCourseCode($course->course_code))
            ->all();
        $enrollmentStatus = $this->studentEnrollmentStatuses(collect([$student->student_number]))[$student->student_number]
            ?? 'not_enrolled';
        $data = $this->studentData($student, $calculator);
        $checklistCurriculum = array_map(
            function (array $year): array {
                return [
                    'name' => Str::title(strtolower($year['label'])),
                    'focus' => '',
                    'semesters' => array_map(
                        fn (array $semester): array => [
                            'name' => Str::title(strtolower($semester['label'])),
                            'courses' => array_map(
                                fn (array $course): array => [
                                    'code' => $course[0],
                                    'title' => $course[1],
                                    'units' => (int) $course[4],
                                ],
                                $semester['courses'],
                            ),
                        ],
                        $year['semesters'],
                    ),
                ];
            },
            $data['cfg']['curriculum'],
        );
        $completedCourseGrades = [];

        foreach ($checklistCurriculum as $year) {
            foreach ($year['semesters'] as $semester) {
                foreach ($semester['courses'] as $course) {
                    $grade = $data['courseGrades'][$this->normalizeCourseCode($course['code'])] ?? null;

                    if ($grade !== null) {
                        $completedCourseGrades[$course['code']] = [
                            'percentage_score' => (int) $grade['value'],
                            'grade' => $grade['point'],
                            'letter_grade' => $grade['letter'],
                            'passed' => $grade['passed'],
                        ];
                    }
                }
            }
        }

        $totalUnits = $this->totalUnits($data['cfg']);
        $studentRecords = $this->studentRecordsQuery()
            ->where('student_number', '!=', $student->student_number)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->limit(4)
            ->get()
            ->prepend($student);
        $studentRecordsCount = $this->studentRecordsQuery()->count();
        $programOptions = $this->programOptions();
        $studentProgress = [];

        foreach ($studentRecords as $studentRecord) {
            $recordData = $studentRecord->is($student)
                ? $data
                : ($studentRecord->program !== null && isset($programOptions[$studentRecord->program])
                    ? $this->studentData($studentRecord, $calculator)
                    : null);

            if ($recordData === null) {
                $studentProgress[$studentRecord->id] = ['completed' => 0, 'total' => 0, 'percent' => 0];

                continue;
            }

            $studentProgress[$studentRecord->id] = $this->studentProgress($recordData);
        }

        return view('registrar.checklist.show', [
            'student' => $student,
            'assignedCourses' => $assignedCourses,
            'assignedCourseCodes' => $assignedCourseCodes,
            'enrollmentStatus' => $enrollmentStatus,
            'programCode' => $student->program,
            'programName' => $data['cfg']['header']['program'],
            'curriculum' => $checklistCurriculum,
            'completedCourseGrades' => $completedCourseGrades,
            'totalUnits' => $totalUnits,
            'totalCourses' => $this->totalCourses($data['cfg']),
            'studentRecords' => $studentRecords,
            'studentRecordsCount' => $studentRecordsCount,
            'studentProgress' => $studentProgress,
            'programOptions' => $programOptions,
            'teacherCourses' => Course::query()
                ->whereNotNull('teacher_id')
                ->with('teacher')
                ->orderBy('course_code')
                ->orderBy('section')
                ->get(),
        ]);
    }

    public function preview(Student $student, GradeCalculator $calculator): Response
    {
        return $this->prospectusPdf($student, $calculator);
    }

    private function prospectusPdf(Student $student, GradeCalculator $calculator): Response
    {
        $data = $this->studentData($student, $calculator);
        $cfg = $data['cfg'];
        $logos = [];

        if (extension_loaded('gd')) {
            $logos = array_map(function (string $filename): array {
                $path = public_path('assets/img/'.$filename);
                [$width, $height] = getimagesize($path);

                return [
                    'src' => $path,
                    'w' => round(34 * $width / $height, 1),
                ];
            }, $cfg['logos']);
        } else {
            $logoFiles = [
                'partner-bagong-pilipinas.png' => 'bagongpilipinas.svg',
                'partner-ched.png' => 'bagongpilipinas.svg',
                'partner-catbalogan.png' => 'citycatba.svg',
                'cccc.png' => 'cccc.svg',
            ];
            $logos = array_map(function (string $filename) use ($logoFiles): array {
                $svgFilename = $logoFiles[$filename] ?? 'cccc.svg';

                return [
                    'src' => public_path('assets/img/'.$svgFilename),
                    'w' => 34,
                ];
            }, $cfg['logos']);
        }

        $logos = [];

        return Pdf::loadView($data['template']['view'].'.pdf', [
            'student' => $student,
            'programCode' => $student->program,
            'cfg' => $cfg,
            'logos' => $logos,
            'grandTotal' => $this->totalUnits($cfg),
            'forPdf' => true,
            'autoprint' => false,
            'courseGrades' => $data['courseGrades'],
        ])
            ->setPaper($cfg['paper'])
            ->stream('prospectus-'.$student->id.'.pdf');
    }

    /**
     * @return array{cfg: array, template: array, courseGrades: array<string, array>}
     */
    private function studentData(Student $student, GradeCalculator $calculator): array
    {
        abort_if($student->program === null, 404, 'A program must be assigned to this student before the checklist is available.');

        $template = config('prospectus.templates.'.$student->program);
        abort_if($template === null, 404);
        $cfg = require $template['config'];
        $records = $this->submittedCourseRecords([$student->student_number])
            ->get($student->student_number, collect());
        $courseGrades = $this->courseGrades($records, $calculator);

        foreach ($cfg['curriculum'] as &$year) {
            foreach ($year['semesters'] as &$semester) {
                foreach ($semester['courses'] as &$course) {
                    $grade = $courseGrades[$this->normalizeCourseCode($course[0])] ?? null;
                    $course[] = $grade['value'] ?? '';
                    $course[] = $grade['failing'] ?? false;
                }
                unset($course);
            }
            unset($semester);
        }
        unset($year);

        return [
            'cfg' => $cfg,
            'template' => $template,
            'courseGrades' => $courseGrades,
        ];
    }

    private function normalizeCourseCode(string $courseCode): string
    {
        return Str::upper((string) preg_replace('/\s+/', '', trim($courseCode)));
    }

    private function totalUnits(array $cfg): int
    {
        $total = 0;

        foreach ($cfg['curriculum'] as $year) {
            foreach ($year['semesters'] as $semester) {
                $total += array_sum(array_column($semester['courses'], 4));
            }
        }

        return $total;
    }

    private function totalCourses(array $cfg): int
    {
        $total = 0;

        foreach ($cfg['curriculum'] as $year) {
            foreach ($year['semesters'] as $semester) {
                $total += count($semester['courses']);
            }
        }

        return $total;
    }

    /**
     * @return array{completed: int, total: int, percent: int}
     */
    private function studentProgress(array $data): array
    {
        $completedCount = 0;

        foreach ($data['cfg']['curriculum'] as $year) {
            foreach ($year['semesters'] as $semester) {
                foreach ($semester['courses'] as $course) {
                    $grade = $data['courseGrades'][$this->normalizeCourseCode($course[0])] ?? null;

                    if ($grade !== null && $grade['passed']) {
                        $completedCount++;
                    }
                }
            }
        }

        $totalCourses = $this->totalCourses($data['cfg']);

        return [
            'completed' => $completedCount,
            'total' => $totalCourses,
            'percent' => $totalCourses > 0
                ? min(100, (int) round(($completedCount / $totalCourses) * 100))
                : 0,
        ];
    }

    /**
     * @param  array<int, string>  $studentNumbers
     * @return Collection<string, Collection<int, Student>>
     */
    private function submittedCourseRecords(array $studentNumbers): Collection
    {
        if ($studentNumbers === []) {
            return collect();
        }

        return Student::query()
            ->with(['course.assessments', 'scores'])
            ->whereIn('student_number', $studentNumbers)
            ->whereHas('course', fn (Builder $query) => $query->whereNotNull('grades_submitted_at'))
            ->orderByDesc('students.id')
            ->get()
            ->groupBy('student_number');
    }

    /**
     * @param  Collection<int, Student>  $records
     * @return array<string, array>
     */
    private function courseGrades(Collection $records, GradeCalculator $calculator): array
    {
        $courseGrades = [];

        foreach ($records as $record) {
            $courseCode = $this->normalizeCourseCode($record->course->course_code);

            if (array_key_exists($courseCode, $courseGrades)) {
                continue;
            }

            $result = $calculator->finalResult($record);
            $courseGrades[$courseCode] = [
                'value' => (string) $result['rounded_grade'],
                'point' => $result['point'],
                'letter' => $result['letter'],
                'passed' => $result['remarks'] === 'Passed',
                'failing' => $result['remarks'] !== 'Passed',
            ];
        }

        return $courseGrades;
    }

    private function studentRecordsQuery(): Builder
    {
        $representativeStudentIds = Student::query()
            ->selectRaw('COALESCE(MAX(CASE WHEN program IS NOT NULL THEN id END), MAX(id))')
            ->groupBy('student_number');

        return Student::query()
            ->with('course')
            ->whereIn('id', $representativeStudentIds);
    }

    /**
     * @param  Collection<int, string>  $studentNumbers
     * @return array<string, 'enrolled'|'for_enrollment'>
     */
    private function studentEnrollmentStatuses(Collection $studentNumbers): array
    {
        return Student::query()
            ->whereIn('student_number', $studentNumbers->unique())
            ->with('course:id,academic_year,semester,grades_submitted_at')
            ->get()
            ->filter(fn (Student $student): bool => $student->course instanceof Course)
            ->groupBy('student_number')
            ->map(function (Collection $studentRecords): string {
                $latestTermRecords = $studentRecords
                    ->groupBy(fn (Student $student): string => trim($student->course->academic_year).'|'.Str::lower(trim($student->course->semester)))
                    ->sortBy(fn (Collection $termRecords): string => $this->academicTermKey($termRecords->first()->course))
                    ->last();

                return $latestTermRecords->every(fn (Student $student): bool => $student->course->grades_submitted_at !== null)
                    ? 'for_enrollment'
                    : 'enrolled';
            })
            ->all();
    }

    private function academicTermKey(Course $course): string
    {
        preg_match('/\d{4}/', $course->academic_year, $academicYearMatches);
        $academicYear = (int) ($academicYearMatches[0] ?? 0);
        $semester = Str::lower(trim($course->semester));
        $semesterOrder = match (true) {
            preg_match('/\b(?:1st|first)\b/u', $semester) === 1 => 1,
            preg_match('/\b(?:2nd|second)\b/u', $semester) === 1 => 2,
            str_contains($semester, 'summer') => 3,
            default => 0,
        };

        return sprintf('%04d-%02d-%s', $academicYear, $semesterOrder, $semester);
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
