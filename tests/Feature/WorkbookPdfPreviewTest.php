<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        $this->assertStringContainsString('/Subtype /Image', $pdf);
        $this->assertStringContainsString('inline', $response->headers->get('content-disposition'));
    }

    public function test_attendance_record_preview_is_landscape_and_fits_thirty_students_on_one_page(): void
    {
        $pdf = $this->attendanceRecordPdf(30);

        $this->assertStringContainsString('/MediaBox [0.000 0.000 936.000 612.000]', $pdf);
        $this->assertStringContainsString('/Subtype /Image', $pdf);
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
        $this->assertStringContainsString('/Subtype /Image', $pdf);
        preg_match_all('/\/Type\s*\/Page\b/', $pdf, $pages);
        $this->assertSame(1, count($pages[0]));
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
            '/\.pdf-header\.performance-header \.pdf-logos\s*\{\s*padding-left:\s*\.12in;\s*padding-right:\s*0;\s*width:\s*20%;\s*white-space:\s*nowrap;/s',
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

    public function test_written_works_preview_is_landscape_and_uses_shared_header_assets(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $response = $this->actingAs($admin)
            ->get(route('admin.workbook.preview', ['sheet' => 'written-works']));

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $pdf = $response->getContent();

        $this->assertStringContainsString('/MediaBox [0.000 0.000 936.000 612.000]', $pdf);
        $this->assertStringContainsString('/Subtype /Image', $pdf);
        preg_match_all('/\/Type\s*\/Page\b/', $pdf, $pages);
        $this->assertSame(1, count($pages[0]));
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
        $this->assertStringContainsString('/Subtype /Image', $pdf);
        preg_match_all('/\/Type\s*\/Page\b/', $pdf, $pages);
        $this->assertSame(1, count($pages[0]));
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
        $this->assertStringContainsString('/Subtype /Image', $pdf);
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

        $this->assertStringContainsString('Institute of Criminal Justice Education and Safety', $html);
        $this->assertStringContainsString('City of Catbalogan', $html);
        $this->assertStringContainsString('MID TERM GRADING SHEET', $html);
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
        $this->assertSame(18, substr_count($html, 'class="grading-gap"'));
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
        $this->assertStringContainsString('<td>Passed</td>', $html);
    }

    public function test_midterm_grading_sheet_fits_fifteen_students_on_one_page(): void
    {
        $this->assertSame(1, $this->midtermGradingSheetPdfPageCount(15));
    }

    public function test_midterm_grading_sheet_starts_a_new_page_after_fifteen_students(): void
    {
        $this->assertSame(2, $this->midtermGradingSheetPdfPageCount(16));
    }

    public function test_finals_grading_sheet_preview_is_landscape_and_uses_its_own_header(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $response = $this->actingAs($admin)
            ->get(route('admin.workbook.preview', ['sheet' => 'grading-sheet-finals']));

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $pdf = $response->getContent();

        $this->assertStringContainsString('/MediaBox [0.000 0.000 936.000 612.000]', $pdf);
        $this->assertStringContainsString('/Subtype /Image', $pdf);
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

        $this->assertStringContainsString('<header class="final-header">', $html);
        $this->assertStringNotContainsString('<header class="pdf-header', $html);
        $this->assertStringContainsString('<footer class="pdf-footer">', $html);
        $this->assertMatchesRegularExpression('/@page\s*\{\s*margin:\s*0 \.34in \.82in;/s', $html);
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
            '<th class="final-student-heading" width="11.75%" style="width: 11.75%">Last Name</th>',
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

        foreach (['90.83', '27.25', '77.00', '13.28', '22.50', '91.74', '3.50', 'Passed'] as $value) {
            $this->assertStringContainsString('>'.$value.'</td>', $normalizedHtml);
        }
    }

    public function test_finals_grading_sheet_fits_twenty_one_students_on_one_page(): void
    {
        $this->assertSame(1, $this->finalsGradingSheetPdfPageCount(21));
    }

    public function test_finals_grading_sheet_starts_a_new_page_after_twenty_one_students(): void
    {
        $this->assertSame(2, $this->finalsGradingSheetPdfPageCount(22));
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
        $this->assertStringContainsString('/Subtype /Image', $pdf);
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
        $this->assertStringContainsString('/Subtype /Image', $pdf);
        $this->assertStringContainsString('inline', $response->headers->get('content-disposition'));
    }

    public function test_rog_midterm_grade_fits_thirty_students_on_one_page(): void
    {
        $this->assertSame(1, $this->rogGradeReportPdfPageCount('rog-midterm-grade', 30));
    }

    public function test_rog_midterm_grade_starts_a_new_page_after_thirty_students(): void
    {
        $this->assertSame(2, $this->rogGradeReportPdfPageCount('rog-midterm-grade', 31));
    }

    public function test_rog_midterm_grade_keeps_thirty_rows_for_a_short_roster_on_one_page(): void
    {
        $this->assertSame(1, $this->rogGradeReportPdfPageCount('rog-midterm-grade', 1));
    }

    public function test_rog_midterm_grade_template_renders_course_scale_and_student_report(): void
    {
        $html = view('workbook.templates.rog-midterm-grade', [
            'course' => null,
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
        $this->assertSame(30, count($studentTableRows[0]));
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
            '/\.rog-grade-scale th\s*\{[^}]*height:\s*20pt;/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<td>A\+<\/td>\s*<td class="grade-scale-gap"><\/td>\s*<td>83–85<\/td>/s',
            $html
        );
        $this->assertStringContainsString('98–100', $html);
        $this->assertStringContainsString('Below 75', $html);
        $this->assertStringContainsString('Department', $html);
        $this->assertStringContainsString('As per Board Resolution No. XXXX, Series 2024', $html);
        $this->assertStringContainsString('Midterm<br>Grade</th>', $html);
        $this->assertStringContainsString('Point Equiv</th>', $html);
        $this->assertStringContainsString('Letter Equiv</th>', $html);
        $this->assertStringContainsString('<td>91.30</td>', $html);
        $this->assertStringContainsString('<td>3.25</td>', $html);
        $this->assertStringContainsString('<td>Passed</td>', $html);
        $this->assertStringContainsString('Brgy. Payao, Catbalogan City, Samar, Philippines 6700', $html);
    }

    public function test_rog_final_grade_fits_thirty_students_on_one_page(): void
    {
        $this->assertSame(1, $this->rogGradeReportPdfPageCount('rog-final-grade', 30));
    }

    public function test_rog_final_grade_starts_a_new_page_after_thirty_students(): void
    {
        $this->assertSame(2, $this->rogGradeReportPdfPageCount('rog-final-grade', 31));
    }

    public function test_rog_final_grade_template_renders_all_scale_rows_and_final_report_columns(): void
    {
        $html = view('workbook.templates.rog-final-grade', [
            'course' => null,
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
        $this->assertStringContainsString('REPORT OF GRADES', $html);
        $this->assertSame(30, count($studentTableRows[0]));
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
        $this->assertMatchesRegularExpression(
            '/<td width="25%" style="width: 25%"><span class="field-label">Day<\/span>/',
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
        $this->assertStringContainsString('Below 69.5', $html);
        $this->assertStringContainsString('<th width="7%" style="width: 7%">Midterm<br>Grade</th>', $html);
        $this->assertStringContainsString('<th width="7%" style="width: 7%">Final<br>Grade</th>', $html);
        $this->assertStringContainsString('<th width="15.5%" style="width: 15.5%">Remarks</th>', $html);
        $this->assertStringContainsString('As per Board Resolution No. 18, Series 2024', $html);
        $this->assertStringContainsString('<td>ABAIGAR</td>', $html);
        $this->assertStringContainsString('<td>ROCHELLE</td>', $html);
        $this->assertStringContainsString('<td>91</td>', $html);
        $this->assertStringContainsString('<td>92</td>', $html);
        $this->assertStringContainsString('<td>3.50</td>', $html);
        $this->assertStringContainsString('<td>Passed</td>', $html);
        $this->assertStringContainsString('Brgy. Payao, Catbalogan City, Samar, Philippines 6700', $html);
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

    public function test_course_metadata_names_wrap_in_all_workbook_templates(): void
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
            'student-names' => '.student-meta',
            'attendance-record' => '.attendance-meta',
            'performance-tasks' => '.performance-meta',
            'written-works' => '.written-meta',
            'major-exams' => '.major-meta',
            'grading-sheet-midterm' => '.grading-course-meta',
            'grading-sheet-finals' => '.final-course-meta',
            'rog-midterm-grade' => '.rog-course-meta',
            'rog-final-grade' => '.rog-course-meta',
        ];

        foreach ($templateSelectors as $sheetSlug => $metadataSelector) {
            $html = view('workbook.templates.'.$sheetSlug, [
                'attendanceSessions' => collect(),
                'course' => $course,
                'sheetSlug' => $sheetSlug,
                'sheet' => ['sections' => [['rows' => []], ['rows' => []]]],
                'students' => collect(),
            ])->render();

            $this->assertStringContainsString($longName, $html);
            $this->assertMatchesRegularExpression(
                '/'.preg_quote($metadataSelector, '/').' \.field-value\s*\{[^}]*white-space:\s*normal;\s*word-wrap:\s*break-word;/s',
                $html,
                $sheetSlug
            );
        }
    }

    public function test_attendance_record_has_compact_blank_term_bands_above_column_headers(): void
    {
        $html = view('workbook.templates.attendance-record', [
            'attendanceSessions' => collect(),
            'course' => null,
            'sheet' => ['sections' => [['rows' => []]]],
            'students' => collect(),
        ])->render();

        $this->assertStringContainsString('class="midterm-band"', $html);
        $this->assertStringContainsString('class="final-band"', $html);
        $this->assertSame(18, substr_count($html, 'class="midterm-date"'));
        $this->assertSame(18, substr_count($html, 'class="final-date"'));
        $this->assertMatchesRegularExpression(
            '/\.attendance-table thead \.midterm-date\s*\{\s*background:\s*#fff200;/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.attendance-table thead \.final-date\s*\{\s*background:\s*#f4d0b3;/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/\.attendance-table thead tr:first-child th\s*\{\s*height:\s*8pt;\s*border-left:\s*none;\s*border-right:\s*none;/',
            $html
        );
        $this->assertStringNotContainsString('>MAIN TIME</th>', $html);
    }

    public function test_attendance_record_spacer_cells_preserve_roster_and_summary_column_widths(): void
    {
        $html = view('workbook.templates.attendance-record', [
            'attendanceSessions' => collect(),
            'course' => null,
            'sheet' => ['sections' => [['rows' => []]]],
            'students' => collect(),
        ])->render();

        $this->assertStringContainsString('<th class="student-cell" width="10%" style="width: 10%"></th>', $html);
        $this->assertStringContainsString('<th class="student-cell" width="9%" style="width: 9%"></th>', $html);
        $this->assertStringContainsString('<th class="student-cell" width="11%" style="width: 11%"></th>', $html);
        $this->assertSame(4, substr_count($html, '<th class="summary-heading" width="4%" style="width: 4%"></th>'));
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
            ->assertSee('data-src="'.$previewUrl, false);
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

    public function test_student_names_template_splits_day_and_time_from_hyphenated_schedule(): void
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
            'schedule' => 'MTH - 7:00-8:30 AM',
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

    private function rogGradeReportPdfPageCount(string $sheetSlug, int $studentCount): int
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

        return count($pages[0]);
    }
}
