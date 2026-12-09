<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\AttendanceSession;
use App\Models\Course;
use App\Models\Student;
use App\Models\StudentScore;
use App\Models\User;
use App\Services\AttendanceCalculator;
use App\Services\GradeCalculator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

class WorkbookSheetController extends Controller
{
    private const ACADEMIC_YEAR_START_MONTH = 8;

    private const SHEETS = [
        'student-names' => [
            'title' => 'Student Names',
            'description' => 'Student roster and identification details.',
            'formula' => 'Student numbers and names come from the roster. Absences uses the semester-wide midterm absence total; zero values are blank.',
            'sections' => [
                ['title' => 'Student roster', 'columns' => ['No.', 'Student No.', 'Last Name', 'First Name', 'MI', 'Signature', 'Absences']],
            ],
        ],
        'attendance-record' => [
            'title' => 'Attendance Record',
            'description' => 'Daily attendance entries and term absence totals.',
            'formula' => 'Total MT = sum of midterm absences; Total FN = sum of final-term absences. Midterm attendance = 100 - Total MT / 0.18; Finals attendance = 100 - Total FN / 0.36.',
            'sections' => [
                ['title' => 'Attendance register', 'columns' => ['No.', 'Student No.', 'Last Name', 'First Name', 'MI', 'Attendance date', 'Total MT', 'Total FN', 'Midterm', 'Finals']],
            ],
        ],
        'performance-tasks' => [
            'title' => 'Performance Tasks',
            'description' => 'Midterm and final performance-task scores and weighted points.',
            'formula' => 'Term total = sum of task scores. Percent = 50 + (earned points / maximum points * 50). Weighted points = percent * 0.30.',
            'sections' => [
                ['title' => 'Performance-task scores', 'columns' => ['No.', 'Student No.', 'Last Name', 'First Name', 'MI', 'Midterm task scores', 'Midterm total', 'Midterm percent', 'Midterm points', 'Final task scores', 'Final total', 'Final percent', 'Final points']],
            ],
        ],
        'written-works' => [
            'title' => 'Written Works',
            'description' => 'Midterm and final written-work scores and weighted points.',
            'formula' => 'Term total = sum of written-work scores. Percent = 50 + (earned points / maximum points * 50). Weighted points = percent * 0.30.',
            'sections' => [
                ['title' => 'Written-work scores', 'columns' => ['No.', 'Student No.', 'Last Name', 'First Name', 'MI', 'Midterm work scores', 'Midterm total', 'Midterm percent', 'Midterm points', 'Final work scores', 'Final total', 'Final percent', 'Final points']],
            ],
        ],
        'major-exams' => [
            'title' => 'Major Exams',
            'description' => 'Major-exam and final-output score records.',
            'formula' => 'Exam percent = 50 + (score / maximum points * 50). Weighted points use 0.40 for midterm exams, 0.15 for final exams, and 0.25 for final output; final-output maximum is 25.',
            'sections' => [
                ['title' => 'Exam scores', 'columns' => ['No.', 'Student No.', 'Last Name', 'First Name', 'MI', 'Midterm exam score', 'Midterm %', 'Final exam score', 'Final %', 'Final output', 'Final output %']],
            ],
        ],
        'grading-sheet-midterm' => [
            'title' => 'Grading Sheet (MIDTERM)',
            'description' => 'Weighted midterm grade calculation and term results.',
            'formula' => 'Midterm grade = written percent * 0.30 + performance percent * 0.30 + major-exam percent * 0.40.',
            'sections' => [
                ['title' => 'Midterm grade results', 'columns' => ['No.', 'Student No.', 'Last Name', 'First Name', 'MI', 'Written works %', 'Written works points', 'Performance tasks %', 'Performance tasks points', 'Major exam score', 'Major exam %', 'Major exam points', 'Midterm grade', 'Point equivalent', 'Letter equivalent', 'Remarks']],
            ],
        ],
        'rog-midterm-grade' => [
            'title' => 'ROG MIDTERM Grade',
            'description' => 'Midterm grade conversion scale and student grade report.',
            'formula' => 'Round grades to the nearest whole number: 98-100 = 4/A+, 95-97 = 3.75/A, 92-94 = 3.5/A-, 89-91 = 3.25/B+, 86-88 = 3/B, 83-85 = 2.75/B-, 79-82 = 2.5/C+, 76-78 = 2.25/C, 75 = 2/C-, and below 75 = 1/D. Remarks are Passed at 74.5 or higher, AD - LOA at 25 or lower, and Failed otherwise.',
            'sections' => [
                ['title' => 'Grade conversion scale', 'columns' => ['Grade range', 'Point equivalent', 'Letter equivalent']],
                ['title' => 'Midterm grade report', 'columns' => ['No.', 'Student No.', 'Last Name', 'First Name', 'MI', 'Midterm grade', 'Point equivalent', 'Letter equivalent', 'Remarks']],
            ],
        ],
        'grading-sheet-finals' => [
            'title' => 'Grading Sheet FINALS',
            'description' => 'Final-grade calculations and end-of-term results.',
            'formula' => 'Pre-final = written percent * 0.30 + performance percent * 0.30 + major-exam percent * 0.15 + final-output percent * 0.25. Final grade = pre-final * 0.60 + midterm grade * 0.40.',
            'sections' => [
                ['title' => 'Final grade results', 'columns' => ['No.', 'Student No.', 'Last Name', 'First Name', 'MI', 'Written activities %', 'Written activities points', 'Performance %', 'Performance points', 'Major exam score', 'Major exam %', 'Major exam points', 'Final output score', 'Final output %', 'Final output points', 'Pre-final grade', 'Midterm grade', 'Final grade', 'Point equivalent', 'Letter equivalent', 'Remarks']],
            ],
        ],
        'rog-final-grade' => [
            'title' => 'ROG FINAL Grade',
            'description' => 'Final grade conversion scale and final grade report.',
            'formula' => 'Use the same rounded-grade ranges as midterm, but grades below 69.5 are UD before the source formula checks its LOA threshold.',
            'sections' => [
                ['title' => 'Grade conversion scale', 'columns' => ['Grade range', 'Point equivalent', 'Letter equivalent']],
                ['title' => 'Final grade report', 'columns' => ['No.', 'Student No.', 'Last Name', 'First Name', 'MI', 'Midterm grade', 'Final grade', 'Point equivalent', 'Letter equivalent', 'Remarks']],
            ],
        ],
    ];

    public function index(
        Request $request,
        GradeCalculator $gradeCalculator,
        AttendanceCalculator $attendanceCalculator,
    ): View {
        return view('workbook.index', $this->viewData($request, $gradeCalculator, $attendanceCalculator));
    }

    public function show(
        Request $request,
        string $sheet,
        GradeCalculator $gradeCalculator,
        AttendanceCalculator $attendanceCalculator,
    ): View {
        abort_unless(isset(self::SHEETS[$sheet]), 404);
        $data = $this->viewData($request, $gradeCalculator, $attendanceCalculator);

        return view('workbook.show', array_merge($data, $this->sheetViewData($sheet, $data)));
    }

    public function preview(
        Request $request,
        string $sheet,
        GradeCalculator $gradeCalculator,
        AttendanceCalculator $attendanceCalculator,
    ): Response {
        abort_unless(isset(self::SHEETS[$sheet]), 404);
        $data = $this->viewData($request, $gradeCalculator, $attendanceCalculator);
        $viewData = array_merge($data, $this->sheetViewData($sheet, $data));
        $templateView = 'workbook.templates.'.$sheet;

        if (! view()->exists($templateView)) {
            $templateView = 'workbook.templates.blank';
        }

        if ($sheet === 'attendance-record') {
            $viewData['attendanceSessions'] = $this->attendanceSessions(
                $data['course'] instanceof Course ? $data['course'] : null,
                $data['dateFrom'],
                $data['dateTo'],
            );
        }

        $paperSize = match ($sheet) {
            'grading-sheet-midterm', 'grading-sheet-finals' => [0, 0, 936, 612],
            'attendance-record', 'performance-tasks', 'written-works' => [0, 0, 936, 612],
            default => [0, 0, 612, 936],
        };

        return Pdf::loadView($templateView, $viewData)
            ->setPaper($paperSize)
            ->stream($sheet.'.pdf');
    }

    /**
     * @return Collection<int, AttendanceSession>
     */
    private function attendanceSessions(?Course $course, ?string $dateFrom, ?string $dateTo): Collection
    {
        if (! $course instanceof Course) {
            return collect();
        }

        $sessions = $course->attendanceSessions();

        if ($dateFrom !== null) {
            $sessions->whereDate('date', '>=', $dateFrom);
        }

        if ($dateTo !== null) {
            $sessions->whereDate('date', '<=', $dateTo);
        }

        return $sessions->orderBy('date')->get();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{sheetSlug: string, sheet: array<string, mixed>}
     */
    private function sheetViewData(string $sheetSlug, array $data): array
    {
        return [
            'sheetSlug' => $sheetSlug,
            'sheet' => array_merge(self::SHEETS[$sheetSlug], [
                'sections' => collect(self::SHEETS[$sheetSlug]['sections'])
                    ->values()
                    ->map(fn (array $section, int $index): array => array_merge($section, [
                        'rows' => $data['sheetRows'][$sheetSlug][$index] ?? [],
                    ]))
                    ->all(),
            ]),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function viewData(
        Request $request,
        GradeCalculator $gradeCalculator,
        AttendanceCalculator $attendanceCalculator,
    ): array {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $isAdmin = $user->isAdmin();
        $isOversight = $user->isProgramHead()
            || $user->isRegistrar()
            || $user->isDean()
            || $user->isMis();
        $availableCourses = Course::query()
            ->with('teacher')
            ->when($isOversight, function (Builder $query) use ($user): void {
                $query->whereHas('teacher', function (Builder $teacher) use ($user): void {
                    $teacher->withRole(User::ROLE_TEACHER);

                    if ($user->isProgramHead()) {
                        $teacher->whereBelongsTo($user, 'programHead');
                    }
                });
            })
            ->when($user->isTeacher(), fn (Builder $query): Builder => $query->whereBelongsTo($user, 'teacher'))
            ->orderBy('course_title')
            ->orderBy('section')
            ->get();
        $currentAcademicYear = $this->currentAcademicYear();
        $academicYears = $availableCourses->pluck('academic_year')
            ->push($currentAcademicYear)
            ->unique()
            ->sortDesc()
            ->values();
        $dateToRules = ['nullable', 'date_format:Y-m-d'];

        if ($request->filled('date_from')) {
            $dateToRules[] = 'after_or_equal:date_from';
        }

        $filters = $request->validate([
            'course' => ['nullable', 'integer'],
            'year' => ['nullable', 'string', 'max:20', Rule::in(array_merge($academicYears->all(), ['all']))],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => $dateToRules,
        ]);
        $academicYear = $filters['year'] ?? $currentAcademicYear;

        if ($academicYear === 'all') {
            $academicYear = null;
        }

        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;
        /** @var Collection<int, Course> $courses */
        $courses = $academicYear === null
            ? $availableCourses
            : $availableCourses->where('academic_year', $academicYear)->values();
        $course = $this->selectedCourse($availableCourses, $courses, $request, $academicYear);

        if ($course instanceof Course) {
            $assessments = $course->assessments();

            if ($dateFrom !== null) {
                $assessments->whereDate('created_at', '>=', $dateFrom);
            }

            if ($dateTo !== null) {
                $assessments->whereDate('created_at', '<=', $dateTo);
            }

            $course->setRelation('assessments', $assessments->get());
            $students = $course->students()
                ->with([
                    'scores',
                    'attendanceEntries' => function (HasMany $entries) use ($dateFrom, $dateTo): void {
                        $entries->whereHas('session', function (Builder $sessions) use ($dateFrom, $dateTo): void {
                            if ($dateFrom !== null) {
                                $sessions->whereDate('date', '>=', $dateFrom);
                            }

                            if ($dateTo !== null) {
                                $sessions->whereDate('date', '<=', $dateTo);
                            }
                        })->with('session');
                    },
                ])
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->get();

            foreach ($students as $student) {
                $student->setRelation('course', $course);
            }

            $sheetRows = $this->sheetRows($course, $students, $gradeCalculator, $attendanceCalculator);
        } else {
            $students = collect();
            $sheetRows = array_fill_keys(array_keys(self::SHEETS), []);
            $sheetRows['rog-midterm-grade'][0] = $this->gradeScale();
            $sheetRows['rog-final-grade'][0] = $this->gradeScale(true);
        }

        return [
            'sheets' => self::SHEETS,
            'routePrefix' => $isAdmin ? 'admin.workbook' : ($isOversight ? 'oversight.workbook' : 'workbook'),
            'isAdmin' => $isAdmin,
            'isOversight' => $isOversight,
            'course' => $course,
            'courses' => $courses,
            'academicYears' => $academicYears,
            'academicYear' => $academicYear,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'students' => $students,
            'sheetRows' => $sheetRows,
            'courseQuery' => array_filter([
                'course' => $course?->id,
                'year' => $academicYear ?? 'all',
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ], static fn (mixed $value): bool => $value !== null && $value !== ''),
        ];
    }

    /**
     * @param  Collection<int, Course>  $availableCourses
     * @param  Collection<int, Course>  $courses
     */
    private function selectedCourse(
        Collection $availableCourses,
        Collection $courses,
        Request $request,
        ?string $academicYear,
    ): ?Course {
        $requestedCourseId = $request->query('course');

        if ($requestedCourseId !== null) {
            $course = $availableCourses->firstWhere('id', (int) $requestedCourseId);
            abort_if($course === null, 404);

            if ($academicYear === null || $course->academic_year === $academicYear) {
                return $course;
            }
        }

        $activeCourse = $request->attributes->get('activeCourse');
        $course = $activeCourse instanceof Course
            ? $courses->firstWhere('id', $activeCourse->id)
            : null;

        if ($course instanceof Course) {
            return $course;
        }

        return $courses->first();
    }

    private function currentAcademicYear(): string
    {
        $today = now();
        $currentYear = $today->year;
        $startYear = $today->month >= self::ACADEMIC_YEAR_START_MONTH
            ? $currentYear
            : $currentYear - 1;

        return $startYear.'-'.($startYear + 1);
    }

    /**
     * @param  Collection<int, Student>  $students
     * @return array<string, array<int, array<int, array<int, string|int|float|null>>>>
     */
    private function sheetRows(
        Course $course,
        Collection $students,
        GradeCalculator $gradeCalculator,
        AttendanceCalculator $attendanceCalculator,
    ): array {
        $assessments = $course->assessments->sortBy('position')->values();
        $rows = array_fill_keys(array_keys(self::SHEETS), []);
        $rows['rog-midterm-grade'][0] = $this->gradeScale();
        $rows['rog-final-grade'][0] = $this->gradeScale(true);

        foreach ($students as $index => $student) {
            $result = $gradeCalculator->finalResult($student);
            $midterm = $result['midterm'];
            $preFinal = $result['pre_final'];
            $midtermEquivalent = $gradeCalculator->equivalent($midterm['grade'], 'midterm');
            $finalEquivalent = $gradeCalculator->equivalent($result['final_grade'], 'final');
            $attendance = $attendanceCalculator->forStudent($student);
            $midtermAbsences = $attendance['midterm_absences'];
            $studentScores = $student->scores->keyBy('assessment_id');
            $number = $index + 1;
            $identity = [
                $number,
                $student->student_number,
                $student->last_name,
                $student->first_name,
                $student->middle_initial ?: '—',
            ];
            $attendanceDates = $student->attendanceEntries
                ->filter(fn ($entry): bool => $entry->session !== null)
                ->sortBy(fn ($entry): string => $entry->session->date->format('Y-m-d'))
                ->map(fn ($entry): string => $entry->session->date->format('M j, Y').': '.($entry->is_absent ? 'Absent' : 'Present'))
                ->implode('; ');

            $rows['student-names'][0][] = [...$identity, '—', $midtermAbsences > 0 ? $midtermAbsences : ''];
            $rows['attendance-record'][0][] = [
                ...$identity,
                $attendanceDates !== '' ? $attendanceDates : '—',
                $midtermAbsences > 0 ? $midtermAbsences : null,
                $attendance['final_absences'] > 0 ? $attendance['final_absences'] : null,
                $this->percent($attendance['midterm_percentage']),
                $this->percent($attendance['final_percentage']),
            ];

            foreach (['performance', 'written'] as $category) {
                $midtermAssessments = $assessments->where('term', 'midterm')->where('category', $category);
                $finalAssessments = $assessments->where('term', 'final')->where('category', $category);
                $midtermCategory = $midterm['categories'][$category];
                $finalCategory = $preFinal['categories'][$category];
                $rows[$category === 'performance' ? 'performance-tasks' : 'written-works'][0][] = [
                    ...$identity,
                    $this->assessmentScoreList($midtermAssessments, $studentScores),
                    $midtermCategory['score'],
                    $this->percent($midtermCategory['percentage']),
                    round($midtermCategory['weighted_points'], 2),
                    $this->assessmentScoreList($finalAssessments, $studentScores),
                    $finalCategory['score'],
                    $this->percent($finalCategory['percentage']),
                    round($finalCategory['weighted_points'], 2),
                ];
            }

            $midtermMajor = $assessments->where('term', 'midterm')->where('category', 'major');
            $finalMajor = $assessments->where('term', 'final')->where('category', 'major');
            $finalOutput = $assessments->where('term', 'final')->where('category', 'final_output');
            $majorRows = $midterm['categories']['major'];
            $finalMajorRows = $preFinal['categories']['major'];
            $finalOutputRows = $preFinal['categories']['final_output'];
            $midtermMajorScore = $midtermMajor->contains(
                fn (Assessment $assessment): bool => $studentScores->get($assessment->id)?->score !== null
            ) ? round($majorRows['score'], 2) : null;
            $finalMajorScore = $finalMajor->contains(
                fn (Assessment $assessment): bool => $studentScores->get($assessment->id)?->score !== null
            ) ? round($finalMajorRows['score'], 2) : null;
            $finalOutputScore = $finalOutput->contains(
                fn (Assessment $assessment): bool => $studentScores->get($assessment->id)?->score !== null
            ) ? round($finalOutputRows['score'], 2) : null;
            $rows['major-exams'][0][] = [
                ...$identity,
                $midtermMajorScore,
                $this->percent($majorRows['percentage']),
                $finalMajorScore,
                $this->percent($finalMajorRows['percentage']),
                $finalOutputScore,
                $this->percent($finalOutputRows['percentage']),
            ];

            $rows['grading-sheet-midterm'][0][] = [
                ...$identity,
                $this->percent($midterm['categories']['written']['percentage']),
                round($midterm['categories']['written']['weighted_points'], 2),
                $this->percent($midterm['categories']['performance']['percentage']),
                round($midterm['categories']['performance']['weighted_points'], 2),
                $this->assessmentScoreList($midtermMajor, $studentScores),
                $this->percent($majorRows['percentage']),
                round($majorRows['weighted_points'], 2),
                round($midterm['grade'], 2),
                $midtermEquivalent['point'],
                $midtermEquivalent['letter'],
                $midtermEquivalent['remarks'],
            ];

            $rows['rog-midterm-grade'][1][] = [
                ...$identity,
                round($midterm['grade'], 2),
                $midtermEquivalent['point'],
                $midtermEquivalent['letter'],
                $midtermEquivalent['remarks'],
            ];

            $rows['grading-sheet-finals'][0][] = [
                ...$identity,
                $this->percent($preFinal['categories']['written']['percentage']),
                round($preFinal['categories']['written']['weighted_points'], 2),
                $this->percent($preFinal['categories']['performance']['percentage']),
                round($preFinal['categories']['performance']['weighted_points'], 2),
                $this->assessmentScoreList($finalMajor, $studentScores),
                $this->percent($finalMajorRows['percentage']),
                round($finalMajorRows['weighted_points'], 2),
                $this->assessmentScoreList($finalOutput, $studentScores),
                $this->percent($finalOutputRows['percentage']),
                round($finalOutputRows['weighted_points'], 2),
                round($preFinal['grade'], 2),
                round($midterm['grade'], 2),
                round($result['final_grade'], 2),
                $finalEquivalent['point'],
                $finalEquivalent['letter'],
                $finalEquivalent['remarks'],
            ];

            $rows['rog-final-grade'][1][] = [
                ...$identity,
                round($midterm['grade'], 2),
                round($result['final_grade'], 2),
                $finalEquivalent['point'],
                $finalEquivalent['letter'],
                $finalEquivalent['remarks'],
            ];
        }

        return $rows;
    }

    /**
     * @param  Collection<int, Assessment>  $assessments
     * @param  Collection<int, StudentScore>  $scores
     */
    private function assessmentScoreList(Collection $assessments, Collection $scores): string
    {
        $assessmentScores = $assessments->map(function (Assessment $assessment) use ($scores): ?string {
            $score = $scores->get($assessment->id)?->score;

            return $score === null ? null : number_format((float) $score, 2);
        });

        if ($assessmentScores->every(fn (?string $score): bool => $score === null)) {
            return '';
        }

        return $assessmentScores
            ->map(fn (?string $score): string => $score ?? '')
            ->implode('; ');
    }

    /**
     * @return array<int, array{0: string, 1: string, 2: string}>
     */
    private function gradeScale(bool $final = false): array
    {
        $scale = [
            ['98–100', '4.00', 'A+'],
            ['95–97', '3.75', 'A'],
            ['92–94', '3.50', 'A−'],
            ['89–91', '3.25', 'B+'],
            ['86–88', '3.00', 'B'],
            ['83–85', '2.75', 'B−'],
            ['79–82', '2.50', 'C+'],
            ['76–78', '2.25', 'C'],
            ['75', '2.00', 'C−'],
            [$final ? '69.5–74' : 'Below 75', '1.00', 'D'],
        ];

        if ($final) {
            $scale[] = ['Below 69.5', 'UD', 'UD'];
        }

        return $scale;
    }

    private function percent(float $value): string
    {
        return number_format($value, 2).'%';
    }
}
