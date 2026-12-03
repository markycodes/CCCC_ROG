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

    public function test_midterm_grading_sheet_preview_is_portrait_and_uses_shared_header_assets(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $response = $this->actingAs($admin)
            ->get(route('admin.workbook.preview', ['sheet' => 'grading-sheet-midterm']));

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $pdf = $response->getContent();

        $this->assertStringContainsString('/MediaBox [0.000 0.000 612.000 936.000]', $pdf);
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
        $this->assertStringContainsString('Point<br>Equivalent</th>', $html);
        $this->assertStringContainsString('Letter<br>Equivalent</th>', $html);
        $this->assertStringContainsString('Remarks</th>', $html);
        $this->assertStringContainsString('>30%</th>', $html);
        $this->assertStringContainsString('>40%</th>', $html);
        $this->assertSame(3, substr_count($html, 'bgcolor="#fff"'));
        $this->assertSame(18, substr_count($html, 'class="grading-spacer"'));
        $this->assertSame(33, substr_count($html, 'class="grading-gap"'));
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

    public function test_midterm_grading_sheet_fits_thirty_students_on_one_page(): void
    {
        $this->assertSame(1, $this->midtermGradingSheetPdfPageCount(30));
    }

    public function test_midterm_grading_sheet_starts_a_new_page_after_thirty_students(): void
    {
        $this->assertSame(2, $this->midtermGradingSheetPdfPageCount(31));
    }

    public function test_finals_grading_sheet_preview_is_landscape_and_uses_its_own_header(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $response = $this->actingAs($admin)
            ->get(route('admin.workbook.preview', ['sheet' => 'grading-sheet-finals']));

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $pdf = $response->getContent();

        $this->assertStringContainsString('/MediaBox [0.000 0.000 792.000 612.000]', $pdf);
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
            'sheet' => ['sections' => [['rows' => []]]],
        ])->render();

        $this->assertMatchesRegularExpression(
            '/\.student-roster th:nth-child\(-n\+5\)\s*\{\s*background:\s*#f4d0b3;/',
            $html
        );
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

        $html = view('workbook.templates.student-names', [
            'course' => $course,
            'sheet' => ['sections' => [['rows' => []]]],
        ])->render();

        $this->assertStringContainsString('<span class="field-label">Day</span><span class="field-value">MTH</span>', $html);
        $this->assertStringContainsString('<span class="field-label">Time</span><span class="field-value">7:00-8:30 AM</span>', $html);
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
