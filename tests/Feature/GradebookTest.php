<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\AttendanceEntry;
use App\Models\AttendanceSession;
use App\Models\Course;
use App\Models\Student;
use App\Models\User;
use App\Services\GradeCalculator;
use Database\Seeders\GradebookSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GradebookTest extends TestCase
{
    use RefreshDatabase;

    public function test_fresh_migrations_leave_application_tables_empty(): void
    {
        foreach ([
            'users',
            'courses',
            'students',
            'assessments',
            'student_scores',
            'attendance_sessions',
            'attendance_entries',
        ] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
    }

    public function test_teacher_can_view_saved_records_in_each_workbook_sheet(): void
    {
        $teacher = User::factory()->create();
        $course = $teacher->courses()->create([
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'ENTREP 102',
            'course_title' => 'Entrepreneurship',
            'section' => 'ENTREP 102-A',
            'credits' => 3,
        ]);
        $student = $course->students()->create([
            'student_number' => 'TEST-STUDENT-0001',
            'last_name' => 'Example',
            'first_name' => 'Demo',
            'middle_initial' => 'D',
        ]);
        $writtenWork = $course->assessments()->create([
            'term' => 'midterm',
            'category' => 'written',
            'title' => 'Reflection paper',
            'max_score' => 20,
            'position' => 1,
        ]);
        $writtenWork->scores()->create(['student_id' => $student->id, 'score' => 17]);
        $midtermSession = $course->attendanceSessions()->create([
            'date' => '2026-11-30',
            'term' => 'midterm',
        ]);
        AttendanceEntry::create([
            'attendance_session_id' => $midtermSession->id,
            'student_id' => $student->id,
            'is_absent' => true,
        ]);
        $session = $course->attendanceSessions()->create([
            'date' => '2026-12-01',
            'term' => 'final',
        ]);
        AttendanceEntry::create([
            'attendance_session_id' => $session->id,
            'student_id' => $student->id,
            'is_absent' => true,
        ]);
        $this->actingAs($teacher);

        $this->get(route('workbook.index'))
            ->assertOk()
            ->assertSee('data-tour-page="workbook.index"', false)
            ->assertSee('data-page-tour-step', false)
            ->assertSee('Student Names')
            ->assertSee('ROG FINAL Grade')
            ->assertSee('Live workbook view')
            ->assertSee('ACADEMIC YEAR')
            ->assertDontSee('WORKBOOK COURSE')
            ->assertDontSee('id="workbook-course"', false)
            ->assertSee('FROM DATE')
            ->assertSee('TO DATE');

        foreach ([
            'student-names',
            'attendance-record',
            'performance-tasks',
            'written-works',
            'major-exams',
            'grading-sheet-midterm',
            'rog-midterm-grade',
            'grading-sheet-finals',
            'rog-final-grade',
        ] as $sheet) {
            $response = $this->get(route('workbook.show', $sheet))
                ->assertOk()
                ->assertSee('data-tour-page="workbook.show:'.$sheet.'"', false)
                ->assertSee('data-page-tour-step', false)
                ->assertSee('WORKBOOK FORMULA')
                ->assertSee($student->student_number)
                ->assertSee('<details class="workbook-sheet-switcher">', false)
                ->assertSee('Toggle workbook page menu')
                ->assertSee(route('workbook.show', ['sheet' => 'rog-final-grade']), false)
                ->assertSee('aria-current="page"', false);

            $sheetFontFamily = in_array($sheet, [
                'student-names',
                'attendance-record',
                'performance-tasks',
                'written-works',
                'major-exams',
            ], true)
                ? 'Tahoma, sans-serif'
                : 'Calibri, sans-serif';

            $response->assertSee('--workbook-sheet-font-family: '.$sheetFontFamily, false);

            if (in_array($sheet, ['rog-midterm-grade', 'rog-final-grade'], true)) {
                $response->assertSee('--workbook-sheet-font-family: Tahoma, sans-serif', false)
                    ->assertSee('--workbook-sheet-font-size: '.($sheet === 'rog-midterm-grade' ? '8' : '10').'pt', false)
                    ->assertSee('--workbook-sheet-font-size: 12pt', false);
            } else {
                $response->assertSee('--workbook-sheet-font-size: 12pt', false);
            }
        }

        $this->get(route('workbook.show', 'student-names'))
            ->assertSee('Demo')
            ->assertSee('Example');
        $this->get(route('workbook.show', 'attendance-record'))
            ->assertSee('Dec 1, 2026: Absent')
            ->assertSee('97.22%');
        $this->get(route('workbook.show', 'written-works'))
            ->assertSee('17.00')
            ->assertDontSee('Reflection paper')
            ->assertDontSee('17.00 / 20.00');
        $this->get(route('workbook.show', 'grading-sheet-midterm'))
            ->assertSee('92.50%')
            ->assertSee('62.75');

        $this->get(route('workbook.show', 'not-a-workbook-sheet'))->assertNotFound();
    }

    public function test_workbook_reports_midterm_and_final_attendance_totals_separately(): void
    {
        $teacher = User::factory()->create();
        $course = $teacher->courses()->create([
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'ENTREP 102',
            'course_title' => 'Entrepreneurship',
            'section' => 'ENTREP 102-A',
        ]);
        $student = $course->students()->create([
            'student_number' => 'TEST-STUDENT-SEMESTER-ABSENCES',
            'last_name' => 'Example',
            'first_name' => 'Demo',
        ]);
        $studentWithoutAbsences = $course->students()->create([
            'student_number' => 'TEST-STUDENT-NO-ABSENCES',
            'last_name' => 'Zero',
            'first_name' => 'None',
        ]);

        foreach (['2026-07-13', '2026-07-17'] as $date) {
            $session = $course->attendanceSessions()->create([
                'date' => $date,
                'term' => 'midterm',
            ]);
            AttendanceEntry::create([
                'attendance_session_id' => $session->id,
                'student_id' => $student->id,
                'is_absent' => true,
            ]);
            AttendanceEntry::create([
                'attendance_session_id' => $session->id,
                'student_id' => $studentWithoutAbsences->id,
                'is_absent' => false,
            ]);
        }

        $finalSession = $course->attendanceSessions()->create([
            'date' => '2026-09-15',
            'term' => 'final',
        ]);
        AttendanceEntry::create([
            'attendance_session_id' => $finalSession->id,
            'student_id' => $student->id,
            'is_absent' => true,
        ]);
        AttendanceEntry::create([
            'attendance_session_id' => $finalSession->id,
            'student_id' => $studentWithoutAbsences->id,
            'is_absent' => false,
        ]);

        $response = $this->actingAs($teacher)->get(route('workbook.show', [
            'sheet' => 'attendance-record',
            'course' => $course->id,
        ]));

        $response->assertOk()
            ->assertSee('Total FN = sum of final-term absences')
            ->assertSeeInOrder([
                $student->student_number,
                'Jul 13, 2026: Absent; Jul 17, 2026: Absent; Sep 15, 2026: Absent',
                '2',
                '1',
                '88.89%',
                '97.22%',
            ]);
        $this->assertMatchesRegularExpression(
            '/<td class="workbook-student-number">'.preg_quote($studentWithoutAbsences->student_number, '/').'<\/td>.*?<td class="workbook-cell">Jul 13, 2026: Present; Jul 17, 2026: Present; Sep 15, 2026: Present<\/td>\s*<td class="workbook-cell"><\/td>\s*<td class="workbook-cell"><\/td>/s',
            $response->getContent()
        );

        $studentNamesResponse = $this->get(route('workbook.show', [
            'sheet' => 'student-names',
            'course' => $course->id,
        ]));

        $studentNamesResponse->assertOk()
            ->assertSee('Absences uses the semester-wide midterm absence total; zero values are blank.');
        $this->assertMatchesRegularExpression(
            '/<tr>\s*<td class="workbook-cell">1<\/td>\s*<td class="workbook-student-number">TEST-STUDENT-SEMESTER-ABSENCES<\/td>\s*<td class="workbook-cell">Example<\/td>\s*<td class="workbook-cell">Demo<\/td>\s*<td class="workbook-cell">—<\/td>\s*<td class="workbook-cell">—<\/td>\s*<td class="workbook-cell">2<\/td>\s*<\/tr>/s',
            $studentNamesResponse->getContent()
        );
        $this->assertMatchesRegularExpression(
            '/<tr>\s*<td class="workbook-cell">2<\/td>\s*<td class="workbook-student-number">'.preg_quote($studentWithoutAbsences->student_number, '/').'<\/td>\s*<td class="workbook-cell">Zero<\/td>\s*<td class="workbook-cell">None<\/td>\s*<td class="workbook-cell">—<\/td>\s*<td class="workbook-cell">—<\/td>\s*<td class="workbook-cell"><\/td>\s*<\/tr>/s',
            $studentNamesResponse->getContent()
        );
    }

    public function test_unrecorded_workbook_categories_show_zero_totals_and_default_percentage_points(): void
    {
        $teacher = User::factory()->create();
        $course = $teacher->courses()->create([
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'CDI 2101',
            'course_title' => 'Fundamentals of Criminal Investigation and Intelligence',
            'section' => '202',
        ]);
        $student = $course->students()->create([
            'student_number' => 'TEST-STUDENT-EMPTY-WORKBOOK',
            'last_name' => 'Example',
            'first_name' => 'Demo',
        ]);
        $session = $course->attendanceSessions()->create([
            'date' => '2026-07-13',
            'term' => 'midterm',
        ]);
        AttendanceEntry::create([
            'attendance_session_id' => $session->id,
            'student_id' => $student->id,
            'is_absent' => false,
        ]);
        $this->actingAs($teacher);

        $attendanceResponse = $this->get(route('workbook.show', [
            'sheet' => 'attendance-record',
            'course' => $course->id,
        ]))->assertOk();
        $attendanceRows = $attendanceResponse->viewData('sheet')['sections'][0]['rows'];
        $this->assertNull($attendanceRows[0][6]);
        $this->assertNull($attendanceRows[0][7]);

        foreach (['performance-tasks', 'written-works'] as $sheet) {
            $response = $this->get(route('workbook.show', [
                'sheet' => $sheet,
                'course' => $course->id,
            ]))->assertOk();
            $rows = $response->viewData('sheet')['sections'][0]['rows'];
            $this->assertSame('', $rows[0][5]);
            $this->assertSame(0.0, (float) $rows[0][6]);
            $this->assertSame('50.00%', $rows[0][7]);
            $this->assertSame(15.0, $rows[0][8]);
            $this->assertSame('', $rows[0][9]);
            $this->assertSame(0.0, (float) $rows[0][10]);
            $this->assertSame('50.00%', $rows[0][11]);
            $this->assertSame(15.0, $rows[0][12]);
            $response->assertSee('<td class="workbook-cell"></td>', false);
        }
    }

    public function test_explicit_zero_scores_remain_visible_while_unrecorded_categories_show_default_values(): void
    {
        $teacher = User::factory()->create();
        $course = $teacher->courses()->create([
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'CDI 2101',
            'course_title' => 'Fundamentals of Criminal Investigation and Intelligence',
            'section' => '202',
        ]);
        $unscoredStudent = $course->students()->create([
            'student_number' => 'TEST-STUDENT-UNSCORED',
            'last_name' => 'Alpha',
            'first_name' => 'Blank',
        ]);
        $zeroScoreStudent = $course->students()->create([
            'student_number' => 'TEST-STUDENT-ZERO-SCORE',
            'last_name' => 'Zero',
            'first_name' => 'Recorded',
        ]);

        foreach (['performance', 'written'] as $category) {
            $assessment = $course->assessments()->create([
                'term' => 'midterm',
                'category' => $category,
                'title' => ucfirst($category).' first assessment',
                'max_score' => 10,
                'position' => 1,
            ]);
            $assessment->scores()->create([
                'student_id' => $zeroScoreStudent->id,
                'score' => 0,
            ]);
        }

        $this->actingAs($teacher);

        foreach (['performance-tasks', 'written-works'] as $sheet) {
            $response = $this->get(route('workbook.show', [
                'sheet' => $sheet,
                'course' => $course->id,
            ]))->assertOk();
            $html = $response->getContent();
            $rows = $response->viewData('sheet')['sections'][0]['rows'];

            $this->assertSame(0.0, (float) $rows[0][6]);
            $this->assertSame('50.00%', $rows[0][7]);
            $this->assertSame(15.0, $rows[0][8]);
            $this->assertSame(0.0, (float) $rows[1][6]);
            $this->assertSame('50.00%', $rows[1][7]);
            $this->assertSame(15.0, $rows[1][8]);
            $this->assertSame('', $rows[0][5]);
            $this->assertSame('0.00', $rows[1][5]);
            $this->assertSame(0.0, (float) $rows[0][10]);
            $this->assertSame('50.00%', $rows[0][11]);
            $this->assertSame(15.0, $rows[0][12]);
            $this->assertSame(0.0, (float) $rows[1][10]);
            $this->assertSame('50.00%', $rows[1][11]);
            $this->assertSame(15.0, $rows[1][12]);
            $this->assertSame('', $rows[0][9]);
            $this->assertStringContainsString('<td class="workbook-cell">0</td>', $html);
            $this->assertStringContainsString('<td class="workbook-cell"></td>', $html);
            $this->assertStringContainsString($unscoredStudent->student_number, $html);
        }
    }

    public function test_performance_tasks_header_shows_assessment_maximum_totals(): void
    {
        $teacher = User::factory()->create();
        $course = $teacher->courses()->create([
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'CDI 2101',
            'course_title' => 'Fundamentals of Criminal Investigation and Intelligence',
            'section' => '202',
        ]);
        foreach ([
            ['midterm', 'Performance Task 1', 100, 1],
            ['midterm', 'Performance Task 2', 100, 2],
            ['midterm', 'Performance Task 3', 100, 3],
            ['final', 'Performance Task 1', 100, 1],
            ['final', 'Performance 2', 35, 2],
        ] as [$term, $title, $maxScore, $position]) {
            $course->assessments()->create([
                'term' => $term,
                'category' => 'performance',
                'title' => $title,
                'max_score' => $maxScore,
                'position' => $position,
            ]);
        }

        $course->load(['assessments', 'teacher']);
        $html = view('workbook.templates.performance-tasks', [
            'course' => $course,
            'sheetSlug' => 'performance-tasks',
            'students' => collect(),
            'sheet' => ['sections' => [['rows' => []]]],
        ])->render();

        $this->assertStringContainsString('>300</th>', $html);
        $this->assertStringContainsString('>135</th>', $html);
    }

    public function test_major_exams_workbook_displays_aggregated_exam_and_output_scores(): void
    {
        $teacher = User::factory()->create();
        $course = $teacher->courses()->create([
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'GED 1009',
            'course_title' => 'Life and Works of Rizal',
            'section' => 'ENTREP 102',
        ]);
        $student = $course->students()->create([
            'student_number' => 'TEST-STUDENT-0001',
            'last_name' => 'Example',
            'first_name' => 'Demo',
            'middle_initial' => 'D',
        ]);

        foreach ([
            ['midterm', 'major', 'Midterm Exam', 100, 74],
            ['final', 'major', 'Final Exam', 100, 77],
            ['final', 'final_output', 'Final Output', 25, 20],
        ] as [$term, $category, $title, $maximum, $score]) {
            $assessment = $course->assessments()->create([
                'term' => $term,
                'category' => $category,
                'title' => $title,
                'max_score' => $maximum,
                'position' => 1,
            ]);
            $assessment->scores()->create(['student_id' => $student->id, 'score' => $score]);
        }

        $this->actingAs($teacher)
            ->get(route('workbook.show', ['sheet' => 'major-exams', 'course' => $course->id]))
            ->assertOk()
            ->assertSee('>74</td>', false)
            ->assertSee('>87.00%</td>', false)
            ->assertSee('>77</td>', false)
            ->assertSee('>88.50%</td>', false)
            ->assertSee('>20</td>', false)
            ->assertSee('>90.00%</td>', false);
    }

    public function test_teacher_can_filter_workbook_by_academic_year_and_date_range(): void
    {
        $teacher = User::factory()->create();
        $course = $teacher->courses()->create([
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'ENTREP 102',
            'course_title' => 'Entrepreneurship',
            'section' => 'ENTREP 102-A',
            'credits' => 3,
        ]);
        $otherYearCourse = $teacher->courses()->create([
            'semester' => '1st Semester',
            'academic_year' => '2025-2026',
            'course_code' => 'ENTREP 101',
            'course_title' => 'Entrepreneurship',
            'section' => 'ENTREP 101-A',
            'credits' => 3,
        ]);
        $otherTeacher = User::factory()->create();
        $otherTeacherCourse = $otherTeacher->courses()->create([
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'ENTREP 100',
            'course_title' => 'Entrepreneurship',
            'section' => 'ENTREP 100-A',
            'credits' => 3,
        ]);
        $student = $course->students()->create([
            'student_number' => 'FILTER-STUDENT-0001',
            'last_name' => 'Filter',
            'first_name' => 'Test',
        ]);
        $includedAssessment = $course->assessments()->create([
            'term' => 'midterm',
            'category' => 'written',
            'title' => 'May reflection',
            'max_score' => 20,
            'position' => 1,
        ]);
        $excludedAssessment = $course->assessments()->create([
            'term' => 'midterm',
            'category' => 'written',
            'title' => 'April reflection',
            'max_score' => 20,
            'position' => 2,
        ]);
        DB::table('assessments')->where('id', $includedAssessment->id)->update([
            'created_at' => '2026-05-15 12:00:00',
        ]);
        DB::table('assessments')->where('id', $excludedAssessment->id)->update([
            'created_at' => '2026-04-15 12:00:00',
        ]);
        $includedAssessment->scores()->create(['student_id' => $student->id, 'score' => 15]);
        $excludedAssessment->scores()->create(['student_id' => $student->id, 'score' => 0]);

        $includedSession = $course->attendanceSessions()->create([
            'date' => '2026-05-21',
            'term' => 'final',
        ]);
        $excludedSession = $course->attendanceSessions()->create([
            'date' => '2026-04-20',
            'term' => 'midterm',
        ]);
        AttendanceEntry::create([
            'attendance_session_id' => $includedSession->id,
            'student_id' => $student->id,
            'is_absent' => true,
        ]);
        AttendanceEntry::create([
            'attendance_session_id' => $excludedSession->id,
            'student_id' => $student->id,
            'is_absent' => true,
        ]);

        $this->actingAs($teacher);
        $this->travelTo('2026-12-03 12:00:00');

        $defaultYearResponse = $this->get(route('workbook.index'))->assertOk();
        $this->assertSame('2026-2027', $defaultYearResponse->viewData('academicYear'));
        $this->assertSame([$course->id], $defaultYearResponse->viewData('courses')->modelKeys());

        $allYearsResponse = $this->get(route('workbook.index', ['year' => 'all']))->assertOk();
        $expectedCourseIds = [$course->id, $otherYearCourse->id];
        $actualCourseIds = $allYearsResponse->viewData('courses')->modelKeys();
        sort($expectedCourseIds);
        sort($actualCourseIds);
        $this->assertSame($expectedCourseIds, $actualCourseIds);

        $response = $this->get(route('workbook.show', [
            'sheet' => 'written-works',
            'course' => $course->id,
            'year' => '2026-2027',
            'date_from' => '2026-05-01',
            'date_to' => '2026-05-31',
        ]))
            ->assertOk()
            ->assertSee('>15.00</td>', false)
            ->assertDontSee('>0.00</td>', false)
            ->assertSee('87.50%');

        $response->assertSee('href="'.e(route('workbook.show', [
            'sheet' => 'student-names',
            'course' => $course->id,
            'year' => '2026-2027',
            'date_from' => '2026-05-01',
            'date_to' => '2026-05-31',
        ])).'"', false);

        $this->assertSame([$course->id], $response->viewData('courses')->modelKeys());

        $this->get(route('workbook.show', [
            'sheet' => 'attendance-record',
            'course' => $course->id,
            'year' => '2026-2027',
            'date_from' => '2026-05-01',
            'date_to' => '2026-05-31',
        ]))
            ->assertOk()
            ->assertSee('May 21, 2026: Absent')
            ->assertDontSee('Apr 20, 2026: Absent');

        $this->get(route('workbook.show', [
            'sheet' => 'student-names',
            'course' => $otherTeacherCourse->id,
        ]))->assertNotFound();

        $this->get(route('workbook.show', [
            'sheet' => 'written-works',
            'course' => $course->id,
            'date_from' => '2026-05-31',
            'date_to' => '2026-05-01',
        ]))->assertSessionHasErrors('date_to');

        $this->get(route('workbook.show', [
            'sheet' => 'written-works',
            'course' => $course->id,
            'date_to' => '2026-04-30',
        ]))->assertOk();

        $this->travelBack();
    }

    private function signInAsTeacher(): User
    {
        $this->seed(GradebookSeeder::class);
        $teacher = User::factory()->create();
        $course = Course::whereNull('teacher_id')->firstOrFail();
        $course->teacher()->associate($teacher);
        $course->save();
        $this->actingAs($teacher);

        return $teacher;
    }

    public function test_dashboard_and_grade_report_render_for_the_instructor(): void
    {
        $this->signInAsTeacher();

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-tour-page="dashboard"', false)
            ->assertSee('Start with today')
            ->assertSee('Class performance')
            ->assertSee('GED 1009');

        $this->get(route('grades.index'))
            ->assertOk()
            ->assertSee('data-tour-page="grades.index"', false)
            ->assertSee('Choose a grading period')
            ->assertSee('Midterm grades')
            ->assertSee('DEMO-0001');
    }

    public function test_teacher_pages_include_first_visit_tutorials_for_each_screen(): void
    {
        $teacher = $this->signInAsTeacher();
        $course = $teacher->courses()->firstOrFail();
        $student = $course->students()->firstOrFail();
        $assessment = $course->assessments()->firstOrFail();

        $pages = [
            'dashboard' => route('dashboard'),
            'students.index' => route('students.index'),
            'students.edit' => route('students.edit', $student),
            'attendance.index' => route('attendance.index'),
            'assessments.index' => route('assessments.index'),
            'assessments.edit' => route('assessments.edit', $assessment),
            'past-assessments.index' => route('past-assessments.index'),
            'past-assessments.show' => route('past-assessments.show', $assessment),
            'grades.index' => route('grades.index'),
            'courses.index' => route('courses.index'),
            'courses.edit' => route('courses.edit', $course),
            'profile.edit' => route('profile.edit'),
            'workbook.index' => route('workbook.index'),
            'workbook.show:student-names' => route('workbook.show', 'student-names'),
        ];

        foreach ($pages as $page => $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('data-tour-page="'.$page.'"', false)
                ->assertSee('data-page-tour-step', false);
        }
    }

    public function test_teacher_dashboard_includes_a_replayable_role_specific_workflow_tour(): void
    {
        $teacher = $this->signInAsTeacher();

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Take the tour')
            ->assertSee('data-tour-user="'.$teacher->id.'"', false)
            ->assertSee('data-page-tour-replay', false)
            ->assertSee('data-tour-page="dashboard"', false)
            ->assertSee('data-page-tour-step', false)
            ->assertSee('data-target="[data-tour=\'students\']"', false)
            ->assertSee('Build your class roster')
            ->assertSee('Record attendance')
            ->assertSee('Review grade reports');
    }

    public function test_student_attendance_and_assessment_screens_render(): void
    {
        $this->signInAsTeacher();

        $this->get(route('students.index'))
            ->assertOk()
            ->assertSee('data-tour-page="students.index"', false)
            ->assertSee('Add a student')
            ->assertSee('Student directory')
            ->assertSee('Find a student')
            ->assertSee('student-create-form')
            ->assertSee('id="prospectus-preview-dialog"', false)
            ->assertSee('data-prospectus-error', false);
        $this->get(route('attendance.index'))
            ->assertOk()
            ->assertSee('data-tour-page="attendance.index"', false)
            ->assertSee('Choose Present, Absent, Excused, or Late for each student.')
            ->assertSee('Excused')
            ->assertSee('Late')
            ->assertSee('Attendance history');
        $this->get(route('assessments.index'))
            ->assertOk()
            ->assertSee('data-tour-page="assessments.index"', false)
            ->assertSee('Select an assessment and enter scores')
            ->assertSee('Midterm written work 1');
    }

    public function test_student_directory_filters_by_program_and_sorts_by_student_number(): void
    {
        $teacher = User::factory()->create();
        $course = $teacher->courses()->create([
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'BPA 101',
            'course_title' => 'Public Administration',
            'section' => 'BPA 101-A',
        ]);
        $studentWithLaterNumber = $course->students()->create([
            'student_number' => 'BPA-20',
            'program' => 'BPA',
            'last_name' => 'Alpha',
            'first_name' => 'Zed',
        ]);
        $studentWithEarlierNumber = $course->students()->create([
            'student_number' => 'BPA-10',
            'program' => 'BPA',
            'last_name' => 'Zulu',
            'first_name' => 'Amy',
        ]);
        $differentProgramStudent = $course->students()->create([
            'student_number' => 'BSA-10',
            'program' => 'BSA',
            'last_name' => 'Other',
            'first_name' => 'Program',
        ]);
        $otherCourse = $teacher->courses()->create([
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'BPA 102',
            'course_title' => 'Public Policy',
            'section' => 'BPA 102-A',
        ]);
        $otherCourseStudent = $otherCourse->students()->create([
            'student_number' => 'BPA-OTHER',
            'program' => 'BPA',
            'last_name' => 'Outsider',
            'first_name' => 'Course',
        ]);
        $assessment = $course->assessments()->create([
            'term' => 'midterm',
            'category' => 'written',
            'title' => 'Policy brief',
            'max_score' => 20,
            'position' => 1,
        ]);
        $assessment->scores()->create([
            'student_id' => $studentWithEarlierNumber->id,
            'score' => 18,
        ]);

        $response = $this->actingAs($teacher)
            ->withSession(['active_course_id' => $course->id])
            ->get(route('students.index', ['program' => 'BPA', 'sort' => 'student_number']));

        $response->assertOk()
            ->assertViewHas('students', fn ($students): bool => $students->getCollection()->modelKeys() === [
                $studentWithEarlierNumber->id,
                $studentWithLaterNumber->id,
            ])
            ->assertSee('1 of 1 assessments scored')
            ->assertSee('0 of 1 assessments scored')
            ->assertSee($studentWithEarlierNumber->student_number)
            ->assertSee($studentWithLaterNumber->student_number)
            ->assertDontSee($differentProgramStudent->student_number)
            ->assertDontSee($otherCourseStudent->student_number);
    }

    public function test_teacher_can_preview_an_active_course_student_prospectus_inline_as_a_pdf(): void
    {
        $teacher = User::factory()->create();
        $course = $teacher->courses()->create([
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'BPA 101',
            'course_title' => 'Public Administration',
            'section' => 'BPA 101-A',
        ]);
        $student = $course->students()->create([
            'student_number' => 'BPA-PDF-0001',
            'program' => 'BPA',
            'last_name' => 'Rivera',
            'first_name' => 'Taylor',
        ]);
        $otherCourse = $teacher->courses()->create([
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'BPA 102',
            'course_title' => 'Public Policy',
            'section' => 'BPA 102-A',
        ]);
        $otherStudent = $otherCourse->students()->create([
            'student_number' => 'BPA-PDF-0002',
            'program' => 'BPA',
            'last_name' => 'Santos',
            'first_name' => 'Morgan',
        ]);

        $this->actingAs($teacher)
            ->withSession(['active_course_id' => $course->id])
            ->get(route('students.index'))
            ->assertOk()
            ->assertSee('Preview Prospectus')
            ->assertSee(route('students.prospectus.preview', $student), false)
            ->assertSee('data-prospectus-preview', false);

        $pdfResponse = $this->withSession(['active_course_id' => $course->id])
            ->get(route('students.prospectus.preview', $student));

        $pdfResponse->assertOk();
        $this->assertSame('application/pdf', $pdfResponse->headers->get('Content-Type'));
        $this->assertTrue(str_starts_with($pdfResponse->headers->get('Content-Disposition', ''), 'inline;'));
        $this->assertSame('%PDF', substr($pdfResponse->getContent(), 0, 4));

        $this->withSession(['active_course_id' => $course->id])
            ->get(route('students.prospectus.preview', $otherStudent))
            ->assertNotFound();

        $registrar = User::factory()->create(['role' => User::ROLE_REGISTRAR]);

        $this->actingAs($registrar)
            ->get(route('students.prospectus.preview', $student))
            ->assertForbidden();
    }

    public function test_teacher_can_open_student_and_assessment_forms_and_save_records(): void
    {
        $this->signInAsTeacher();

        $this->get(route('students.index'))
            ->assertOk()
            ->assertSee('id="student-create-form"', false)
            ->assertSee('id="student-number"', false)
            ->assertDontSee('data-open-modal="add-student"', false);

        $this->post(route('students.store'), [
            'student_number' => 'TEST-STUDENT-NEW',
            'program' => 'BPA',
            'last_name' => 'Rivera',
            'first_name' => 'Taylor',
            'middle_initial' => 'A',
        ])->assertRedirect(route('students.index'))
            ->assertSessionHas('success', 'Student added to the roster.');

        $this->assertDatabaseHas('students', [
            'student_number' => 'TEST-STUDENT-NEW',
            'last_name' => 'Rivera',
            'first_name' => 'Taylor',
            'program' => 'BPA',
        ]);

        $this->from(route('students.index'))
            ->post(route('students.store'), [
                'student_number' => 'TEST-STUDENT-INVALID-PROGRAM',
                'program' => 'UNKNOWN',
                'last_name' => 'Invalid',
                'first_name' => 'Program',
            ])
            ->assertSessionHasErrors('program');
        $this->assertDatabaseMissing('students', ['student_number' => 'TEST-STUDENT-INVALID-PROGRAM']);

        $this->get(route('assessments.index'))
            ->assertOk()
            ->assertSee('data-open-modal="new-assessment"', false)
            ->assertSee('id="new-assessment"', false);

        $response = $this->post(route('assessments.store'), [
            'term' => 'midterm',
            'category' => 'written',
            'title' => 'Teacher-added assessment',
            'max_score' => 20,
        ]);

        $assessment = Assessment::where('title', 'Teacher-added assessment')->firstOrFail();
        $response->assertRedirect(route('assessments.index', ['term' => 'midterm', 'assessment' => $assessment->id]))
            ->assertSessionHas('success', 'Assessment created. You can now enter student scores.');
        $this->assertDatabaseHas('assessments', [
            'title' => 'Teacher-added assessment',
            'category' => 'written',
            'max_score' => 20,
        ]);
    }

    public function test_student_form_retains_invalid_input_and_assessment_modal_reopens_after_validation_errors(): void
    {
        $this->signInAsTeacher();

        $studentResponse = $this->from(route('students.index'))
            ->followingRedirects()
            ->post(route('students.store'), [
                'student_number' => 'DEMO-0001',
                'program' => 'BPA',
                'last_name' => 'Duplicate',
                'first_name' => 'Student',
            ]);
        $studentResponse->assertOk();
        $studentResponse->assertSee('id="student-create-form"', false)
            ->assertSee('value="DEMO-0001"', false)
            ->assertDontSee('data-auto-open', false);

        $assessmentResponse = $this->from(route('assessments.index'))
            ->followingRedirects()
            ->post(route('assessments.store'), [
                'term' => 'midterm',
                'category' => 'final_output',
                'title' => 'Invalid midterm output',
                'max_score' => 100,
            ]);
        $assessmentResponse->assertOk();
        $assessmentResponse->assertSee('data-open-modal="new-assessment"', false);
        $this->assertMatchesRegularExpression('/<dialog[^>]*id="new-assessment"[^>]*data-auto-open/', $assessmentResponse->getContent());
    }

    public function test_duplicate_assessment_title_is_rejected_with_validation_error(): void
    {
        $this->signInAsTeacher();
        $assessmentCount = Assessment::count();

        $this->from(route('assessments.index'))
            ->post(route('assessments.store'), [
                'term' => 'midterm',
                'category' => 'major',
                'title' => 'Midterm written work 1',
                'max_score' => 100,
            ])
            ->assertRedirect(route('assessments.index'))
            ->assertSessionHasErrors([
                'title' => 'The title has already been taken.',
            ]);

        $this->assertSame($assessmentCount, Assessment::count());
    }

    public function test_teacher_can_edit_student_and_assessment_details(): void
    {
        $this->signInAsTeacher();
        $student = Student::where('student_number', 'DEMO-0001')->firstOrFail();
        $assessment = Assessment::where('title', 'Midterm written work 1')->firstOrFail();

        $this->get(route('students.edit', $student))
            ->assertOk()
            ->assertSee('Edit student details');

        $this->patch(route('students.update', $student), [
            'student_number' => 'TEST-STUDENT-EDITED',
            'program' => 'BPA',
            'last_name' => 'Example',
            'first_name' => 'Alex',
            'middle_initial' => 'M',
            'status' => 'active',
        ])->assertRedirect(route('students.index'))
            ->assertSessionHas('success', 'Student details updated.');

        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'student_number' => 'TEST-STUDENT-EDITED',
            'first_name' => 'Alex',
            'middle_initial' => 'M',
            'program' => 'BPA',
        ]);

        $this->get(route('assessments.edit', $assessment))
            ->assertOk()
            ->assertSee('Edit assessment');

        $this->patch(route('assessments.update', $assessment), [
            'term' => 'midterm',
            'category' => 'performance',
            'title' => 'Revised presentation',
            'max_score' => 100,
        ])->assertRedirect(route('assessments.index', ['term' => 'midterm', 'assessment' => $assessment->id]))
            ->assertSessionHas('success', 'Assessment details updated.');

        $this->assertDatabaseHas('assessments', [
            'id' => $assessment->id,
            'category' => 'performance',
            'title' => 'Revised presentation',
            'max_score' => 100,
        ]);
    }

    public function test_assessment_maximum_cannot_be_lowered_below_a_saved_score(): void
    {
        $this->signInAsTeacher();
        $assessment = Assessment::where('title', 'Midterm written work 1')->firstOrFail();
        $student = Student::where('student_number', 'DEMO-0001')->firstOrFail();
        $assessment->scores()->updateOrCreate(
            ['student_id' => $student->id],
            ['score' => 9],
        );

        $this->from(route('assessments.edit', $assessment))
            ->patch(route('assessments.update', $assessment), [
                'term' => $assessment->term,
                'category' => $assessment->category,
                'title' => $assessment->title,
                'max_score' => 8,
            ])
            ->assertSessionHasErrors([
                'max_score' => 'Maximum score cannot be lower than an already saved student score.',
            ]);

        $this->assertDatabaseHas('assessments', [
            'id' => $assessment->id,
            'max_score' => $assessment->max_score,
        ]);
    }

    public function test_teacher_can_update_their_own_account_details(): void
    {
        $teacher = $this->signInAsTeacher();

        $this->patch(route('profile.update'), [
            'name' => 'Taylor Rivera',
            'email' => 'taylor.rivera@example.test',
            'password' => 'A-new-secure-password-37',
            'password_confirmation' => 'A-new-secure-password-37',
        ])->assertRedirect()
            ->assertSessionHas('success', 'Your account details were updated.');

        $this->assertDatabaseHas('users', [
            'id' => $teacher->id,
            'name' => 'Taylor Rivera',
            'email' => 'taylor.rivera@example.test',
        ]);
        $this->assertTrue(Hash::check('A-new-secure-password-37', $teacher->fresh()->password));
    }

    public function test_weighted_grade_calculation_uses_all_terms_and_categories(): void
    {
        $teacher = User::factory()->create();
        $course = $teacher->courses()->create([
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'DEMO 101',
            'course_title' => 'Demo Course',
            'section' => 'DEMO 101-A',
            'credits' => 3,
        ]);
        $student = $course->students()->create([
            'student_number' => 'TEST-STUDENT-GRADE',
            'last_name' => 'Example',
            'first_name' => 'Demo',
        ]);
        $assessmentScores = [
            ['term' => 'midterm', 'category' => 'written', 'max_score' => 20, 'score' => 18],
            ['term' => 'midterm', 'category' => 'performance', 'max_score' => 30, 'score' => 24],
            ['term' => 'midterm', 'category' => 'major', 'max_score' => 50, 'score' => 40],
            ['term' => 'final', 'category' => 'written', 'max_score' => 20, 'score' => 16],
            ['term' => 'final', 'category' => 'performance', 'max_score' => 30, 'score' => 24],
            ['term' => 'final', 'category' => 'major', 'max_score' => 30, 'score' => 24],
            ['term' => 'final', 'category' => 'final_output', 'max_score' => 20, 'score' => 16],
        ];

        foreach ($assessmentScores as $position => $data) {
            $assessment = $course->assessments()->create([
                'term' => $data['term'],
                'category' => $data['category'],
                'title' => 'Demo '.$data['term'].' '.$data['category'],
                'max_score' => $data['max_score'],
                'position' => $position + 1,
            ]);
            $assessment->scores()->create([
                'student_id' => $student->id,
                'score' => $data['score'],
            ]);
        }

        $student->load(['course.assessments', 'scores.assessment']);

        $result = app(GradeCalculator::class)->finalResult($student);

        $this->assertEqualsWithDelta(91.5, $result['midterm']['grade'], 0.001);
        $this->assertEqualsWithDelta(90.6, $result['final_grade'], 0.001);
        $this->assertSame('B+', $result['letter']);
        $this->assertSame(3.25, $result['point']);
        $this->assertSame('Passed', $result['remarks']);
    }

    public function test_attendance_can_be_saved_and_corrected_without_duplicate_sessions(): void
    {
        $this->signInAsTeacher();
        $studentIds = Student::orderBy('id')->pluck('id');
        $date = '2026-03-18';

        $this->post(route('attendance.store'), [
            'date' => $date,
            'absent' => [$studentIds->first()],
        ])->assertRedirect(route('attendance.index', ['date' => $date, 'term' => 'midterm']));

        $this->assertSame(1, AttendanceSession::whereDate('date', $date)->count());
        $this->assertSame('midterm', AttendanceSession::whereDate('date', $date)->value('term'));
        $this->assertSame(42, AttendanceEntry::where('attendance_session_id', AttendanceSession::first()->id)->count());
        $this->assertDatabaseHas('attendance_entries', [
            'student_id' => $studentIds->first(),
            'is_absent' => true,
        ]);

        $this->post(route('attendance.store'), ['date' => $date, 'term' => 'midterm', 'absent' => []])
            ->assertRedirect(route('attendance.index', ['date' => $date, 'term' => 'midterm']))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Attendance saved for 0 absent students.');

        $this->assertSame(1, AttendanceSession::whereDate('date', $date)->count());
        $this->assertDatabaseHas('attendance_entries', [
            'student_id' => $studentIds->first(),
            'is_absent' => false,
        ]);
    }

    public function test_attendance_statuses_preserve_excused_and_late_records(): void
    {
        $this->signInAsTeacher();
        $course = Course::firstOrFail();
        $studentIds = Student::orderBy('id')->take(4)->pluck('id')->all();
        $date = '2026-12-10';

        $this->post(route('attendance.store'), [
            'date' => $date,
            'term' => 'final',
            'statuses' => [
                $studentIds[0] => 'absent',
                $studentIds[1] => 'excused',
                $studentIds[2] => 'late',
                $studentIds[3] => 'present',
            ],
        ])->assertRedirect(route('attendance.index', ['date' => $date, 'term' => 'final']))
            ->assertSessionHasNoErrors();

        $session = AttendanceSession::where('course_id', $course->id)->whereDate('date', $date)->firstOrFail();
        $this->assertDatabaseHas('attendance_entries', [
            'attendance_session_id' => $session->id,
            'student_id' => $studentIds[0],
            'status' => 'absent',
            'is_absent' => true,
        ]);
        $this->assertDatabaseHas('attendance_entries', [
            'attendance_session_id' => $session->id,
            'student_id' => $studentIds[1],
            'status' => 'excused',
            'is_absent' => false,
        ]);
        $this->assertDatabaseHas('attendance_entries', [
            'attendance_session_id' => $session->id,
            'student_id' => $studentIds[2],
            'status' => 'late',
            'is_absent' => false,
        ]);

        $this->get(route('attendance.index', ['date' => $date, 'term' => 'final']))
            ->assertOk()
            ->assertSee('data-status-count="absent">1</strong>', false)
            ->assertSee('data-status-count="excused">1</strong>', false)
            ->assertSee('data-status-count="late">1</strong>', false)
            ->assertSee('value="excused" selected', false)
            ->assertSee('value="late" selected', false);

        $this->get(route('workbook.show', [
            'sheet' => 'attendance-record',
            'course' => $course->id,
            'year' => '2026-2027',
            'date_from' => $date,
            'date_to' => $date,
        ]))
            ->assertOk()
            ->assertSee('Dec 10, 2026: Excused')
            ->assertSee('Dec 10, 2026: Late');
    }

    public function test_attendance_statuses_reject_students_outside_the_current_course(): void
    {
        $this->signInAsTeacher();
        $course = Course::firstOrFail();
        $otherCourse = User::factory()->create()->courses()->create([
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'OTHER 101',
            'course_title' => 'Other Course',
            'section' => 'OTHER 101-A',
            'credits' => 3,
        ]);
        $otherStudent = $otherCourse->students()->create([
            'student_number' => 'TEST-STUDENT-OTHER-COURSE',
            'last_name' => 'Other',
            'first_name' => 'Student',
        ]);

        $this->post(route('attendance.store'), [
            'date' => '2026-12-10',
            'statuses' => [$otherStudent->id => 'late'],
        ])->assertSessionHasErrors('statuses');

        $this->assertDatabaseMissing('attendance_sessions', [
            'course_id' => $course->id,
            'date' => '2026-12-10',
        ]);
    }

    public function test_attendance_register_separates_terms_and_applies_workbook_percentages(): void
    {
        $teacher = User::factory()->create();
        $course = $teacher->courses()->create([
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'ENTREP 102',
            'course_title' => 'Entrepreneurship',
            'section' => 'ENTREP 102-A',
            'credits' => 3,
        ]);
        $student = $course->students()->create([
            'student_number' => 'TEST-STUDENT-ATTENDANCE',
            'last_name' => 'Santos',
            'first_name' => 'Alex',
        ]);
        $this->actingAs($teacher);

        $this->post(route('attendance.store'), [
            'date' => '2026-03-18',
            'term' => 'midterm',
            'absent' => [$student->id],
        ])->assertSessionHasNoErrors();

        $this->post(route('attendance.store'), [
            'date' => '2026-06-18',
            'term' => 'final',
            'absent' => [$student->id],
        ])->assertSessionHasNoErrors();

        $this->get(route('attendance.index', ['date' => '2026-06-18', 'term' => 'final']))
            ->assertOk()
            ->assertSee('94.44%')
            ->assertSee('97.22%');
    }

    public function test_assessment_scores_are_persisted_and_reject_values_above_maximum(): void
    {
        $this->signInAsTeacher();
        $assessment = Assessment::where('title', 'Midterm written work 1')->firstOrFail();
        $student = Student::where('student_number', 'DEMO-0001')->firstOrFail();

        $this->post(route('assessments.scores', $assessment), [
            'scores' => [$student->id => '8.5'],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('student_scores', [
            'student_id' => $student->id,
            'assessment_id' => $assessment->id,
            'score' => 8.5,
        ]);

        $this->post(route('assessments.scores', $assessment), [
            'scores' => [$student->id => '11'],
        ])->assertSessionHasErrors('scores.'.$student->id);
    }

    public function test_guest_is_redirected_to_sign_in_before_opening_class_records(): void
    {
        auth()->logout();

        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_instructor_can_sign_in_with_their_account(): void
    {
        auth()->logout();
        $this->seed(GradebookSeeder::class);
        $user = User::factory()->create([
            'email' => 'instructor@example.test',
            'password' => Hash::make('a-strong-instructor-password'),
        ]);
        $course = Course::whereNull('teacher_id')->firstOrFail();
        $course->teacher()->associate($user);
        $course->save();

        $this->post(route('login.store'), [
            'email' => 'instructor@example.test',
            'password' => 'a-strong-instructor-password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_roster_status_updates_are_reflected_in_the_grade_report(): void
    {
        $this->signInAsTeacher();
        $student = Student::where('student_number', 'DEMO-0001')->firstOrFail();

        $this->patch(route('students.status', $student), ['status' => 'dropped'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'status' => 'dropped',
        ]);
        $this->get(route('grades.index'))->assertSee('Dropped');
    }
}
