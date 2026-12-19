<?php

namespace App\Http\Controllers\Registrar;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GwaController extends Controller
{
    public function index(Request $request): View
    {
        $selection = $this->resolveSelection($request, false);

        return view('registrar.gwa.index', [
            ...$selection,
            'gwaResult' => session('gwaResult'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $selection = $this->resolveSelection($request, true);
        $courseIndexes = array_keys($selection['courses']);
        $gradeRules = [
            'grades' => ['required', 'array:'.implode(',', $courseIndexes)],
        ];

        foreach ($courseIndexes as $courseIndex) {
            $gradeRules['grades.'.$courseIndex] = ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:100'];
        }

        $validatedGrades = $request->validate($gradeRules);
        $gradedCourses = [];
        $totalUnits = 0;
        $totalWeightedGrade = 0.0;

        foreach ($selection['courses'] as $courseIndex => $course) {
            $finalGrade = (float) $validatedGrades['grades'][$courseIndex];
            $weightedGrade = round($finalGrade * $course['units'], 2);

            $gradedCourses[] = [
                ...$course,
                'final_grade' => $finalGrade,
                'weighted_grade' => $weightedGrade,
            ];
            $totalUnits += $course['units'];
            $totalWeightedGrade = round($totalWeightedGrade + $weightedGrade, 2);
        }

        abort_if($totalUnits === 0, 422, 'The selected semester has no GWA-eligible units.');

        return redirect()
            ->route('registrar.gwa.index', [
                'program' => $selection['program'],
                'year' => $selection['yearIndex'],
                'semester' => $selection['semesterIndex'],
            ])
            ->with('gwaResult', [
                'courses' => $gradedCourses,
                'total_units' => $totalUnits,
                'total_weighted_grade' => $totalWeightedGrade,
                'gwa' => round($totalWeightedGrade / $totalUnits, 2),
            ]);
    }

    /**
     * @return array{
     *     programOptions: array<string, string>,
     *     program: string,
     *     yearIndex: int,
     *     semesterIndex: int,
     *     yearOptions: array<int, string>,
     *     semesterOptions: array<int, string>,
     *     courses: array<int, array{code: string, title: string, units: int}>
     * }
     */
    private function resolveSelection(Request $request, bool $required): array
    {
        $programOptions = $this->programOptions();
        $selectionRule = $required ? 'required' : 'sometimes';
        $validatedProgram = $request->validate([
            'program' => [$selectionRule, 'string', Rule::in(array_keys($programOptions))],
        ]);
        $program = $validatedProgram['program'] ?? array_key_first($programOptions);
        $template = config('prospectus.templates.'.$program);
        $cfg = require $template['config'];
        $yearIndexes = array_keys($cfg['curriculum']);
        $validatedYear = $request->validate([
            'year' => [$selectionRule, 'integer', Rule::in(array_map('strval', $yearIndexes))],
        ]);
        $yearIndex = (int) ($validatedYear['year'] ?? 0);
        $year = $cfg['curriculum'][$yearIndex];
        $semesterIndexes = array_keys($year['semesters']);
        $validatedSemester = $request->validate([
            'semester' => [$selectionRule, 'integer', Rule::in(array_map('strval', $semesterIndexes))],
        ]);
        $semesterIndex = (int) ($validatedSemester['semester'] ?? 0);
        $semester = $year['semesters'][$semesterIndex];

        return [
            'programOptions' => $programOptions,
            'program' => $program,
            'yearIndex' => $yearIndex,
            'semesterIndex' => $semesterIndex,
            'yearOptions' => array_column($cfg['curriculum'], 'label'),
            'semesterOptions' => array_column($year['semesters'], 'label'),
            'courses' => $this->gwaCourses($semester['courses']),
        ];
    }

    /**
     * @param  array<int, array<int, mixed>>  $curriculumCourses
     * @return array<int, array{code: string, title: string, units: int}>
     */
    private function gwaCourses(array $curriculumCourses): array
    {
        $courses = [];

        foreach ($curriculumCourses as $course) {
            if (preg_match('/^(?:PE(?:\s|$)|PATHFIT(?:\s|$)|NSTP(?:\s|$))/i', $course[0]) === 1) {
                continue;
            }

            $courses[] = [
                'code' => $course[0],
                'title' => $course[1],
                'units' => (int) $course[4],
            ];
        }

        return $courses;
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
