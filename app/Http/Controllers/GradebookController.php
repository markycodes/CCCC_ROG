<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\AttendanceEntry;
use App\Models\Course;
use App\Models\Student;
use App\Models\StudentScore;
use App\Services\AttendanceCalculator;
use App\Services\GradeCalculator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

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
        $sessionCount = $course->attendanceSessions()->count();
        $attendanceCount = AttendanceEntry::whereHas('session', fn ($query) => $query->where('course_id', $course->id))->count();
        $absentCount = AttendanceEntry::whereHas('session', fn ($query) => $query->where('course_id', $course->id))
            ->where('is_absent', true)
            ->count();
        $assessmentsCount = $course->assessments()->count();
        $enteredScores = $calculator->enteredScoreCount($students);
        $averageMidterm = $activeResults->avg(fn (array $row): float => $row['result']['midterm']['grade']) ?? 0;
        $averageFinal = $activeResults->avg(fn (array $row): float => $row['result']['final_grade']) ?? 0;
        $atRiskCount = $activeResults->filter(fn (array $row): bool => $row['result']['final_grade'] < 75)->count();
        $distribution = collect([
            ['label' => 'A range', 'count' => $activeResults->filter(fn (array $row): bool => $row['result']['rounded_grade'] >= 92)->count(), 'color' => 'mint'],
            ['label' => 'B range', 'count' => $activeResults->filter(fn (array $row): bool => $row['result']['rounded_grade'] >= 83 && $row['result']['rounded_grade'] < 92)->count(), 'color' => 'blue'],
            ['label' => 'C range', 'count' => $activeResults->filter(fn (array $row): bool => $row['result']['rounded_grade'] >= 75 && $row['result']['rounded_grade'] < 83)->count(), 'color' => 'amber'],
            ['label' => 'Below 75', 'count' => $activeResults->filter(fn (array $row): bool => $row['result']['rounded_grade'] < 75)->count(), 'color' => 'rose'],
        ])->map(function (array $band) use ($activeCount): array {
            $band['percent'] = $activeCount > 0 ? ($band['count'] / $activeCount) * 100 : 0;

            return $band;
        });

        return view('dashboard', [
            'course' => $course,
            'instructor' => auth()->user()->name,
            'activeCount' => $activeCount,
            'sessionCount' => $sessionCount,
            'attendanceRate' => $attendanceCount > 0 ? 100 - (($absentCount / $attendanceCount) * 100) : null,
            'assessmentsCount' => $assessmentsCount,
            'enteredScores' => $enteredScores,
            'scoreCapacity' => $activeCount * $assessmentsCount,
            'averageMidterm' => $averageMidterm,
            'averageFinal' => $averageFinal,
            'atRiskCount' => $atRiskCount,
            'distribution' => $distribution,
            'topStudents' => $activeResults->sortByDesc(fn (array $row): float => $row['result']['final_grade'])->take(5),
            'recentSessions' => $course->attendanceSessions()->withCount('entries')->orderByDesc('date')->take(5)->get(),
        ]);
    }

    public function students(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $students = $this->currentCourse()->students()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('student_number', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('first_name', 'like', "%{$search}%");
                });
            })
            ->orderBy('last_name')
            ->paginate(15)
            ->withQueryString();

        return view('students.index', [
            'students' => $students,
            'search' => $search,
            'course' => $this->currentCourse(),
        ]);
    }

    public function storeStudent(Request $request): RedirectResponse
    {
        $course = $this->currentCourse();
        $data = $request->validate([
            'student_number' => [
                'required',
                'string',
                'max:32',
                Rule::unique('students', 'student_number')->where('course_id', $course->id),
            ],
            'last_name' => ['required', 'string', 'max:100'],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_initial' => ['nullable', 'string', 'max:20'],
        ]);

        $course->students()->create($data);

        return redirect()->route('students.index')->with('success', 'Student added to the roster.');
    }

    public function editStudent(Student $student): View
    {
        $course = $this->currentCourse();
        $student = $course->students()->findOrFail($student->id);

        return view('students.edit', compact('student', 'course'));
    }

    public function updateStudent(Request $request, Student $student): RedirectResponse
    {
        $course = $this->currentCourse();
        $student = $course->students()->findOrFail($student->id);
        $data = $request->validate([
            'student_number' => [
                'required',
                'string',
                'max:32',
                Rule::unique('students', 'student_number')->where('course_id', $course->id)->ignore($student->id),
            ],
            'last_name' => ['required', 'string', 'max:100'],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_initial' => ['nullable', 'string', 'max:20'],
            'status' => ['required', Rule::in(['active', 'dropped', 'loa'])],
        ]);

        $student->update($data);

        return redirect()->route('students.index')->with('success', 'Student details updated.');
    }

    public function updateStudentStatus(Request $request, Student $student): RedirectResponse
    {
        $student = $this->currentCourse()->students()->findOrFail($student->id);
        $data = $request->validate([
            'status' => ['required', Rule::in(['active', 'dropped', 'loa'])],
        ]);

        $student->update($data);

        return back()->with('success', 'Student status updated.');
    }

    public function attendance(Request $request, AttendanceCalculator $calculator): View
    {
        $course = $this->currentCourse();
        $data = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'term' => ['nullable', Rule::in(['midterm', 'final'])],
        ]);
        $date = $data['date'] ?? now()->toDateString();
        $term = $data['term'] ?? 'midterm';
        $session = $course->attendanceSessions()->with('entries')
            ->whereDate('date', $date)
            ->where('term', $term)
            ->first();
        $absentStudentIds = $session?->entries
            ->where('is_absent', true)
            ->pluck('student_id')
            ->all() ?? [];

        $students = $course->students()
            ->with('attendanceEntries.session')
            ->orderBy('last_name')
            ->get();

        return view('attendance.index', [
            'course' => $course,
            'students' => $students,
            'attendanceResults' => $students->mapWithKeys(fn (Student $student): array => [
                $student->id => $calculator->forStudent($student),
            ]),
            'date' => $date,
            'term' => $term,
            'session' => $session,
            'absentStudentIds' => $absentStudentIds,
            'recentSessions' => $course->attendanceSessions()->withCount(['entries as absent_count' => fn ($query) => $query->where('is_absent', true)])
                ->orderByDesc('date')
                ->take(7)
                ->get(),
        ]);
    }

    public function saveAttendance(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'term' => ['nullable', Rule::in(['midterm', 'final'])],
            'absent' => ['nullable', 'array'],
            'absent.*' => ['integer', 'distinct', Rule::exists('students', 'id')->where('course_id', $this->currentCourse()->id)],
        ]);
        $absentIds = array_map('intval', $data['absent'] ?? []);
        $term = $data['term'] ?? 'midterm';
        $course = $this->currentCourse();

        DB::transaction(function () use ($data, $absentIds, $course, $term): void {
            $session = $course->attendanceSessions()->whereDate('date', $data['date'])->first();

            if ($session) {
                $session->update(['term' => $term]);
            } else {
                $session = $course->attendanceSessions()->create([
                    'date' => $data['date'],
                    'term' => $term,
                ]);
            }

            $timestamp = now();
            $entries = $course->students()->pluck('id')->map(fn ($studentId): array => [
                'attendance_session_id' => $session->id,
                'student_id' => $studentId,
                'is_absent' => in_array((int) $studentId, $absentIds, true),
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ])->all();

            if ($entries !== []) {
                AttendanceEntry::upsert(
                    $entries,
                    ['attendance_session_id', 'student_id'],
                    ['is_absent', 'updated_at']
                );
            }
        });

        return redirect()->route('attendance.index', ['date' => $data['date'], 'term' => $term])
            ->with('success', 'Attendance saved for '.count($absentIds).' absent students.');
    }

    public function assessments(Request $request): View
    {
        $course = $this->currentCourse();
        $term = in_array($request->query('term'), ['midterm', 'final'], true)
            ? $request->query('term')
            : 'midterm';
        $assessments = $course->assessments()->where('term', $term)->orderBy('position')->get();
        $selectedAssessment = $assessments->firstWhere('id', (int) $request->query('assessment'))
            ?? $assessments->first();

        return view('assessments.index', [
            'course' => $course,
            'term' => $term,
            'assessments' => $assessments,
            'selectedAssessment' => $selectedAssessment,
            'students' => $course->students()->orderBy('last_name')->get(),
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

    public function storeAssessment(Request $request): RedirectResponse
    {
        $course = $this->currentCourse();
        $data = $request->validate([
            'term' => ['required', Rule::in(['midterm', 'final'])],
            'category' => ['required', Rule::in(['written', 'performance', 'major', 'final_output'])],
            'title' => [
                'required',
                'string',
                'max:120',
                Rule::unique('assessments', 'title')
                    ->where('course_id', $course->id)
                    ->where('term', $request->input('term')),
            ],
            'max_score' => ['required', 'numeric', 'gt:0', 'max:10000'],
        ]);

        if ($data['category'] === 'final_output' && $data['term'] !== 'final') {
            return back()->withErrors(['category' => 'Final output is only available in the final term.'])->withInput();
        }

        $position = (int) $course->assessments()->where('term', $data['term'])->max('position') + 1;
        $assessment = $course->assessments()->create($data + ['position' => $position]);

        return redirect()->route('assessments.index', [
            'term' => $assessment->term,
            'assessment' => $assessment->id,
        ])->with('success', 'Assessment created. You can now enter student scores.');
    }

    public function editAssessment(Assessment $assessment): View
    {
        $course = $this->currentCourse();
        $assessment = $course->assessments()->findOrFail($assessment->id);

        return view('assessments.edit', compact('assessment', 'course'));
    }

    public function updateAssessment(Request $request, Assessment $assessment): RedirectResponse
    {
        $course = $this->currentCourse();
        $assessment = $course->assessments()->findOrFail($assessment->id);
        $data = $request->validate([
            'term' => ['required', Rule::in(['midterm', 'final'])],
            'category' => ['required', Rule::in(['written', 'performance', 'major', 'final_output'])],
            'title' => [
                'required',
                'string',
                'max:120',
                Rule::unique('assessments', 'title')
                    ->where('course_id', $course->id)
                    ->where('term', $request->input('term'))
                    ->ignore($assessment->id),
            ],
            'max_score' => ['required', 'numeric', 'gt:0', 'max:10000'],
        ]);

        if ($data['category'] === 'final_output' && $data['term'] !== 'final') {
            return back()->withErrors(['category' => 'Final output is only available in the final term.'])->withInput();
        }

        $highestSavedScore = StudentScore::where('assessment_id', $assessment->id)->max('score');

        if ($highestSavedScore !== null && $data['max_score'] < $highestSavedScore) {
            return back()->withErrors([
                'max_score' => 'Maximum score cannot be lower than an already saved student score.',
            ])->withInput();
        }

        $assessment->update($data);

        return redirect()->route('assessments.index', [
            'term' => $assessment->term,
            'assessment' => $assessment->id,
        ])->with('success', 'Assessment details updated.');
    }

    public function saveScores(Request $request, Assessment $assessment): RedirectResponse
    {
        $course = $this->currentCourse();
        $assessment = $course->assessments()->findOrFail($assessment->id);
        $data = $request->validate([
            'scores' => ['nullable', 'array'],
            'scores.*' => ['nullable', 'numeric', 'min:0', 'max:'.$assessment->max_score],
        ]);
        $scores = $data['scores'] ?? [];
        $studentIds = $course->students()->pluck('id')->map(fn ($id): int => (int) $id)->all();

        if (array_diff(array_map('intval', array_keys($scores)), $studentIds) !== []) {
            return back()->withErrors(['scores' => 'Scores included an unknown student.']);
        }

        DB::transaction(function () use ($assessment, $scores, $studentIds): void {
            foreach ($studentIds as $studentId) {
                $key = (string) $studentId;

                if (! array_key_exists($key, $scores) && ! array_key_exists($studentId, $scores)) {
                    continue;
                }

                $value = $scores[$studentId] ?? $scores[$key];

                if ($value === null || $value === '') {
                    StudentScore::where('student_id', $studentId)
                        ->where('assessment_id', $assessment->id)
                        ->delete();

                    continue;
                }

                StudentScore::updateOrCreate(
                    ['student_id' => $studentId, 'assessment_id' => $assessment->id],
                    ['score' => $value]
                );
            }
        });

        return redirect()->route('assessments.index', [
            'term' => $assessment->term,
            'assessment' => $assessment->id,
        ])->with('success', 'Scores saved for '.$assessment->title.'.');
    }

    public function grades(Request $request, GradeCalculator $calculator): View
    {
        $course = $this->currentCourse();
        $term = in_array($request->query('term'), ['midterm', 'final'], true)
            ? $request->query('term')
            : 'midterm';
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
}
