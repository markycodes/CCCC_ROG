<?php

namespace App\Http\Controllers\Registrar;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Student;
use App\Services\GradeCalculator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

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
            'studentProgress' => $studentProgress,
        ]);
    }

    public function show(Student $student, GradeCalculator $calculator): View
    {
        $student->loadMissing('course');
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
        }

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
