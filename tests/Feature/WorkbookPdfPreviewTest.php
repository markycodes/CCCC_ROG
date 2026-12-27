<?php

namespace Tests\Feature;

use App\Models\AttendanceEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class WorkbookPdfPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_workbook_preview_is_a_legal_size_pdf(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $response = $this->actingAs($admin)
            ->get(route('admin.workbook.preview', ['sheet' => 'student-names']));

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $pdf = $response->getContent();

        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertStringContainsString('/MediaBox [0.000 0.000 612.000 936.000]', $pdf);
        $this->assertGreaterThanOrEqual(
            6,
            substr_count($pdf, '/Subtype /Image'),
            'The PDF must embed all header and footer logos.'
        );
        $this->assertStringContainsString('inline', $response->headers->get('content-disposition'));
    }

    public function test_attendance_record_preview_is_landscape_and_fits_thirty_students_on_one_page(): void
    {
        $pdf = $this->attendanceRecordPdf(30);

        $this->assertStringContainsString('/MediaBox [0.000 0.000 936.000 612.000]', $pdf);
        if (extension_loaded('gd')) {
            $this->assertStringContainsString('/Subtype /Image', $pdf);
        }
        preg_match_all('/\/Type\s*\/Page\b/', $pdf, $pages);
        $this->assertSame(1, count($pages[0]));
    }

    public function test_attendance_record_preview_starts_a_new_page_after_thirty_students(): void
    {
        $pdf = $this->attendanceRecordPdf(31);

        preg_match_all('/\/Type\s*\/Page\b/', $pdf, $pages);

        $this->assertSame(2, count($pages[0]));
    }

    public function test_performance_tasks_preview_is_landscape_and_uses_shared_header_assets(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $response = $this->actingAs($admin)
            ->get(route('admin.workbook.preview', ['sheet' => 'performance-tasks']));

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $pdf = $response->getContent();

        $this->assertStringContainsString('/MediaBox [0.000 0.000 936.000 612.000]', $pdf);
        if (extension_loaded('gd')) {
            $this->assertStringContainsString('/Subtype /Image', $pdf);
        }
        preg_match_all('/\/Type\s*\/Page\b/', $pdf, $pages);
        $this->assertSame(1, count($pages[0]));
    }

    public function test_performance_tasks_fits_thirty_students_on_one_page(): void
    {
        $this->assertSame(1, $this->workbookSheetPdfPageCount('performance-tasks', 30));
    }

    public function test_performance_tasks_starts_a_new_page_after_thirty_students(): void
    {
        $this->assertSame(2, $this->workbookSheetPdfPageCount('performance-tasks', 31));
    }

    public function test_performance_tasks_template_renders_dynamic_term_scores_and_totals(): void
    {
        $assessments = collect([
            (object) ['id' => 1, 'term' => 'midterm', 'category' => 'performance', 'position' => 1, 'max_score' => 100],
            (object) ['id' => 2, 'term' => 'final', 'category' => 'performance', 'position' => 1, 'max_score' => 50],
            (object) ['id' => 3, 'term' => 'final', 'category' => 'performance', 'position' => 2, 'max_score' => 50],
            (object) ['id' => 4, 'term' => 'final', 'category' => 'performance', 'position' => 3, 'max_score' => 50],
        ]);
        $course = (object) [
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'GED 1009',
            'course_title' => 'Life and Works of Rizal',
            'section' => 'ENTREP 102',
            'schedule' => 'MTH - 7:00-8:30 AM',
            'credits' => 3,
            'room' => '102',
            'teacher' => (object) ['name' => 'Dario A. Abrenica, DPA'],
            'assessments' => $assessments,
        ];
        $student = (object) [
            'scores' => collect([
                (object) ['assessment_id' => 1, 'score' => 90],
                (object) ['assessment_id' => 2, 'score' => 50],
                (object) ['assessment_id' => 3, 'score' => 50],
                (object) ['assessment_id' => 4, 'score' => 40],
            ]),
        ];
        $html = view('workbook.templates.performance-tasks', [
            'course' => $course,
            'sheetSlug' => 'performance-tasks',
            'students' => collect([$student]),
            'sheet' => ['sections' => [['rows' => [[
                1, '2026002999', 'ABAIGAR', 'ROCHELLE', 'C',
                'Task 1: 90.00 / 100.00', 90, '95.00%', 28.5,
                'Task 1: 50.00 / 50.00; Task 2: 50.00 / 50.00; Task 3: 40.00 / 50.00',
                140, '96.67%', 29,
            ]]]]],
        ])->render();

        $this->assertStringContainsString('<header class="pdf-header', $html);
        $this->assertStringNotContainsString('performance-print-header', $html);
        $this->assertStringContainsString('<footer class="pdf-footer">', $html);
        $this->assertStringContainsString('Performance Tasks</td>', $html);
        $this->assertMatchesRegularExpression(
            '/\.performance-table thead th\s*\{[^}]*font-size:\s*6\.5pt;/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.performance-table tbody td\s*\{[^}]*height:\s*12pt;/s',
            $html
        );
        $this->assertStringContainsString('MIDTERM</th>', $html);
        $this->assertStringContainsString('FINALS</th>', $html);
        $this->assertSame(3, substr_count($html, '>50</th>'));
        $this->assertStringContainsString('>100</th>', $html);
        $this->assertStringContainsString('<td>90</td>', $html);
        $this->assertSame(2, substr_count($html, '<td>50</td>'));
        $this->assertStringContainsString('<td>40</td>', $html);
        $this->assertStringContainsString('<td class="total-cell">140</td>', $html);
        $this->assertStringContainsString('<td>95.00</td>', $html);
        $this->assertStringContainsString('<td>96.67</td>', $html);
        $this->assertStringContainsString('<td class="points-cell">29</td>', $html);
        $this->assertMatchesRegularExpression(
            '/<td class="total-cell">90<\/td>\s*<td class="term-gap"><\/td>\s*<td>95\.00<\/td>/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<td class="points-cell">29<\/td>\s*<td class="term-gap"><\/td>\s*<td>50<\/td>/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.performance-table thead \.heading-spacer,\s*\.performance-table \.term-gap\s*\{[^}]*border:\s*none;/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.performance-table thead \.group-row th,\s*\.performance-table thead \.weight-row th\s*\{[^}]*border:\s*none;/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.performance-table thead \.weight-row \.midterm-band,\s*\.performance-table thead \.weight-row \.final-band,\s*\.performance-table thead \.weight-row \.total-column,\s*\.performance-table thead \.weight-row \.term-weight\s*\{[^}]*background:\s*#f4d0b3;/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.performance-table thead \.weight-row \.weight-gap\s*\{[^}]*background:\s*#f4d0b3;/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.performance-table thead \.weight-row \.final-weight-gap\s*\{[^}]*background:\s*#fff;/s',
            $html
        );
        $this->assertStringContainsString('<th class="term-gap weight-gap final-weight-gap"', $html);
        $this->assertStringContainsString('<th class="term-weight final-weight"', $html);
        $this->assertMatchesRegularExpression(
            '/\.performance-table thead \.weight-row \.final-band,\s*\.performance-table thead \.weight-row \.final-total-column\s*\{[^}]*background:\s*#dce8f4;\s*border-bottom:\s*\.45pt solid #222;/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<th class="total-column" width="[^"]+" style="width: [^"]+">Total<\/th>/',
            $html
        );
        $this->assertStringContainsString('<th class="total-column final-total-column"', $html);
        $this->assertMatchesRegularExpression(
            '/\.performance-table thead \.weight-row \.final-weight\s*\{[^}]*background:\s*#fff;\s*border-bottom:\s*\.45pt solid #222;/s',
            $html
        );
        preg_match_all('/<tr class="weight-row">(.*?)<\/tr>/s', $html, $weightRows);
        $this->assertMatchesRegularExpression(
            '/<th class="term-weight" width="[^"]+" style="width: [^"]+"><\/th>\s*<th class="term-weight" width="[^"]+" style="width: [^"]+">30%<\/th>/',
            $weightRows[1][0]
        );
        $this->assertMatchesRegularExpression(
            '/<th class="term-weight final-weight" width="[^"]+" style="width: [^"]+"><\/th>\s*<th class="term-weight final-weight" width="[^"]+" style="width: [^"]+">30%<\/th>/',
            $weightRows[1][0]
        );
        $this->assertMatchesRegularExpression(
            '/\.performance-table thead \.final-column\s*\{[^}]*background:\s*#fff;/s',
            $html
        );
        preg_match('/<tr class="column-row">(.*?)<\/tr>/s', $html, $columnHeaders);
        preg_match_all('/<th class="midterm-column(?: midterm-(?:score|summary)-column)?"/', $columnHeaders[1], $midtermColumns);
        preg_match_all('/<th class="midterm-column midterm-score-column"/', $columnHeaders[1], $midtermScoreColumns);
        preg_match_all('/<th class="midterm-column midterm-summary-column"/', $columnHeaders[1], $midtermSummaryColumns);
        preg_match_all('/<th class="final-column"/', $columnHeaders[1], $finalColumns);
        $this->assertSame(7, count($midtermColumns[0]));
        $this->assertSame(5, count($midtermScoreColumns[0]));
        $this->assertSame(2, count($midtermSummaryColumns[0]));
        $this->assertSame(7, count($finalColumns[0]));
        $this->assertMatchesRegularExpression(
            '/\.performance-table thead \.midterm-score-column\s*\{[^}]*background:\s*#fff;/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.performance-table thead \.midterm-summary-column\s*\{[^}]*background:\s*#fff;/s',
            $html
        );
        $this->assertMatchesRegularExpression('/@page\s*\{\s*margin:\s*\.96in \.34in \.82in;/s', $html);
        $this->assertMatchesRegularExpression(
            '/\.pdf-header\.performance-header\s*\{\s*top:\s*-\.80in;/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.pdf-header\.performance-header \.pdf-logos\s*\{\s*padding-left:\s*\.12in;\s*padding-right:\s*0;\s*width:\s*42%;\s*white-space:\s*nowrap;/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.pdf-header\.performance-header table\s*\{\s*table-layout:\s*fixed;/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.pdf-header\.performance-header \.pdf-heading\s*\{\s*padding-left:\s*0;/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.pdf-header\.performance-header \.pdf-logos img:last-child\s*\{\s*margin-right:\s*0;/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<td class="pdf-logos">.*?<\/td>\s*<td class="pdf-heading">/s',
            $html
        );
        $this->assertMatchesRegularExpression('/\.pdf-footer\s*\{\s*bottom:\s*-\.75in;/s', $html);
    }

    public function test_assessment_maximum_totals_are_blank_when_no_tasks_exist(): void
    {
        $course = (object) [
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'CDI 2101',
            'course_title' => 'Fundamentals of Criminal Investigation and Intelligence',
            'section' => '202',
            'schedule' => '',
            'credits' => null,
            'room' => null,
            'teacher' => (object) ['name' => 'Professor Sample'],
            'assessments' => collect(),
        ];

        foreach (['performance-tasks', 'written-works'] as $sheetSlug) {
            $html = view('workbook.templates.'.$sheetSlug, [
                'course' => $course,
                'sheetSlug' => $sheetSlug,
                'students' => collect(),
                'sheet' => ['sections' => [['rows' => []]]],
            ])->render();

            preg_match('/<tr class="column-row">(.*?)<\/tr>/s', $html, $columnHeaders);
            preg_match_all('/<th class="total-column"[^>]*><\/th>/', $columnHeaders[1], $blankTotals);
            $this->assertSame(2, count($blankTotals[0]));
        }
    }

    public function test_unrecorded_performance_and_written_scores_render_blank_with_zero_totals_and_default_points(): void
    {
        foreach ([
            'performance-tasks' => 'performance',
            'written-works' => 'written',
        ] as $sheetSlug => $category) {
            $course = (object) [
                'semester' => '1st Semester',
                'academic_year' => '2026-2027',
                'course_code' => 'GED 1009',
                'course_title' => 'Life and Works of Rizal',
                'section' => 'BPA 101',
                'schedule' => '',
                'credits' => 3,
                'room' => '102',
                'teacher' => (object) ['name' => 'Professor Sample'],
                'assessments' => collect([
                    (object) ['id' => 1, 'term' => 'midterm', 'category' => $category, 'position' => 1, 'max_score' => 10],
                    (object) ['id' => 2, 'term' => 'final', 'category' => $category, 'position' => 1, 'max_score' => 10],
                ]),
            ];
            $student = (object) ['scores' => collect()];
            $html = view('workbook.templates.'.$sheetSlug, [
                'course' => $course,
                'sheetSlug' => $sheetSlug,
                'students' => collect([$student]),
                'sheet' => ['sections' => [['rows' => [[
                    1, '2026000001', 'EXAMPLE', 'STUDENT', 'A',
                    '', 0, '50.00%', 15,
                    '', 0, '50.00%', 15,
                ]]]]],
            ])->render();

            preg_match('/<tbody>\s*<tr>(.*?)<\/tr>\s*<\/tbody>/s', $html, $studentRow);
            $studentRowHtml = $studentRow[1] ?? '';

            $this->assertSame(10, substr_count($studentRowHtml, '<td></td>'));
            $this->assertSame(2, substr_count($studentRowHtml, '<td class="total-cell">0</td>'));
            $this->assertSame(2, substr_count($studentRowHtml, '<td>50.00</td>'));
            $this->assertSame(2, substr_count($studentRowHtml, '<td class="points-cell">15</td>'));
        }
    }

    public function test_written_works_preview_is_landscape_and_uses_shared_header_assets(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $response = $this->actingAs($admin)
            ->get(route('admin.workbook.preview', ['sheet' => 'written-works']));

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $pdf = $response->getContent();

        $this->assertStringContainsString('/MediaBox [0.000 0.000 936.000 612.000]', $pdf);
        if (extension_loaded('gd')) {
            $this->assertStringContainsString('/Subtype /Image', $pdf);
        }
        preg_match_all('/\/Type\s*\/Page\b/', $pdf, $pages);
        $this->assertSame(1, count($pages[0]));
    }

    public function test_written_works_fits_thirty_students_on_one_page(): void
    {
        $this->assertSame(1, $this->workbookSheetPdfPageCount('written-works', 30));
    }

    public function test_written_works_starts_a_new_page_after_thirty_students(): void
    {
        $this->assertSame(2, $this->workbookSheetPdfPageCount('written-works', 31));
    }

    public function test_written_works_template_renders_five_score_columns_before_each_total(): void
    {
        $assessments = collect([
            (object) ['id' => 11, 'term' => 'midterm', 'category' => 'written', 'position' => 1, 'max_score' => 10],
            (object) ['id' => 12, 'term' => 'midterm', 'category' => 'written', 'position' => 2, 'max_score' => 10],
            (object) ['id' => 13, 'term' => 'midterm', 'category' => 'written', 'position' => 3, 'max_score' => 15],
            (object) ['id' => 14, 'term' => 'midterm', 'category' => 'written', 'position' => 4, 'max_score' => 10],
            (object) ['id' => 21, 'term' => 'final', 'category' => 'written', 'position' => 1, 'max_score' => 20],
            (object) ['id' => 22, 'term' => 'final', 'category' => 'written', 'position' => 2, 'max_score' => 10],
            (object) ['id' => 23, 'term' => 'final', 'category' => 'written', 'position' => 3, 'max_score' => 10],
            (object) ['id' => 24, 'term' => 'final', 'category' => 'written', 'position' => 4, 'max_score' => 20],
        ]);
        $course = (object) [
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'GED 1009',
            'course_title' => 'Life and Works of Rizal',
            'section' => 'ENTREP 102',
            'schedule' => 'MTH - 8:00-8:30 AM',
            'credits' => 3,
            'room' => '102',
            'teacher' => (object) ['name' => 'Dario A. Abrenica, DPA'],
            'assessments' => $assessments,
        ];
        $student = (object) [
            'scores' => collect([
                (object) ['assessment_id' => 11, 'score' => 9],
                (object) ['assessment_id' => 12, 'score' => 6],
                (object) ['assessment_id' => 13, 'score' => 15],
                (object) ['assessment_id' => 14, 'score' => 9],
                (object) ['assessment_id' => 21, 'score' => 19],
                (object) ['assessment_id' => 22, 'score' => 10],
                (object) ['assessment_id' => 23, 'score' => 10],
                (object) ['assessment_id' => 24, 'score' => 10],
            ]),
        ];
        $html = view('workbook.templates.written-works', [
            'course' => $course,
            'sheetSlug' => 'written-works',
            'students' => collect([$student]),
            'sheet' => ['sections' => [['rows' => [[
                1, '2026002999', 'ABAIGAR', 'ROCHELLE', 'C',
                'Task 1: 9.00 / 10.00; Task 2: 6.00 / 10.00; Task 3: 15.00 / 15.00; Task 4: 9.00 / 10.00',
                39, '93.33%', 28,
                'Task 1: 19.00 / 20.00; Task 2: 10.00 / 10.00; Task 3: 10.00 / 10.00; Task 4: 10.00 / 20.00',
                49, '90.83%', 27.25,
            ]]]]],
        ])->render();

        $this->assertStringContainsString('<header class="pdf-header', $html);
        $this->assertStringContainsString('<footer class="pdf-footer">', $html);
        $this->assertStringContainsString('Written Works</td>', $html);
        $this->assertStringContainsString('performance-header', $html);
        $this->assertStringContainsString('MIDTERM</th>', $html);
        $this->assertStringContainsString('FINALS</th>', $html);
        $this->assertStringContainsString('>45</th>', $html);
        $this->assertStringContainsString('>60</th>', $html);
        $this->assertStringContainsString('>20</th>', $html);
        $this->assertMatchesRegularExpression(
            '/\.written-table tbody td\s*\{[^}]*height:\s*12pt;/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.written-table thead th\s*\{[^}]*font-size:\s*6\.5pt;/s',
            $html
        );
        $this->assertStringContainsString('<td>9</td>', $html);
        $this->assertStringContainsString('<td>19</td>', $html);
        $this->assertStringContainsString('<td class="total-cell">39</td>', $html);
        $this->assertStringContainsString('<td class="total-cell">49</td>', $html);
        $this->assertStringContainsString('<td>93.33</td>', $html);
        $this->assertStringContainsString('<td>90.83</td>', $html);
        $this->assertStringContainsString('<td class="points-cell">27</td>', $html);
        $this->assertMatchesRegularExpression('/@page\s*\{\s*margin:\s*\.96in \.34in \.82in;/s', $html);
        $this->assertMatchesRegularExpression(
            '/\.pdf-header\.performance-header\s*\{\s*top:\s*-\.80in;/s',
            $html
        );
        $this->assertMatchesRegularExpression('/\.pdf-footer\s*\{\s*bottom:\s*-\.75in;/s', $html);

        preg_match('/<tr class="column-row">(.*?)<\/tr>/s', $html, $columnHeaders);
        preg_match_all('/<th class="midterm-column midterm-score-column"/', $columnHeaders[1], $midtermColumns);
        preg_match_all('/<th class="final-column final-score-column"/', $columnHeaders[1], $finalColumns);
        $this->assertSame(5, count($midtermColumns[0]));
        $this->assertSame(5, count($finalColumns[0]));
        $this->assertMatchesRegularExpression(
            '/<th class="midterm-column midterm-score-column"[^>]*>10<\/th>\s*<th class="midterm-column midterm-score-column"[^>]*>10<\/th>\s*<th class="midterm-column midterm-score-column"[^>]*>15<\/th>\s*<th class="midterm-column midterm-score-column"[^>]*>10<\/th>\s*<th class="midterm-column midterm-score-column"[^>]*><\/th>\s*<th class="total-column"[^>]*>45<\/th>/',
            $columnHeaders[1]
        );
        $this->assertMatchesRegularExpression(
            '/<th class="final-column final-score-column"[^>]*>20<\/th>\s*<th class="final-column final-score-column"[^>]*>10<\/th>\s*<th class="final-column final-score-column"[^>]*>10<\/th>\s*<th class="final-column final-score-column"[^>]*>20<\/th>\s*<th class="final-column final-score-column"[^>]*><\/th>\s*<th class="total-column"[^>]*>60<\/th>/',
            $columnHeaders[1]
        );
    }

    public function test_major_exams_preview_is_portrait_and_uses_shared_header_assets(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $response = $this->actingAs($admin)
            ->get(route('admin.workbook.preview', ['sheet' => 'major-exams']));

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $pdf = $response->getContent();

        $this->assertStringContainsString('/MediaBox [0.000 0.000 612.000 936.000]', $pdf);
        if (extension_loaded('gd')) {
            $this->assertStringContainsString('/Subtype /Image', $pdf);
        }
        preg_match_all('/\/Type\s*\/Page\b/', $pdf, $pages);
        $this->assertSame(1, count($pages[0]));
    }

    public function test_major_exams_fits_thirty_students_per_page(): void
    {
        $this->assertSame(1, $this->workbookSheetPdfPageCount('major-exams', 30));
    }

    public function test_major_exams_starts_a_new_page_after_thirty_students(): void
    {
        $this->assertSame(2, $this->workbookSheetPdfPageCount('major-exams', 31));
    }

    public function test_major_exams_template_renders_metadata_question_maximums_and_exam_scores(): void
    {
        $course = (object) [
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'GED 1009',
            'course_title' => 'Life and Works of Rizal',
            'section' => 'ENTREP 102',
            'schedule' => 'MTH - 7:00-8:30 AM',
            'credits' => 3,
            'room' => '102',
            'department' => 'IABME',
            'teacher' => (object) [
                'name' => 'Professor Sample',
                'programHead' => (object) ['name' => 'Coordinator Sample'],
            ],
            'assessments' => collect([
                (object) ['term' => 'midterm', 'category' => 'major', 'max_score' => 100],
                (object) ['term' => 'final', 'category' => 'major', 'max_score' => 100],
                (object) ['term' => 'final', 'category' => 'final_output', 'max_score' => 25],
            ]),
        ];
        $html = view('workbook.templates.major-exams', [
            'course' => $course,
            'sheetSlug' => 'major-exams',
            'sheet' => ['sections' => [['rows' => [[
                1, '2026002999', 'ABAIGAR', 'ROCHELLE', 'C', 74, '87.00%', 77, '88.50%', 20, '90.00%',
            ]]]]],
        ])->render();

        $this->assertStringContainsString('<header class="pdf-header', $html);
        $this->assertStringContainsString('<footer class="pdf-footer">', $html);
        $this->assertStringContainsString('MAJOR EXAM RECORDS', $html);
        $this->assertStringContainsString('COORDINATOR SAMPLE', $html);
        $this->assertStringContainsString('IABME', $html);
        $this->assertStringContainsString('PROFESSOR SAMPLE', $html);
        $this->assertStringContainsString('Note: If AD (Authorized Dropped), encode -100', $html);
        $this->assertSame(2, substr_count($html, '>100</th>'));
        $this->assertStringContainsString('>25</th>', $html);
        $this->assertStringContainsString('color: #ff0000;', $html);
        $this->assertStringContainsString('background: #fcd5b4;', $html);
        $this->assertStringContainsString('background: #daeef3;', $html);
        $this->assertSame(1, substr_count($html, 'background: #ffff00;'));
        $this->assertMatchesRegularExpression(
            '/\.major-questions thead \.question-maximum\s*\{[^}]*background:\s*#ffff00;/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.major-records thead \.student-heading\s*\{\s*background:\s*#fcd5b4;/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.major-records thead \.exam-heading\s*\{\s*background:\s*#daeef3;/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.major-records thead th\s*\{[^}]*font-size:\s*7pt;/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<th class="exam-heading" width="[^"]+" style="width: [^"]+">ME Score<\/th>\s*<th class="exam-heading" width="[^"]+" style="width: [^"]+">%<\/th>\s*<th class="exam-heading" width="[^"]+" style="width: [^"]+">FE Score<\/th>\s*<th class="exam-heading" width="[^"]+" style="width: [^"]+">%<\/th>\s*<th class="exam-heading" width="[^"]+" style="width: [^"]+">Final Output<\/th>\s*<th class="exam-heading" width="[^"]+" style="width: [^"]+">%<\/th>/',
            $html
        );
        $this->assertSame(2, substr_count($html, 'class="student-heading" width="3.5%" style="width: 3.5%"'));
        $this->assertStringContainsString('<td width="3.5%" style="width: 3.5%">1</td>', $html);
        $this->assertStringContainsString('<td width="3.5%" style="width: 3.5%">C</td>', $html);
        $this->assertMatchesRegularExpression(
            '/<col width="3\.5%" style="width: 3\.5%">\s*<col width="14\.5%" style="width: 14\.5%">\s*<col width="13\.5%" style="width: 13\.5%">\s*<col width="15%" style="width: 15%">\s*<col width="3\.5%" style="width: 3\.5%">/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<td width="[^"]+" style="width: [^"]+">74<\/td>\s*<td width="[^"]+" style="width: [^"]+">87\.00<\/td>\s*<td width="[^"]+" style="width: [^"]+">77<\/td>\s*<td width="[^"]+" style="width: [^"]+">88\.50<\/td>\s*<td width="[^"]+" style="width: [^"]+">20<\/td>\s*<td width="[^"]+" style="width: [^"]+">90\.00<\/td>/',
            $html
        );
        $this->assertMatchesRegularExpression('/@page\s*\{\s*margin:\s*1\.12in \.34in \.82in;/s', $html);
        $this->assertMatchesRegularExpression('/\.pdf-header\s*\{\s*position:\s*fixed;/', $html);
        $this->assertMatchesRegularExpression('/\.pdf-header\s*\{\s*position:\s*fixed;\s*top:\s*-\.88in;/s', $html);
        $this->assertMatchesRegularExpression('/\.pdf-footer\s*\{\s*position:\s*fixed;/', $html);
        $this->assertMatchesRegularExpression('/\.pdf-footer\s*\{\s*position:\s*fixed;.*?bottom:\s*-\.62in;/s', $html);
    }

    public function test_midterm_grading_sheet_preview_is_landscape_and_uses_shared_header_assets(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $response = $this->actingAs($admin)
            ->get(route('admin.workbook.preview', ['sheet' => 'grading-sheet-midterm']));

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $pdf = $response->getContent();

        $this->assertStringContainsString('/MediaBox [0.000 0.000 936.000 612.000]', $pdf);
        $this->assertGreaterThanOrEqual(
            6,
            substr_count($pdf, '/Subtype /Image'),
            'The PDF must embed all header and footer logos.'
        );
        $this->assertStringContainsString('inline', $response->headers->get('content-disposition'));
    }

    public function test_midterm_grading_sheet_template_renders_grouped_columns_and_student_values(): void
    {
        $html = view('workbook.templates.grading-sheet-midterm', [
            'course' => null,
            'sheetSlug' => 'grading-sheet-midterm',
            'sheet' => ['sections' => [['rows' => [[
                1, '2026002999', 'ABAIGAR', 'ROCHELLE', 'C', '93.33%', 28, '95.00%', 28.5, 74, '87.00%', 34.8, 91.3, 3.25, 'B+', 'Passed',
            ]]]]],
        ])->render();

        $this->assertStringContainsString('Office of the Registrar', $html);
        $this->assertStringContainsString('CITY OF CATBALOGAN', $html);
        $this->assertStringContainsString('MID TERM GRADING SHEET', $html);
        $this->assertMatchesRegularExpression(
            '/\.grading-course-meta \.field-value\s*\{[^}]*font-size:\s*9pt;/s',
            $html
        );
        $this->assertStringContainsString('Written Works</th>', $html);
        $this->assertStringContainsString('Performance Tasks</th>', $html);
        $this->assertStringContainsString('Major Exam</th>', $html);
        $this->assertStringContainsString('background: #f4d0b3;', $html);
        $this->assertStringNotContainsString('#f4d0b1', $html);
        $this->assertStringContainsString('Midterm<br>Grade</th>', $html);
        $this->assertStringContainsString(
            '<th class="result-heading midterm-grade-heading" width="6%" style="width: 6%">Midterm<br>Grade</th>',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.grading-table thead \.midterm-grade-heading\s*\{\s*background:\s*#d9d9d9;/',
            $html
        );
        $this->assertStringContainsString('Point<br>Equivalent</th>', $html);
        $this->assertStringContainsString('Letter<br>Equivalent</th>', $html);
        $this->assertStringContainsString('Remarks</th>', $html);
        $this->assertStringContainsString('>30%</th>', $html);
        $this->assertStringContainsString('>40%</th>', $html);
        $this->assertSame(3, substr_count($html, 'bgcolor="#fff"'));
        $this->assertSame(18, substr_count($html, 'class="grading-spacer"'));
        $this->assertSame(4, substr_count($html, 'class="grading-gap"'));
        $this->assertSame(3, substr_count($html, 'class="grading-gap" width="2.5%" style="width: 2.5%"'));
        $this->assertMatchesRegularExpression(
            '/\.grading-table thead \.grading-spacer\s*\{\s*background:\s*#fff;\s*border:\s*none;/',
            $html
        );
        $this->assertStringContainsString('<td>2026002999</td>', $html);
        $this->assertStringContainsString('<td>93.33</td>', $html);
        $this->assertStringContainsString('<td>28.00</td>', $html);
        $this->assertStringContainsString('<td>74.00</td>', $html);
        $this->assertStringContainsString('<td>87.00</td>', $html);
        $this->assertStringContainsString('<td>34.80</td>', $html);
        $this->assertStringContainsString('<td>91.30</td>', $html);
        $this->assertStringContainsString('<td>3.25</td>', $html);
        $this->assertStringContainsString('<td class="remarks-passed">Passed</td>', $html);
    }

    public function test_midterm_grade_outcome_cells_turn_red_for_failed_or_ud_rows(): void
    {
        $failedRow = array_fill(0, 16, null);
        $failedRow[0] = 1;
        $failedRow[1] = '2026000001';
        $failedRow[2] = 'FAILED';
        $failedRow[3] = 'STUDENT';
        $failedRow[4] = 'A';
        $failedRow[12] = 68;
        $failedRow[13] = 1;
        $failedRow[14] = 'D';
        $failedRow[15] = 'Failed';

        $udRow = array_fill(0, 16, null);
        $udRow[0] = 2;
        $udRow[1] = '2026000002';
        $udRow[2] = 'UD';
        $udRow[3] = 'STUDENT';
        $udRow[4] = 'B';
        $udRow[12] = 'UD';
        $udRow[13] = 'UD';
        $udRow[14] = 'UD';
        $udRow[15] = 'UD';

        $html = view('workbook.templates.grading-sheet-midterm', [
            'course' => null,
            'sheetSlug' => 'grading-sheet-midterm',
            'sheet' => ['sections' => [['rows' => [$failedRow, $udRow]]]],
        ])->render();

        preg_match_all('/<td class="grade-outcome-alert(?:\s[^"]*)?"/', $html, $alertCells);

        $this->assertSame(22, count($alertCells[0]));
        $this->assertMatchesRegularExpression(
            '/<td>1<\/td>\s*<td>2026000001<\/td>\s*<td>FAILED<\/td>\s*<td>STUDENT<\/td>\s*<td>A<\/td>/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<td>2<\/td>\s*<td>2026000002<\/td>\s*<td>UD<\/td>\s*<td>STUDENT<\/td>\s*<td>B<\/td>/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<td class="grade-outcome-alert">68\.00<\/td>\s*<td class="grade-outcome-alert">1\.00<\/td>\s*<td class="grade-outcome-alert">D<\/td>/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<td class="grade-outcome-alert">UD<\/td>\s*<td class="grade-outcome-alert">UD<\/td>\s*<td class="grade-outcome-alert">UD<\/td>/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.grading-table \.grade-outcome-alert\s*\{\s*color:\s*#f00;\s*font-weight:\s*bold;/',
            $html
        );
    }

    public function test_midterm_grading_sheet_shows_one_signature_block_after_the_student_pages(): void
    {
        $course = (object) [
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'CDI 2101',
            'course_title' => 'Fundamentals of Criminal Investigation and Intelligence',
            'credits' => 4,
            'teacher' => (object) ['name' => 'CEFERINA A. LABRO'],
            'section' => '204',
            'room' => '101',
            'schedule' => '0 · 3:00-5:00 PM',
        ];
        $studentRows = [];

        for ($studentNumber = 1; $studentNumber <= 16; $studentNumber++) {
            $studentRows[] = [
                $studentNumber,
                'STUDENT-'.$studentNumber,
                'LAST',
                'FIRST',
                'A',
                '93.33%',
                28,
                '95.00%',
                28.5,
                74,
                '87.00%',
                34.8,
                91.3,
                3.25,
                'B+',
                'Passed',
            ];
        }

        $html = view('workbook.templates.grading-sheet-midterm', [
            'course' => $course,
            'sheetSlug' => 'grading-sheet-midterm',
            'sheet' => ['sections' => [['rows' => $studentRows]]],
        ])->render();

        $lastStudentPosition = strpos($html, '<td>STUDENT-16</td>');
        $submittedPosition = strpos($html, 'Submitted by:');

        $this->assertSame(1, substr_count($html, 'Submitted by:'));
        $this->assertSame(1, substr_count($html, "Professor's Signature over Printed Name"));
        $this->assertSame(1, substr_count($html, "Department Head's Signature over Printed Name"));
        $this->assertSame(2, substr_count($html, 'grading-date-label">Date</div>'));
        $this->assertStringContainsString('CEFERINA A. LABRO', $html);
        $this->assertLessThan($submittedPosition, $lastStudentPosition);
    }

    public function test_midterm_grading_sheet_fits_fifteen_students_on_one_page(): void
    {
        $this->assertSame(1, $this->midtermGradingSheetPdfPageCount(15));
    }

    public function test_midterm_grading_sheet_starts_a_new_page_after_fifteen_students(): void
    {
        $this->assertSame(2, $this->midtermGradingSheetPdfPageCount(16));
    }

    public function test_midterm_grading_sheet_fits_signature_after_forty_one_students(): void
    {
        $this->assertSame(3, $this->midtermGradingSheetPdfPageCount(41));
    }

    public function test_finals_grading_sheet_preview_is_landscape_and_uses_the_shared_header(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $response = $this->actingAs($admin)
            ->get(route('admin.workbook.preview', ['sheet' => 'grading-sheet-finals']));

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $pdf = $response->getContent();

        $this->assertStringContainsString('/MediaBox [0.000 0.000 936.000 612.000]', $pdf);
        if (extension_loaded('gd')) {
            $this->assertStringContainsString('/Subtype /Image', $pdf);
        }
        $this->assertStringContainsString('inline', $response->headers->get('content-disposition'));
    }

    public function test_finals_grading_sheet_template_renders_grouped_final_grade_columns(): void
    {
        $html = view('workbook.templates.grading-sheet-finals', [
            'course' => null,
            'sheetSlug' => 'grading-sheet-finals',
            'sheet' => ['sections' => [['rows' => [[
                1, '2026002999', 'ABAIGAR', 'ROCHELLE', 'C', '90.83%', 27.25, '96.67%', 29,
                77, '88.50%', 13.28, 20, '90.00%', 22.50, 92.03, 91.30, 91.74, 3.50, 'A-', 'Passed',
            ]]]]],
        ])->render();

        $normalizedHtml = preg_replace('/\s+/', '', $html);
        preg_match_all(
            '/<table class="final-grade-table">.*?<tbody>(.*?)<\/tbody>/s',
            $html,
            $studentTableBodies
        );
        preg_match_all('/<tr>/', $studentTableBodies[1][0], $studentTableRows);

        $this->assertStringContainsString('<header class="pdf-header grading-header final-grade-sheet-header">', $html);
        $this->assertMatchesRegularExpression(
            '/\.pdf-header\.grading-header\.final-grade-sheet-header\s*\{\s*top:\s*-1\.32in;/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.grading-header \.pdf-logos\s*\{\s*width:\s*42%;\s*text-align:\s*left;/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.final-course-meta \.field-value\s*\{[^}]*font-size:\s*9pt;/s',
            $html
        );
        $this->assertSame(1, count($studentTableRows[0]));
        $this->assertStringNotContainsString('Institute of Criminal Justice Education and Safety', $html);
        $this->assertStringContainsString('Office of the Registrar', $html);
        $this->assertStringContainsString('<footer class="pdf-footer">', $html);
        $this->assertMatchesRegularExpression('/@page\s*\{\s*margin-top:\s*1\.42in;/s', $html);
        $this->assertMatchesRegularExpression('/\.pdf-footer\s*\{\s*bottom:\s*-\.75in;/s', $html);
        $this->assertStringContainsString(
            '<th class="final-student-heading" width="2.25%" style="width: 2.25%">No.</th>',
            $html
        );
        $this->assertStringContainsString(
            '<th class="final-student-heading" width="2.25%" style="width: 2.25%">MI</th>',
            $html
        );
        $this->assertStringContainsString(
            '<th class="final-student-heading" width="9%" style="width: 9%">Student No.</th>',
            $html
        );
        $this->assertStringContainsString(
            '<th class="final-student-heading" width="8%" style="width: 8%">Last Name</th>',
            $html
        );
        $this->assertStringContainsString(
            '<th class="final-result-heading" width="9.25%" style="width: 9.25%">Remarks</th>',
            $html
        );
        $this->assertStringContainsString(
            '<col width="9.25%" style="width: 9.25%">',
            $html
        );
        $this->assertSame(
            2,
            substr_count(
                $html,
                '<th class="final-heading-spacer" rowspan="2" width="2.25%" style="width: 2.25%"></th>'
            )
        );
        $this->assertStringNotContainsString('class="final-heading-spacer" colspan="5" rowspan="2"', $html);
        $this->assertMatchesRegularExpression(
            '/<td class=""\s+width="2\.25%"\s+style="width: 2\.25%">\s*1\s*<\/td>/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<td class=""\s+width="2\.25%"\s+style="width: 2\.25%">\s*C\s*<\/td>/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.final-course-meta-bottom \.final-meta-offset\s*\{\s*border-right:\s*0;\s*border-left:\s*0;\s*border-bottom:\s*0;/s',
            $html
        );
        $this->assertStringContainsString('FINAL GRADE SHEET', $html);
        $this->assertStringContainsString('Written Activities</th>', $html);
        $this->assertStringContainsString('Performance</th>', $html);
        $this->assertStringContainsString('Major Exam</th>', $html);
        $this->assertStringContainsString('Final Output</th>', $html);
        $this->assertMatchesRegularExpression(
            '/\.final-grade-table thead \.written-weight,\s*\.final-grade-table thead \.performance-weight,\s*\.final-grade-table thead \.major-weight,\s*\.final-grade-table thead \.output-weight,\s*\.final-grade-table thead \.final-result-weight\s*\{\s*background:\s*#fff;/s',
            $html
        );
        $this->assertStringContainsString(
            'class="final-result-weight" width="4%" style="width: 4%">60%</th>',
            $html
        );
        $this->assertStringContainsString(
            'class="final-result-weight" width="4%" style="width: 4%">40%</th>',
            $html
        );
        $this->assertStringContainsString('Pre-Final<br>Grade<br>(60%)</th>', $html);
        $this->assertStringContainsString('Midterm<br>Grade<br>(40%)</th>', $html);
        $this->assertStringContainsString(
            '<th class="final-result-heading final-grade-column" width="4%" style="width: 4%">Final<br>Grade</th>',
            $html
        );
        $this->assertStringContainsString(
            '.final-grade-table thead .final-grade-column,
        .final-grade-table tbody .final-grade-column {
            background-color: #D9D9D9;',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<td class="final-grade-column"\s+width="4%"\s+style="width: 4%">\s*91\.74\s*<\/td>/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.final-grade-table tbody \.final-points-value\s*\{\s*font-weight:\s*bold;/s',
            $html
        );
        preg_match_all('/<td class="[^\"]*final-points-value[^\"]*"[^>]*>\s*([^<]+)\s*<\/td>/', $html, $pointsValues);
        $this->assertSame(['27.25', '29.00', '13.28', '22.50'], array_map('trim', $pointsValues[1]));
        preg_match_all('/<td class="[^\"]*final-exam-value[^\"]*"[^>]*>\s*([^<]+)\s*<\/td>/', $html, $bluePoints);
        $this->assertSame(['13.28', '22.50'], array_map('trim', $bluePoints[1]));

        foreach (['90.83', '27.25', '77.00', '13.28', '22.50', '91.74', '3.50', 'Passed'] as $value) {
            $this->assertStringContainsString('>'.$value.'</td>', $normalizedHtml);
        }
    }

    public function test_finals_grading_sheet_highlights_all_grade_data_for_failed_and_ud_rows(): void
    {
        $failedRow = array_fill(0, 21, null);
        $failedRow[0] = 1;
        $failedRow[1] = '2026000001';
        $failedRow[2] = 'FAILED';
        $failedRow[3] = 'STUDENT';

        for ($columnIndex = 5; $columnIndex < 20; $columnIndex++) {
            $failedRow[$columnIndex] = '1';
        }

        $failedRow[20] = 'Failed';

        $udRow = $failedRow;
        $udRow[0] = 2;
        $udRow[2] = 'UD';
        $udRow[18] = 'UD';
        $udRow[20] = 'UD';

        $html = view('workbook.templates.grading-sheet-finals', [
            'course' => null,
            'sheetSlug' => 'grading-sheet-finals',
            'sheet' => ['sections' => [['rows' => [$failedRow, $udRow]]]],
        ])->render();

        preg_match_all('/<td class="[^"]*grade-outcome-alert[^"]*"/', $html, $alertCells);

        $this->assertSame(32, count($alertCells[0]));
        $this->assertMatchesRegularExpression(
            '/\.final-grade-table \.grade-outcome-alert\s*\{\s*color:\s*#f00;\s*font-weight:\s*bold;/',
            $html
        );
    }

    public function test_grade_remarks_render_failed_in_red_and_passed_in_bold_black(): void
    {
        $templates = [
            ['grading-sheet-midterm', 16, 15, false],
            ['grading-sheet-finals', 21, 20, false],
            ['rog-midterm-grade', 9, 8, true],
            ['rog-final-grade', 10, 9, true],
        ];

        foreach ($templates as [$sheetSlug, $columnCount, $remarksColumnIndex, $isReportOfGrades]) {
            $rows = [];

            foreach (['Failed', 'Passed'] as $index => $remark) {
                $row = array_fill(0, $columnCount, null);
                $row[0] = $index + 1;
                $row[$remarksColumnIndex] = $remark;
                $rows[] = $row;
            }

            $sections = $isReportOfGrades
                ? [['rows' => []], ['rows' => $rows]]
                : [['rows' => $rows]];
            $html = view('workbook.templates.'.$sheetSlug, [
                'course' => null,
                'sheetSlug' => $sheetSlug,
                'sheet' => ['sections' => $sections],
            ])->render();

            $failedClass = $sheetSlug === 'rog-final-grade' ? 'grade-outcome-alert' : 'remarks-failed';
            $this->assertMatchesRegularExpression(
                '/<td class="[^"]*'.$failedClass.'[^"]*"[^>]*>\s*Failed\s*<\/td>/s',
                $html
            );
            $this->assertMatchesRegularExpression(
                '/<td class="remarks-passed"[^>]*>\s*Passed\s*<\/td>/s',
                $html
            );
            $failedStyleSelector = $sheetSlug === 'rog-final-grade' ? '.grade-outcome-alert' : '.remarks-failed';
            $this->assertMatchesRegularExpression(
                '/'.preg_quote($failedStyleSelector, '/').'\s*\{\s*color:\s*#f00;\s*font-weight:\s*bold;/',
                $html
            );
            $this->assertMatchesRegularExpression(
                '/\.remarks-passed\s*\{\s*color:\s*#000;\s*font-weight:\s*bold;/',
                $html
            );
        }
    }

    public function test_finals_grading_sheet_fits_twenty_two_students_on_one_page(): void
    {
        $this->assertSame(1, $this->finalsGradingSheetPdfPageCount(22));
    }

    public function test_finals_grading_sheet_starts_a_new_page_after_twenty_two_students(): void
    {
        $this->assertSame(2, $this->finalsGradingSheetPdfPageCount(23));
    }

    public function test_finals_grading_sheet_fits_signatures_after_forty_one_students(): void
    {
        $this->assertSame(2, $this->finalsGradingSheetPdfPageCount(41));
    }

    public function test_finals_grading_sheet_renders_signature_block_after_student_rows(): void
    {
        $course = (object) [
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'CDI 2101',
            'course_title' => 'Fundamentals of Criminal Investigation and Intelligence',
            'credits' => 4,
            'section' => '204',
            'room' => '101',
            'schedule' => '0 · 3:00-5:00 PM',
            'teacher' => (object) ['name' => 'CEFERINA A. LABRO'],
        ];
        $studentRows = [];

        for ($studentNumber = 1; $studentNumber <= 23; $studentNumber++) {
            $row = array_fill(0, 21, null);
            $row[0] = $studentNumber;
            $row[1] = 'STUDENT-'.$studentNumber;
            $row[2] = 'LAST';
            $row[3] = 'FIRST';
            $row[4] = 'A';
            $studentRows[] = $row;
        }

        $html = view('workbook.templates.grading-sheet-finals', [
            'course' => $course,
            'sheetSlug' => 'grading-sheet-finals',
            'sheet' => ['sections' => [['rows' => $studentRows]]],
        ])->render();

        $lastStudentPosition = strpos($html, 'STUDENT-23');
        $signaturePosition = strpos($html, 'Submitted by:');

        $this->assertSame(1, substr_count($html, 'class="final-signature-block"'));
        $this->assertSame(1, substr_count($html, 'Submitted by:'));
        $this->assertSame(1, substr_count($html, 'Received by:'));
        $this->assertSame(2, substr_count($html, 'Date'));
        $this->assertStringContainsString('CEFERINA A. LABRO', $html);
        $this->assertStringContainsString('LEO CARLO B. RONDINA', $html);
        $this->assertStringContainsString("Professor's Signature over Printed Name", $html);
        $this->assertSame(1, substr_count($html, "Department Head's Signature over Printed Name"));
        $this->assertLessThan($signaturePosition, $lastStudentPosition);
    }

    public function test_rog_midterm_grade_preview_is_portrait_and_uses_shared_header_assets(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $response = $this->actingAs($admin)
            ->get(route('admin.workbook.preview', ['sheet' => 'rog-midterm-grade']));

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $pdf = $response->getContent();

        $this->assertStringContainsString('/MediaBox [0.000 0.000 612.000 936.000]', $pdf);
        if (extension_loaded('gd')) {
            $this->assertStringContainsString('/Subtype /Image', $pdf);
        }
        $this->assertStringContainsString('inline', $response->headers->get('content-disposition'));
    }

    public function test_rog_final_grade_preview_is_portrait_and_uses_shared_header_assets(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $response = $this->actingAs($admin)
            ->get(route('admin.workbook.preview', ['sheet' => 'rog-final-grade']));

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $pdf = $response->getContent();

        $this->assertStringContainsString('/MediaBox [0.000 0.000 612.000 936.000]', $pdf);
        if (extension_loaded('gd')) {
            $this->assertStringContainsString('/Subtype /Image', $pdf);
        }
        $this->assertStringContainsString('inline', $response->headers->get('content-disposition'));
    }

    public function test_rog_midterm_grade_fits_thirty_students_on_one_page(): void
    {
        $this->assertSame(1, $this->rogGradeReportPdfPageCount('rog-midterm-grade', 30));
    }

    public function test_rog_grade_reports_fit_thirty_students_with_long_first_names_on_one_page(): void
    {
        foreach (['rog-midterm-grade', 'rog-final-grade'] as $sheetSlug) {
            $this->assertSame(1, $this->rogGradeReportPdfPageCount($sheetSlug, 30, true), $sheetSlug);
        }
    }

    public function test_rog_midterm_grade_starts_a_new_page_after_thirty_students(): void
    {
        $this->assertSame(2, $this->rogGradeReportPdfPageCount('rog-midterm-grade', 31));
    }

    public function test_rog_midterm_grade_fits_signatories_after_forty_one_students(): void
    {
        $this->assertSame(2, $this->rogGradeReportPdfPageCount('rog-midterm-grade', 41));
    }

    public function test_rog_midterm_grade_renders_a_short_roster_on_one_page(): void
    {
        $this->assertSame(1, $this->rogGradeReportPdfPageCount('rog-midterm-grade', 1));
    }

    public function test_rog_midterm_grade_renders_signatories_after_the_last_student_page(): void
    {
        $course = (object) [
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'department' => 'Criminology',
            'course_code' => 'CDI 2101',
            'course_title' => 'Fundamentals of Criminal Investigation and Intelligence',
            'section' => '204',
            'credits' => 4,
            'schedule' => '0 · 3:00-5:00 PM',
            'room' => '101',
            'teacher' => (object) ['name' => 'CEFERINA A. LABRO'],
        ];
        $studentRows = [];

        for ($studentNumber = 1; $studentNumber <= 31; $studentNumber++) {
            $studentRows[] = [
                $studentNumber,
                'STUDENT-'.$studentNumber,
                'LAST',
                'FIRST',
                'A',
                91.3,
                3.25,
                'B+',
                'Passed',
            ];
        }

        $html = view('workbook.templates.rog-midterm-grade', [
            'course' => $course,
            'sheetSlug' => 'rog-midterm-grade',
            'sheet' => [
                'sections' => [
                    ['rows' => []],
                    ['rows' => $studentRows],
                ],
            ],
        ])->render();

        $lastStudentPosition = strpos($html, '<td>STUDENT-31</td>');
        $signoffPosition = strpos($html, 'SUBMITTED BY:');

        $this->assertSame(1, substr_count($html, 'class="rog-signoff"'));
        $this->assertSame(1, substr_count($html, 'SUBMITTED BY:'));
        $this->assertSame(1, substr_count($html, 'CHECKED BY:'));
        $this->assertSame(1, substr_count($html, 'NOTED:'));
        $this->assertSame(1, substr_count($html, 'SUBMITTED TO:'));
        $this->assertSame(4, substr_count($html, 'SIGNATURE'));
        $this->assertSame(4, substr_count($html, 'DATE'));
        $this->assertStringContainsString('CEFERINA A. LABRO', $html);
        $this->assertStringContainsString('ROSARIO M. CABREZA, PhD', $html);
        $this->assertStringContainsString('LEO CARLO B. RONDINA, PhD', $html);
        $this->assertStringContainsString('ZERRAH JILL LOBREGUITO', $html);
        $this->assertLessThan($signoffPosition, $lastStudentPosition);
    }

    public function test_rog_midterm_grade_template_renders_course_scale_and_student_report(): void
    {
        $html = view('workbook.templates.rog-midterm-grade', [
            'course' => (object) ['credits' => 3, 'room' => 'CRIM RM. 101', 'schedule' => 'TF · 9:00-10:30 AM'],
            'sheetSlug' => 'rog-midterm-grade',
            'sheet' => [
                'sections' => [
                    ['rows' => [
                        ['98–100', '4.00', 'A+'],
                        ['95–97', '3.75', 'A'],
                        ['92–94', '3.50', 'A−'],
                        ['89–91', '3.25', 'B+'],
                        ['86–88', '3.00', 'B'],
                        ['83–85', '2.75', 'B−'],
                        ['79–82', '2.50', 'C+'],
                        ['76–78', '2.25', 'C'],
                        ['75', '2.00', 'C−'],
                        ['Below 75', '1.00', 'D'],
                    ]],
                    ['rows' => [[1, '2026002999', 'ABAIGAR', 'ROCHELLE', 'C', 91.3, 3.25, 'B+', 'Passed']]],
                ],
            ],
        ])->render();

        preg_match_all(
            '/<table class="rog-student-table">.*?<tbody>(.*?)<\/tbody>/s',
            $html,
            $studentTableBodies
        );
        preg_match_all('/<tr>/', $studentTableBodies[1][0], $studentTableRows);

        $this->assertStringContainsString('MIDTERM REPORT OF GRADES', $html);
        $this->assertSame(1, count($studentTableRows[0]));
        $this->assertStringContainsString('GRADING SYSTEM</th>', $html);
        $this->assertMatchesRegularExpression('/@page\s*\{\s*margin-top:\s*1\.52in;/s', $html);
        $this->assertMatchesRegularExpression('/\.pdf-footer\s*\{\s*bottom:\s*-\.72in;/s', $html);
        $this->assertMatchesRegularExpression(
            '/<td width="47%" style="width: 47%"><span class="field-label">Academic Year<\/span>/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<td width="25%" style="width: 25%"><span class="field-label">Department<\/span>/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<td width="47%" style="width: 47%"><span class="field-label">Credit<\/span>/',
            $html
        );
        $this->assertStringContainsString('<span class="field-value">3 Units</span>', $html);
        $this->assertStringContainsString('<span class="field-value">ROOM 101</span>', $html);
        $this->assertStringContainsString('<span class="field-value">TUESDAY/FRIDAY</span>', $html);
        $this->assertMatchesRegularExpression(
            '/<td width="25%" style="width: 25%"><span class="field-label">Day<\/span>/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<td width="28%" style="width: 28%"><span class="field-label">Room<\/span>/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<td width="47%" style="width: 47%"><span class="field-label">Professor<\/span>/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<td width="25%" style="width: 25%"><span class="field-label">Time<\/span>/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.rog-grade-scale th\s*\{[^}]*border-bottom:\s*\.6pt solid #222;/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.rog-course-frame > tbody > tr > \.rog-scale-cell\s*\{[^}]*vertical-align:\s*top;/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.rog-course-meta \.field-value\s*\{[^}]*font-size:\s*9pt;/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.rog-grade-scale td\s*\{[^}]*font-size:\s*6pt;[^}]*white-space:\s*nowrap;/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.rog-student-table tbody td\s*\{\s*height:\s*13pt;\s*font-size:\s*9pt;\s*line-height:\s*1;/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.rog-grade-scale th\s*\{[^}]*height:\s*20pt;/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<td>A\+<\/td>\s*<td class="grade-scale-gap"><\/td>\s*<td>83 - 85<\/td>/s',
            $html
        );
        $this->assertStringContainsString('<td>A+</td>', $html);
        $this->assertStringContainsString('<td>B+</td>', $html);
        $this->assertStringContainsString('<td>C+</td>', $html);
        $this->assertStringContainsString('<td>A-</td>', $html);
        $this->assertStringContainsString('<td>B-</td>', $html);
        $this->assertStringContainsString('<td>C-</td>', $html);
        $this->assertStringNotContainsString('−', $html);
        $this->assertStringContainsString('98 - 100', $html);
        $this->assertStringContainsString('Below 75', $html);
        $this->assertStringContainsString('Department', $html);
        $this->assertStringContainsString('As per Board Resolution No. XXXX, Series 2024', $html);
        $this->assertStringContainsString('Midterm<br>Grade</th>', $html);
        $this->assertMatchesRegularExpression(
            '/\.rog-student-table tbody td:nth-child\(3\),\s*\.rog-student-table tbody td:nth-child\(4\)\s*\{\s*text-align:\s*justify;\s*text-align-last:\s*justify;\s*white-space:\s*normal;/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<th width="13%" style="width: 13%">Student No\.<\/th>\s*<th width="14%" style="width: 14%">Last Name<\/th>\s*<th width="21%" style="width: 21%">First Name<\/th>/',
            $html
        );
        $this->assertStringContainsString('Point Equiv</th>', $html);
        $this->assertStringContainsString('Letter Equiv</th>', $html);
        $this->assertStringContainsString('<td>91.30</td>', $html);
        $this->assertStringContainsString('<td>3.25</td>', $html);
        $this->assertStringContainsString('<td class="remarks-passed">Passed</td>', $html);
        $this->assertStringContainsString('Brgy. Payao, Catbalogan City, Samar, Philippines 6700', $html);
    }

    public function test_rog_midterm_grade_highlights_failed_and_ud_outcomes_in_red(): void
    {
        $failedRow = array_fill(0, 9, null);
        $failedRow[5] = 68;
        $failedRow[6] = 1;
        $failedRow[7] = 'D';
        $failedRow[8] = 'Failed';

        $udRow = array_fill(0, 9, null);
        $udRow[5] = 66.44;
        $udRow[6] = 'UD';
        $udRow[7] = 'UD';
        $udRow[8] = 'UD';

        $html = view('workbook.templates.rog-midterm-grade', [
            'course' => null,
            'sheetSlug' => 'rog-midterm-grade',
            'sheet' => ['sections' => [['rows' => []], ['rows' => [$failedRow, $udRow]]]],
        ])->render();

        $this->assertMatchesRegularExpression(
            '/<td class="grade-outcome-alert">68\.00<\/td>\s*<td class="grade-outcome-alert">1\.00<\/td>\s*<td class="grade-outcome-alert">D<\/td>/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<td class="grade-outcome-alert">66\.44<\/td>\s*<td class="grade-outcome-alert">UD<\/td>\s*<td class="grade-outcome-alert">UD<\/td>/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.rog-student-table \.grade-outcome-alert\s*\{\s*color:\s*#f00;\s*font-weight:\s*bold;/',
            $html
        );
    }

    public function test_rog_final_grade_fits_thirty_students_on_one_page(): void
    {
        $this->assertSame(1, $this->rogGradeReportPdfPageCount('rog-final-grade', 30));
    }

    public function test_rog_final_grade_starts_a_new_page_after_thirty_students(): void
    {
        $this->assertSame(2, $this->rogGradeReportPdfPageCount('rog-final-grade', 31));
    }

    public function test_rog_final_grade_fits_signatories_after_forty_one_students(): void
    {
        $this->assertSame(2, $this->rogGradeReportPdfPageCount('rog-final-grade', 41));
    }

    public function test_rog_final_grade_template_renders_all_scale_rows_and_final_report_columns(): void
    {
        $html = view('workbook.templates.rog-final-grade', [
            'course' => (object) ['credits' => 3, 'room' => '101', 'schedule' => 'TF · 9:00-10:30 AM'],
            'sheetSlug' => 'rog-final-grade',
            'sheet' => [
                'sections' => [
                    ['rows' => [
                        ['98–100', '4.00', 'A+'],
                        ['95–97', '3.75', 'A'],
                        ['92–94', '3.50', 'A−'],
                        ['89–91', '3.25', 'B+'],
                        ['86–88', '3.00', 'B'],
                        ['83–85', '2.75', 'B−'],
                        ['79–82', '2.50', 'C+'],
                        ['76–78', '2.25', 'C'],
                        ['75', '2.00', 'C−'],
                        ['69.5–74', '1.00', 'D'],
                        ['Below 69.5', 'UD', 'UD'],
                    ]],
                    ['rows' => [[1, '2026002999', 'abaigar', 'rochelle', 'c', 91.3, 92.4, '3.50', 'A-', 'Passed']]],
                ],
            ],
        ])->render();

        preg_match_all(
            '/<table class="rog-student-table">.*?<tbody>(.*?)<\/tbody>/s',
            $html,
            $studentTableBodies
        );
        preg_match_all('/<tr>/', $studentTableBodies[1][0], $studentTableRows);

        $this->assertStringContainsString('<header class="pdf-header grading-header', $html);
        $this->assertStringContainsString('<footer class="pdf-footer">', $html);
        $this->assertStringContainsString('Office of the Registrar', $html);
        $this->assertStringContainsString('REPORT OF GRADES', $html);
        $this->assertMatchesRegularExpression('/@page\s*\{\s*margin-top:\s*1\.52in;/s', $html);
        $this->assertMatchesRegularExpression('/\.pdf-footer\s*\{\s*bottom:\s*-\.72in;/s', $html);
        $this->assertMatchesRegularExpression(
            '/\.pdf-header\.grading-header\s*\{\s*top:\s*-1\.42in;\s*height:\s*1\.32in;\s*border-bottom:\s*none;/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.pdf-header\.grading-header table\s*\{\s*height:\s*\.78in;\s*border-bottom:\s*1px solid #777;/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.grading-document-heading\s*\{\s*padding-top:\s*0;\s*text-align:\s*center;/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.grading-header \.grading-institute\s*\{\s*display:\s*block;\s*margin-top:\s*0;\s*font-size:\s*13pt;/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.grading-header \.grading-document-title\s*\{\s*display:\s*block;\s*margin-top:\s*5pt;\s*font-size:\s*14pt;/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<header class="pdf-header grading-header">.*?<table>.*?CITY OF CATBALOGAN.*?<\/table>\s*<div class="grading-document-heading">\s*<strong class="grading-institute">Office of the Registrar<\/strong>\s*<strong class="grading-document-title">REPORT OF GRADES<\/strong>/s',
            $html
        );
        $this->assertSame(1, count($studentTableRows[0]));
        $this->assertStringContainsString('GRADING SYSTEM</th>', $html);
        $this->assertMatchesRegularExpression(
            '/<td width="47%" style="width: 47%"><span class="field-label">Academic Year<\/span>/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<td width="25%" style="width: 25%"><span class="field-label">Department<\/span>/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<td width="47%" style="width: 47%"><span class="field-label">Credit<\/span>/',
            $html
        );
        $this->assertStringContainsString('<span class="field-value">3 Units</span>', $html);
        $this->assertStringContainsString('<span class="field-value">ROOM 101</span>', $html);
        $this->assertStringContainsString('<span class="field-value">TUESDAY/FRIDAY</span>', $html);
        $this->assertMatchesRegularExpression(
            '/<td width="25%" style="width: 25%"><span class="field-label">Day<\/span>/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.rog-course-meta \.field-value\s*\{[^}]*font-size:\s*9pt;/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.rog-grade-scale td\s*\{[^}]*font-size:\s*6pt;[^}]*white-space:\s*nowrap;/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<td width="47%" style="width: 47%"><span class="field-label">Professor<\/span>/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<td width="25%" style="width: 25%"><span class="field-label">Time<\/span>/',
            $html
        );
        $this->assertStringContainsString('<td>98 - 100</td>', $html);
        $this->assertStringContainsString('<td>A+</td>', $html);
        $this->assertStringContainsString('<td>B+</td>', $html);
        $this->assertStringContainsString('<td>C+</td>', $html);
        $this->assertStringContainsString('<td>A-</td>', $html);
        $this->assertStringContainsString('<td>B-</td>', $html);
        $this->assertStringContainsString('<td>C-</td>', $html);
        $this->assertStringNotContainsString('−', $html);
        $this->assertStringContainsString('Below 69.5', $html);
        $this->assertMatchesRegularExpression(
            '/<td class="grade-scale-note" colspan="9">\s*\* AD \(Authorized Dropped\).*?<\/td>\s*<\/tr>\s*<tr>\s*<td class="grade-scale-resolution" colspan="9">\s*As per Board Resolution No\. 18, Series 2024\s*<\/td>/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.rog-data-gap\s*\{\s*height:\s*8pt;\s*\}/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.rog-student-table tbody td\s*\{\s*height:\s*13pt;\s*font-size:\s*9pt;\s*line-height:\s*1;/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.rog-student-table tbody td:nth-child\(3\),\s*\.rog-student-table tbody td:nth-child\(4\)\s*\{\s*text-align:\s*justify;\s*text-align-last:\s*justify;\s*white-space:\s*normal;/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<div class="rog-data-gap" aria-hidden="true"><\/div>\s*<table class="rog-student-table">/',
            $html
        );
        $this->assertStringContainsString('<th width="9.5%" style="width: 9.5%">Final<br>Grade</th>', $html);
        $this->assertStringContainsString('<th width="9.5%" style="width: 9.5%">Point<br>Equivalent</th>', $html);
        $this->assertStringContainsString('<th width="9.5%" style="width: 9.5%">Letter<br>Equivalent</th>', $html);
        $this->assertMatchesRegularExpression(
            '/<th width="13%" style="width: 13%">Student No\.<\/th>\s*<th width="13%" style="width: 13%">Last Name<\/th>\s*<th width="21%" style="width: 21%">First Name<\/th>/',
            $html
        );
        $this->assertStringNotContainsString('Midterm<br>Grade</th>', $html);
        $this->assertStringContainsString('<th width="15%" style="width: 15%">Remarks</th>', $html);
        $this->assertStringContainsString('<td>ABAIGAR</td>', $html);
        $this->assertStringContainsString('<td>ROCHELLE</td>', $html);
        $this->assertStringNotContainsString('<td>91</td>', $html);
        $this->assertStringContainsString('<td>92.40</td>', $html);
        $this->assertStringContainsString('<td>3.50</td>', $html);
        $this->assertStringContainsString('<td class="remarks-passed">Passed</td>', $html);
        $this->assertStringContainsString('Brgy. Payao, Catbalogan City, Samar, Philippines 6700', $html);
    }

    public function test_rog_final_grade_highlights_failed_and_ud_outcomes_in_red(): void
    {
        $html = view('workbook.templates.rog-final-grade', [
            'course' => null,
            'sheetSlug' => 'rog-final-grade',
            'sheet' => [
                'sections' => [
                    ['rows' => []],
                    ['rows' => [
                        [1, '2025001063', 'OBLINO', 'CLARENCE', 'P', 66.44, 66.44, 'UD', 'UD', 'UD'],
                        [2, '2025001064', 'SAMPLE', 'STUDENT', 'A', 68, 68, 1, 'D', 'Failed'],
                    ]],
                ],
            ],
        ])->render();

        $this->assertMatchesRegularExpression(
            '/<td class="grade-outcome-alert">66\.44<\/td>\s*<td class="grade-outcome-alert">UD<\/td>\s*<td class="grade-outcome-alert">UD<\/td>\s*<td class="grade-outcome-alert">UD<\/td>/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<td class="grade-outcome-alert">68\.00<\/td>\s*<td class="grade-outcome-alert">1\.00<\/td>\s*<td class="grade-outcome-alert">D<\/td>\s*<td class="grade-outcome-alert">Failed<\/td>/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.rog-student-table \.grade-outcome-alert\s*\{\s*color:\s*#f00;\s*font-weight:\s*bold;/s',
            $html
        );
    }

    public function test_rog_final_grade_renders_signatories_after_the_last_student_page(): void
    {
        $course = (object) [
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'department' => 'Criminology',
            'course_code' => 'CDI 2101',
            'course_title' => 'Fundamentals of Criminal Investigation and Intelligence',
            'section' => '204',
            'credits' => 4,
            'schedule' => '0 · 3:00-5:00 PM',
            'room' => '101',
            'teacher' => (object) ['name' => 'CEFERINA A. LABRO'],
        ];
        $studentRows = [];

        for ($studentNumber = 1; $studentNumber <= 31; $studentNumber++) {
            $row = array_fill(0, 10, null);
            $row[0] = $studentNumber;
            $row[1] = 'STUDENT-'.$studentNumber;
            $row[2] = 'LAST';
            $row[3] = 'FIRST';
            $row[4] = 'A';
            $row[6] = 91.3;
            $row[7] = 3.25;
            $row[8] = 'B+';
            $row[9] = 'Passed';
            $studentRows[] = $row;
        }

        $html = view('workbook.templates.rog-final-grade', [
            'course' => $course,
            'sheetSlug' => 'rog-final-grade',
            'sheet' => [
                'sections' => [
                    ['rows' => []],
                    ['rows' => $studentRows],
                ],
            ],
        ])->render();

        $lastStudentPosition = strpos($html, 'STUDENT-31');
        $signoffPosition = strpos($html, 'class="rog-signoff"');

        $this->assertSame(1, substr_count($html, 'class="rog-signoff"'));
        $this->assertSame(4, substr_count($html, 'class="rog-signatory"'));
        $this->assertSame(4, substr_count($html, 'SIGNATURE'));
        $this->assertSame(4, substr_count($html, 'DATE'));
        $this->assertStringContainsString('CEFERINA A. LABRO', $html);
        $this->assertStringContainsString('CCCC FACULTY', $html);
        $this->assertStringContainsString('LEO CARLO B. RONDINA', $html);
        $this->assertStringContainsString('DEAN, ICEGPS', $html);
        $this->assertStringContainsString('MARY JOY M. CAPITO', $html);
        $this->assertStringContainsString('OIC-VICE PRESIDENT FOR ACADEMIC AFFAIRS', $html);
        $this->assertStringContainsString('ZERRAH JILL P. LOBREGUITO', $html);
        $this->assertStringContainsString('REGISTRAR', $html);
        $this->assertStringContainsString('11/17/2026', $html);
        $this->assertLessThan($signoffPosition, $lastStudentPosition);
    }

    public function test_attendance_record_details_are_rendered_in_one_metadata_row(): void
    {
        $html = view('workbook.templates.attendance-record', [
            'attendanceSessions' => collect(),
            'course' => null,
            'sheet' => ['sections' => [['rows' => []]]],
            'students' => collect(),
        ])->render();

        $this->assertSame(1, substr_count($html, 'class="attendance-meta"'));
        $this->assertStringNotContainsString('>MIDTERM</th>', $html);
        $this->assertStringNotContainsString('>FINALS</th>', $html);
    }

    public function test_student_names_template_uses_the_exact_light_peach_color(): void
    {
        $html = view('workbook.templates.student-names', [
            'course' => null,
            'sheetSlug' => 'student-names',
            'sheet' => ['sections' => [['rows' => []]]],
        ])->render();

        $this->assertMatchesRegularExpression(
            '/\.student-roster th:nth-child\(-n\+5\)\s*\{\s*background:\s*#f4d0b3;/',
            $html
        );
        $this->assertStringContainsString('student-header', $html);
        $this->assertStringContainsString('student-footer', $html);
        $this->assertMatchesRegularExpression('/@page\s*\{\s*margin:\s*\.96in \.34in \.82in;/s', $html);
        $this->assertMatchesRegularExpression('/\.pdf-header\.student-header\s*\{\s*top:\s*-\.84in;/s', $html);
        $this->assertMatchesRegularExpression('/\.pdf-footer\.student-footer\s*\{\s*bottom:\s*-\.70in;/s', $html);
    }

    public function test_all_workbook_templates_use_nine_point_data_and_justify_student_names(): void
    {
        $longName = 'JOHN LLOYD D. CASIS DECANO CASIS CASIS DECANO';
        $course = (object) [
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'GED 1009',
            'course_title' => 'Life and Works of Rizal',
            'section' => 'ENTREP 102',
            'schedule' => 'MTH - 7:00-8:30 AM',
            'credits' => 3,
            'room' => '102',
            'department' => 'IABME',
            'teacher' => (object) [
                'name' => $longName,
                'programHead' => (object) ['name' => $longName],
            ],
            'assessments' => collect(),
        ];
        $templateSelectors = [
            'student-names' => ['.student-meta', '.student-roster', '9pt'],
            'attendance-record' => ['.attendance-meta', '.attendance-table', '8pt'],
            'performance-tasks' => ['.performance-meta', '.performance-table', '9pt'],
            'written-works' => ['.written-meta', '.written-table', '9pt'],
            'major-exams' => ['.major-meta', '.major-records', '9pt'],
            'grading-sheet-midterm' => ['.grading-course-meta', '.grading-table', '9pt'],
            'grading-sheet-finals' => ['.final-course-meta', '.final-grade-table', '9pt'],
            'rog-midterm-grade' => ['.rog-course-meta', '.rog-student-table', '9pt'],
            'rog-final-grade' => ['.rog-course-meta', '.rog-student-table', '9pt'],
        ];

        foreach ($templateSelectors as $sheetSlug => [$metadataSelector, $dataTableSelector, $dataFontSize]) {
            $html = view('workbook.templates.'.$sheetSlug, [
                'attendanceSessions' => collect(),
                'course' => $course,
                'sheetSlug' => $sheetSlug,
                'sheet' => ['sections' => [['rows' => []], ['rows' => []]]],
                'students' => collect(),
            ])->render();

            $this->assertStringContainsString($longName, $html);
            $this->assertMatchesRegularExpression(
                '/\.pdf-document\s*\{\s*font-family:\s*Tahoma, sans-serif;\s*\}/s',
                $html,
                $sheetSlug
            );
            $this->assertMatchesRegularExpression(
                '/'.preg_quote($metadataSelector, '/').' \.field-value\s*\{[^}]*white-space:\s*normal;\s*word-wrap:\s*break-word;/s',
                $html,
                $sheetSlug
            );
            $this->assertMatchesRegularExpression(
                '/'.preg_quote($metadataSelector, '/').' \.field-value\s*\{[^}]*font-size:\s*9pt;/s',
                $html,
                $sheetSlug
            );
            $this->assertMatchesRegularExpression(
                '/'.preg_quote($dataTableSelector, '/').' tbody td\s*\{[^}]*font-size:\s*'.preg_quote($dataFontSize, '/').';/s',
                $html,
                $sheetSlug
            );
            $this->assertMatchesRegularExpression(
                '/'.preg_quote($dataTableSelector, '/').' tbody td:nth-child\(3\),\s*'.preg_quote($dataTableSelector, '/').' tbody td:nth-child\(4\)\s*\{\s*text-align:\s*justify;\s*text-align-last:\s*justify;\s*white-space:\s*normal;/s',
                $html,
                $sheetSlug
            );
        }
    }

    public function test_attendance_record_keeps_thirty_six_available_columns_when_no_sessions_are_recorded(): void
    {
        $html = view('workbook.templates.attendance-record', [
            'attendanceSessions' => collect(),
            'course' => null,
            'sheet' => ['sections' => [['rows' => []]]],
            'students' => collect(),
        ])->render();

        $this->assertSame(0, substr_count($html, 'class="dated-session-band"'));
        $this->assertSame(36, substr_count($html, 'class="unused-session-band"'));
        $this->assertSame(0, substr_count($html, 'class="dated-session-heading"'));
        $this->assertSame(36, substr_count($html, 'class="unused-session-heading"'));
        $this->assertSame(0, preg_match('/<th class="(?:dated|unused)-session-band"[^>]*>\s*\d+<\/th>/', $html));
        preg_match('/<th class="unused-session-band" width="([\d.]+)%"/', $html, $dateColumnWidth);
        $this->assertGreaterThan(1.6, (float) $dateColumnWidth[1]);
        $this->assertMatchesRegularExpression(
            '/\.attendance-table thead \.dated-session-band,\s*\.attendance-table thead \.dated-session-heading\s*\{\s*background:\s*#fff200;/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.attendance-table thead \.unused-session-band\s*\{\s*height:\s*8pt;\s*background:\s*#f4d0b3;/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.attendance-table thead \.unused-session-heading\s*\{\s*background:\s*#f4d0b3;/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.attendance-table thead tr:first-child th\s*\{\s*height:\s*8pt;\s*border-left:\s*none;\s*border-right:\s*none;/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.attendance-table thead tr:first-child \.dated-session-band,\s*\.attendance-table thead tr:first-child \.unused-session-band\s*\{\s*border:\s*none;/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.attendance-table thead th\s*\{[^}]*font-size:\s*6pt;/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.attendance-table tbody td\s*\{[^}]*height:\s*11pt;/s',
            $html
        );
        $this->assertStringNotContainsString('>MAIN TIME</th>', $html);
    }

    public function test_attendance_record_colors_midterm_overflow_yellow_and_keeps_remaining_columns_peach(): void
    {
        $sessions = collect(range(0, 24))
            ->map(fn (int $index): object => (object) [
                'id' => $index + 1,
                'term' => 'midterm',
                'date' => Carbon::parse('2026-07-13')->addDays($index),
            ]);

        $html = view('workbook.templates.attendance-record', [
            'attendanceSessions' => $sessions,
            'course' => null,
            'sheet' => ['sections' => [['rows' => []]]],
            'students' => collect(),
        ])->render();

        $this->assertSame(25, substr_count($html, 'class="dated-session-band"'));
        $this->assertSame(11, substr_count($html, 'class="unused-session-band"'));
        $this->assertSame(25, substr_count($html, 'class="dated-session-heading"'));
        $this->assertSame(11, substr_count($html, 'class="unused-session-heading"'));
        $this->assertMatchesRegularExpression('/<th class="dated-session-heading"[^>]*>06<br>Aug<\/th>/', $html);
    }

    public function test_attendance_record_continues_yellow_columns_across_midterm_and_final_dates(): void
    {
        $midtermSessions = collect(range(0, 17))
            ->map(fn (int $index): object => (object) [
                'id' => $index + 1,
                'term' => 'midterm',
                'date' => Carbon::parse('2026-07-14')->addDays($index),
            ]);
        $finalSessions = collect(range(0, 8))
            ->map(fn (int $index): object => (object) [
                'id' => $index + 19,
                'term' => 'final',
                'date' => Carbon::parse('2026-09-15')->addDays($index),
            ]);

        $html = view('workbook.templates.attendance-record', [
            'attendanceSessions' => $midtermSessions->concat($finalSessions),
            'course' => null,
            'sheet' => ['sections' => [['rows' => []]]],
            'students' => collect(),
        ])->render();

        $this->assertSame(27, substr_count($html, 'class="dated-session-band"'));
        $this->assertSame(9, substr_count($html, 'class="unused-session-band"'));
        $this->assertSame(27, substr_count($html, 'class="dated-session-heading"'));
        $this->assertSame(9, substr_count($html, 'class="unused-session-heading"'));
        $this->assertMatchesRegularExpression('/<th class="dated-session-heading"[^>]*>15<br>Sep<\/th>/', $html);
    }

    public function test_attendance_record_adds_a_column_only_after_all_thirty_six_slots_are_used(): void
    {
        $midtermSessions = collect(range(0, 24))
            ->map(fn (int $index): object => (object) [
                'id' => $index + 1,
                'term' => 'midterm',
                'date' => Carbon::parse('2026-07-13')->addDays($index),
            ]);
        $finalSessions = collect(range(0, 11))
            ->map(fn (int $index): object => (object) [
                'id' => $index + 26,
                'term' => 'final',
                'date' => Carbon::parse('2026-11-01')->addDays($index),
            ]);

        $html = view('workbook.templates.attendance-record', [
            'attendanceSessions' => $midtermSessions->concat($finalSessions),
            'course' => null,
            'sheet' => ['sections' => [['rows' => []]]],
            'students' => collect(),
        ])->render();

        $this->assertSame(37, substr_count($html, 'class="dated-session-band"'));
        $this->assertSame(0, substr_count($html, 'class="unused-session-band"'));
        $this->assertSame(37, substr_count($html, 'class="dated-session-heading"'));
        $this->assertSame(0, substr_count($html, 'class="unused-session-heading"'));
        $this->assertMatchesRegularExpression('/<th class="dated-session-heading"[^>]*>12<br>Nov<\/th>/', $html);
    }

    public function test_attendance_record_formats_dates_and_keeps_present_and_unrecorded_cells_blank(): void
    {
        $sessions = collect([
            (object) [
                'id' => 1,
                'term' => 'midterm',
                'date' => Carbon::parse('2026-07-21'),
            ],
            (object) [
                'id' => 2,
                'term' => 'midterm',
                'date' => Carbon::parse('2026-07-24'),
            ],
            (object) [
                'id' => 3,
                'term' => 'midterm',
                'date' => Carbon::parse('2026-10-16'),
            ],
            (object) [
                'id' => 4,
                'term' => 'final',
                'date' => Carbon::parse('2026-10-17'),
            ],
            (object) [
                'id' => 5,
                'term' => 'final',
                'date' => Carbon::parse('2026-10-18'),
            ],
        ]);
        $student = (object) [
            'attendanceEntries' => collect([
                new AttendanceEntry(['attendance_session_id' => 1, 'status' => 'present']),
                new AttendanceEntry(['attendance_session_id' => 2, 'status' => 'absent']),
                new AttendanceEntry(['attendance_session_id' => 3, 'status' => 'excused']),
                new AttendanceEntry(['attendance_session_id' => 4, 'status' => 'late']),
            ]),
        ];

        $html = view('workbook.templates.attendance-record', [
            'attendanceSessions' => $sessions,
            'course' => null,
            'sheet' => ['sections' => [['rows' => [[1, '2025001421', 'ABAIGAR', 'RAYMARK', 'A', null, 1, 0, 94.44, 97.22]]]]],
            'students' => collect([$student]),
        ])->render();

        foreach (['21' => 'Jul', '24' => 'Jul', '16' => 'Oct', '17' => 'Oct', '18' => 'Oct'] as $day => $month) {
            $this->assertMatchesRegularExpression(
                '/<th class="dated-session-heading"[^>]*>'.$day.'<br>'.$month.'<\/th>/',
                $html
            );
        }

        $this->assertMatchesRegularExpression(
            '/\.attendance-table thead \.dated-session-heading,\s*\.attendance-table thead \.unused-session-heading\s*\{[^}]*font-size:\s*5\.5pt;[^}]*white-space:\s*normal;/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<td class="absence-cell">\s*<\/td>\s*<td class="absence-cell">\s*1\s*<\/td>\s*<td class="absence-cell">\s*E\s*<\/td>\s*<td class="absence-cell">\s*L\s*<\/td>\s*<td class="absence-cell">\s*<\/td>/s',
            $html
        );
    }

    public function test_attendance_record_spacer_cells_preserve_roster_and_summary_column_widths(): void
    {
        $html = view('workbook.templates.attendance-record', [
            'attendanceSessions' => collect(),
            'course' => null,
            'sheet' => ['sections' => [['rows' => []]]],
            'students' => collect(),
        ])->render();

        $this->assertStringContainsString('<th class="student-cell" width="8%" style="width: 8%"></th>', $html);
        $this->assertStringContainsString('<th class="student-cell" width="7.5%" style="width: 7.5%"></th>', $html);
        $this->assertSame(4, substr_count($html, '<th class="summary-heading" width="3.5%" style="width: 3.5%"></th>'));
        $this->assertStringNotContainsString('colspan="5"', $html);
        $this->assertStringNotContainsString('colspan="4"', $html);
        $this->assertMatchesRegularExpression(
            '/\.attendance-table thead tr:nth-child\(2\) \.student-cell\s*\{\s*background:\s*#f4d0b3;/',
            $html
        );
    }

    public function test_workbook_page_embeds_the_pdf_preview_route(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $previewUrl = route('admin.workbook.preview', ['sheet' => 'student-names']);

        $this->actingAs($admin)
            ->get(route('admin.workbook.show', ['sheet' => 'student-names']))
            ->assertOk()
            ->assertSee('class="pdf-preview-frame"', false)
            ->assertDontSee('pdf-preview-modal-landscape', false)
            ->assertSee('data-src="'.$previewUrl, false);

        $this->get(route('admin.workbook.show', ['sheet' => 'written-works']))
            ->assertOk()
            ->assertSee('pdf-preview-modal-landscape', false);
    }

    public function test_sheets_without_a_custom_template_use_the_shared_blank_template(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->get(route('admin.workbook.preview', ['sheet' => 'attendance-record']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_student_names_template_fits_thirty_students_on_one_page(): void
    {
        $this->assertSame(1, $this->studentNamesPdfPageCount(30));
    }

    public function test_student_names_template_starts_a_new_page_after_thirty_students(): void
    {
        $this->assertSame(2, $this->studentNamesPdfPageCount(31));
    }

    public function test_student_names_template_displays_day_and_normalizes_time_range(): void
    {
        $teacher = User::factory()->create([
            'role' => User::ROLE_TEACHER,
            'name' => 'JOHN LLOYD D. CASIS DECANO CASIS CASIS DECANO',
        ]);
        $course = $teacher->courses()->create([
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'GED 1009',
            'course_title' => 'Life and Works of Rizal',
            'section' => 'ENTREP 102',
            'schedule' => 'MTH · 7:00–8:30 AM',
            'credits' => 3,
            'room' => '102',
            'department' => 'IABME',
        ]);

        $html = view('workbook.templates.student-names', [
            'course' => $course,
            'sheetSlug' => 'student-names',
            'sheet' => ['sections' => [['rows' => []]]],
        ])->render();

        $this->assertStringContainsString('<span class="field-label">Day</span><span class="field-value">MTH</span>', $html);
        $this->assertStringContainsString('<span class="field-label">Time</span><span class="field-value">7:00-8:30 AM</span>', $html);
        $this->assertSame(2, substr_count($html, 'JOHN LLOYD D. CASIS DECANO CASIS CASIS DECANO'));
        $this->assertMatchesRegularExpression(
            '/\.student-meta \.field-value\s*\{[^}]*white-space:\s*normal;\s*word-wrap:\s*break-word;/s',
            $html
        );
    }

    private function studentNamesPdfPageCount(int $studentCount): int
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $course = $teacher->courses()->create([
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'GED 1009',
            'course_title' => 'Life and Works of Rizal',
            'section' => 'ENTREP 102',
            'schedule' => 'MTH · 7:00-8:30 AM',
            'credits' => 3,
            'room' => '102',
            'department' => 'IABME',
        ]);

        for ($index = 1; $index <= $studentCount; $index++) {
            $course->students()->create([
                'student_number' => \sprintf('202600%04d', $index),
                'last_name' => 'Student'.$index,
                'first_name' => 'Test',
            ]);
        }

        $response = $this->actingAs($admin)
            ->get(route('admin.workbook.preview', [
                'sheet' => 'student-names',
                'course' => $course->id,
            ]));

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        preg_match_all('/\/Type\s*\/Page\b/', $response->getContent(), $pages);

        return count($pages[0]);
    }

    private function attendanceRecordPdf(int $studentCount): string
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $course = $teacher->courses()->create([
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'GED 1009',
            'course_title' => 'Life and Works of Rizal',
            'section' => 'ENTREP 102',
            'schedule' => 'MTH - 7:00-8:30 AM',
            'credits' => 3,
            'room' => '102',
            'department' => 'IABME',
        ]);

        for ($index = 1; $index <= $studentCount; $index++) {
            $course->students()->create([
                'student_number' => sprintf('202600%04d', $index),
                'last_name' => 'Student'.$index,
                'first_name' => 'Test',
            ]);
        }

        $session = $course->attendanceSessions()->create([
            'date' => '2026-09-01',
            'term' => 'midterm',
        ]);

        $course->students()->firstOrFail()->attendanceEntries()->create([
            'attendance_session_id' => $session->id,
            'is_absent' => true,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.workbook.preview', [
                'sheet' => 'attendance-record',
                'course' => $course->id,
            ]));

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        return $response->getContent();
    }

    private function midtermGradingSheetPdfPageCount(int $studentCount): int
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $course = $teacher->courses()->create([
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'GED 1009',
            'course_title' => 'Life and Works of Rizal',
            'section' => 'ENTREP 102',
            'schedule' => 'MTH - 7:00-8:30 AM',
            'credits' => 3,
            'room' => '102',
            'department' => 'IABME',
        ]);

        for ($index = 1; $index <= $studentCount; $index++) {
            $course->students()->create([
                'student_number' => sprintf('202600%04d', $index),
                'last_name' => 'Student'.$index,
                'first_name' => 'Test',
            ]);
        }

        $response = $this->actingAs($admin)
            ->get(route('admin.workbook.preview', [
                'sheet' => 'grading-sheet-midterm',
                'course' => $course->id,
            ]));

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        preg_match_all('/\/Type\s*\/Page\b/', $response->getContent(), $pages);

        return count($pages[0]);
    }

    private function finalsGradingSheetPdfPageCount(int $studentCount): int
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $course = $teacher->courses()->create([
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'GED 1009',
            'course_title' => 'Life and Works of Rizal',
            'section' => 'ENTREP 102',
            'schedule' => 'MTH - 7:00-8:30 AM',
            'credits' => 3,
            'room' => '102',
            'department' => 'IABME',
        ]);

        for ($index = 1; $index <= $studentCount; $index++) {
            $course->students()->create([
                'student_number' => sprintf('202600%04d', $index),
                'last_name' => 'Student'.$index,
                'first_name' => 'Test',
            ]);
        }

        $response = $this->actingAs($admin)
            ->get(route('admin.workbook.preview', [
                'sheet' => 'grading-sheet-finals',
                'course' => $course->id,
            ]));

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        preg_match_all('/\/Type\s*\/Page\b/', $response->getContent(), $pages);

        return \count($pages[0]);
    }

    private function workbookSheetPdfPageCount(string $sheetSlug, int $studentCount): int
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $course = $teacher->courses()->create([
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'GED 1009',
            'course_title' => 'Life and Works of Rizal',
            'section' => 'ENTREP 102',
            'schedule' => 'MTH - 7:00-8:30 AM',
            'credits' => 3,
            'room' => '102',
            'department' => 'IABME',
        ]);

        for ($index = 1; $index <= $studentCount; $index++) {
            $course->students()->create([
                'student_number' => sprintf('202600%04d', $index),
                'last_name' => 'Student'.$index,
                'first_name' => 'Test',
            ]);
        }

        $response = $this->actingAs($admin)
            ->get(route('admin.workbook.preview', [
                'sheet' => $sheetSlug,
                'course' => $course->id,
            ]));

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        preg_match_all('/\/Type\s*\/Page\b/', $response->getContent(), $pages);

        return \count($pages[0]);
    }

    private function rogGradeReportPdfPageCount(string $sheetSlug, int $studentCount, bool $longFirstNames = false): int
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $course = $teacher->courses()->create([
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => $longFirstNames && $sheetSlug === 'rog-final-grade' ? 'GED 1010' : 'GED 1009',
            'course_title' => 'Life and Works of Rizal',
            'section' => 'ENTREP 102',
            'schedule' => 'MTH - 7:00-8:30 AM',
            'credits' => 3,
            'room' => '102',
            'department' => 'IABME',
        ]);

        for ($index = 1; $index <= $studentCount; $index++) {
            $course->students()->create([
                'student_number' => sprintf('202600%04d', $index),
                'last_name' => 'Student'.$index,
                'first_name' => $longFirstNames ? 'GERIELHELYN CHARISSE' : 'Test',
            ]);
        }

        $response = $this->actingAs($admin)
            ->get(route('admin.workbook.preview', [
                'sheet' => $sheetSlug,
                'course' => $course->id,
            ]));

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        preg_match_all('/\/Type\s*\/Page\b/', $response->getContent(), $pages);

        return count($pages[0]);
    }
}
