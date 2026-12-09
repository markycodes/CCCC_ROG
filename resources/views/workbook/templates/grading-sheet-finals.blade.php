@extends('workbook.templates.layout')

@section('content')
    @php
        $gradingRows = $sheet['sections'][0]['rows'] ?? [];
        $rowsPerPage = 22;
        $gradingPages = array_chunk($gradingRows, $rowsPerPage);
        $percentageColumnIndexes = [5, 7, 10, 13];
        $numericColumnIndexes = [6, 8, 9, 11, 12, 14, 15, 16, 17, 18];
        $columnWidths = [
            2.25, 11, 11.75, 11.75, 2.25, 3.75, 3.75, 3.75, 3.75, 4.5, 3.25,
            3.75, 3.75, 3.25, 3.5, 4, 4, 4, 3.25, 3.25, 4,
        ];

        if ($gradingPages === []) {
            $gradingPages = [[]];
        }

        $scheduleParts = array_pad(
            preg_split('/\s*(?:·|\|)\s*|\s+[-–—]\s+(?=\d)/u', $course?->schedule ?? '', 2),
            2,
            ''
        );
    @endphp

    <style>
        .final-page-break {
            page-break-after: always;
        }

        .final-header,
        .final-brand,
        .final-course-meta,
        .final-grade-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .final-header {
            margin-bottom: 8pt;
            text-align: center;
        }

        .final-brand td {
            padding: 0;
        }

        .final-brand .final-logos {
            height: .62in;
            vertical-align: middle;
            white-space: nowrap;
            text-align: center;
        }

        .final-logos img {
            max-width: .42in;
            max-height: .42in;
            margin: 0 3px;
            vertical-align: middle;
        }

        .final-brand .final-institution {
            color: #111;
            font-size: 9pt;
            line-height: 1.08;
            text-align: center;
        }

        .final-brand .final-institution strong {
            display: block;
        }

        .final-brand .final-school {
            margin-top: 2pt;
            font-size: 17pt;
            line-height: 1.02;
        }

        .final-brand .final-institute {
            margin-top: 2pt;
            font-size: 14pt;
            line-height: 1.02;
        }

        .final-brand .final-document-title {
            margin-top: 2pt;
            font-size: 12pt;
            line-height: 1.02;
        }

        .final-course-meta td {
            height: 20pt;
            padding: 2pt 4pt;
            border: .6pt solid #222;
            vertical-align: top;
        }

        .final-course-meta .field-label {
            display: block;
            font-size: 6pt;
            line-height: 1.05;
        }

        .final-course-meta .field-value {
            display: block;
            margin-top: 2pt;
            font-size: 7pt;
            font-weight: bold;
            line-height: 1.05;
            text-align: center;
            white-space: normal;
            word-wrap: break-word;
        }

        .final-course-meta-bottom td {
            border-top: 0;
        }

        .final-course-meta-bottom .final-meta-offset {
            border-right: 0;
            border-left: 0;
            border-bottom: 0;
        }

        .final-grade-table {
            margin-top: 8pt;
            font-size: 5.5pt;
        }

        .final-grade-table th,
        .final-grade-table td {
            padding: 1pt;
            border: .45pt dotted #555;
            text-align: center;
            vertical-align: middle;
        }

        .final-grade-table thead th {
            border-style: solid;
            font-size: 5.8pt;
            font-weight: bold;
            line-height: 1.02;
        }

        .final-grade-table thead .final-heading-spacer,
        .final-grade-table .final-grade-gap {
            background: #fff;
            border: none;
        }

        .final-grade-table thead .final-result-weight {
            background: #fff;
        }

        .final-grade-table thead .final-group-row {
            height: 16pt;
        }

        .final-grade-table thead .final-weight-row {
            height: 12pt;
        }

        .final-grade-table thead .final-column-row {
            height: 36pt;
        }

        .final-grade-table thead .final-student-heading,
        .final-grade-table thead .final-result-heading {
            background: #f4d0b3;
        }

        .final-grade-table thead .final-grade-column,
        .final-grade-table tbody .final-grade-column {
            background-color: #D9D9D9;
        }

        .final-grade-table thead .written-group,
        .final-grade-table thead .written-weight,
        .final-grade-table thead .written-column {
            background: #e7f0dc;
        }

        .final-grade-table thead .performance-group,
        .final-grade-table thead .performance-weight,
        .final-grade-table thead .performance-column {
            background: #fff200;
        }

        .final-grade-table thead .major-group,
        .final-grade-table thead .major-weight,
        .final-grade-table thead .major-column,
        .final-grade-table thead .output-group,
        .final-grade-table thead .output-weight,
        .final-grade-table thead .output-column {
            background: #f4d0b3;
        }

        .final-grade-table thead .written-weight,
        .final-grade-table thead .performance-weight,
        .final-grade-table thead .major-weight,
        .final-grade-table thead .output-weight,
        .final-grade-table thead .final-result-weight {
            background: #fff;
        }

        .final-grade-table tbody td {
            height: 11pt;
            line-height: 1;
            white-space: nowrap;
        }

        .final-grade-table tbody td:nth-child(3) {
            font-weight: bold;
        }

        .final-grade-table .final-exam-value {
            color: #1769aa;
        }

        .final-grade-table tbody .final-points-value {
            font-weight: bold;
        }

        .final-grade-table .remarks-failed {
            color: #f00;
            font-weight: bold;
        }

        .final-grade-table .remarks-passed {
            color: #000;
            font-weight: bold;
        }

        .final-signature-block {
            width: 100%;
            margin: 6pt auto 0;
            border-collapse: collapse;
            table-layout: fixed;
            page-break-inside: avoid;
        }

        .final-signature-block td {
            padding: 0;
            border: none;
            vertical-align: top;
        }

        .final-signature-heading {
            height: 12pt;
            padding-left: 10% !important;
            font-size: 7pt;
        }

        .final-signature-cell {
            text-align: center;
        }

        .final-signature-name {
            min-height: 8pt;
            font-size: 7pt;
            font-weight: bold;
            line-height: 1;
        }

        .final-signature-line {
            margin: 0 auto;
            border-top: .6pt solid #000;
        }

        .final-signature-submitted-line,
        .final-signature-received-line {
            width: 40%;
        }

        .final-signature-label,
        .final-signature-date-label {
            font-size: 6pt;
            line-height: 1.05;
        }

        .final-signature-date-cell {
            padding-top: 8pt !important;
            text-align: center;
        }

    </style>

    @foreach ($gradingPages as $pageIndex => $pageRows)
        <div class="{{ $pageIndex < count($gradingPages) - 1 ? 'final-page-break' : '' }}">
            <header class="final-header">
                <table class="final-brand">
                    <tr>
                        <td class="final-logos">
                            <img src="{{ public_path('assets/img/citycatba.jpg') }}" alt="">
                            <img src="{{ public_path('assets/img/bagongpilipinas.png') }}" alt="">
                            <img src="{{ public_path('assets/img/cccc.png') }}" alt="">
                        </td>
                    </tr>
                    <tr>
                        <td class="final-institution">
                            <span>Republic of the Philippines</span>
                            <span>Province of Samar</span>
                            <span>City of Catbalogan</span>
                            <strong class="final-school">Catbalogan City Community College</strong>
                            <strong class="final-institute">Institute of Criminal Justice Education and Safety</strong>
                            <strong class="final-document-title">FINAL GRADE SHEET</strong>
                        </td>
                    </tr>
                </table>
            </header>

            <table class="final-course-meta">
                <tr>
                    <td width="11%" style="width: 11%"><span class="field-label">Semester</span><span class="field-value">{{ strtoupper($course?->semester ?? '—') }}</span></td>
                    <td width="9.5%" style="width: 9.5%"><span class="field-label">Academic Year</span><span class="field-value">{{ $course?->academic_year ?? '—' }}</span></td>
                    <td width="9.5%" style="width: 9.5%"><span class="field-label">Course Code</span><span class="field-value">{{ strtoupper($course?->course_code ?? '—') }}</span></td>
                    <td width="24%" style="width: 24%"><span class="field-label">Course Title</span><span class="field-value">{{ strtoupper($course?->course_title ?? '—') }}</span></td>
                    <td width="7.5%" style="width: 7.5%"><span class="field-label">Credits</span><span class="field-value">{{ $course?->credits ?? '—' }}</span></td>
                    <td width="10.5%" style="width: 10.5%"></td>
                    <td width="28%" style="width: 28%"><span class="field-label">Teacher</span><span class="field-value">{{ strtoupper($course?->teacher?->name ?? '—') }}</span></td>
                </tr>
            </table>

            <table class="final-course-meta final-course-meta-bottom">
                <tr>
                    <td class="final-meta-offset" width="54%" style="width: 54%"></td>
                    <td width="23%" style="width: 23%"><span class="field-label">Section</span><span class="field-value">{{ strtoupper($course?->section ?? '—') }}</span></td>
                    <td width="5%" style="width: 5%"><span class="field-label">Room</span><span class="field-value">{{ strtoupper($course?->room ?? '—') }}</span></td>
                    <td width="9%" style="width: 9%"><span class="field-label">Day</span><span class="field-value">{{ strtoupper(trim($scheduleParts[0])) ?: '—' }}</span></td>
                    <td width="9%" style="width: 9%"><span class="field-label">Time</span><span class="field-value">{{ strtoupper(trim($scheduleParts[1])) ?: '—' }}</span></td>
                </tr>
            </table>

            <table class="final-grade-table">
                <colgroup>
                    <col width="2.25%" style="width: 2.25%">
                    <col width="11%" style="width: 11%">
                    <col width="11.75%" style="width: 11.75%">
                    <col width="11.75%" style="width: 11.75%">
                    <col width="2.25%" style="width: 2.25%">
                    <col width="3.75%" style="width: 3.75%">
                    <col width="3.75%" style="width: 3.75%">
                    <col width="3.75%" style="width: 3.75%">
                    <col width="3.75%" style="width: 3.75%">
                    <col width="2%" style="width: 2%">
                    <col width="4.5%" style="width: 4.5%">
                    <col width="3.25%" style="width: 3.25%">
                    <col width="3.75%" style="width: 3.75%">
                    <col width="3.75%" style="width: 3.75%">
                    <col width="3.25%" style="width: 3.25%">
                    <col width="3.5%" style="width: 3.5%">
                    <col width="4.5%" style="width: 4.5%">
                    <col width="4.5%" style="width: 4.5%">
                    <col width="4.5%" style="width: 4.5%">
                    <col width="3.5%" style="width: 3.5%">
                    <col width="3.5%" style="width: 3.5%">
                    <col width="3.5%" style="width: 3.5%">
                </colgroup>
                <thead>
                    <tr class="final-group-row">
                        <th class="final-heading-spacer" rowspan="2" width="2.25%" style="width: 2.25%"></th>
                        <th class="final-heading-spacer" rowspan="2" width="11%" style="width: 11%"></th>
                        <th class="final-heading-spacer" rowspan="2" width="11.75%" style="width: 11.75%"></th>
                        <th class="final-heading-spacer" rowspan="2" width="11.75%" style="width: 11.75%"></th>
                        <th class="final-heading-spacer" rowspan="2" width="2.25%" style="width: 2.25%"></th>
                        <th class="written-group" colspan="2" width="7.5%" style="width: 7.5%">Written Activities</th>
                        <th class="performance-group" colspan="2" width="7.5%" style="width: 7.5%">Performance</th>
                        <th class="final-grade-gap" rowspan="3" width="2%" style="width: 2%"></th>
                        <th class="major-group" colspan="3" width="11.5%" style="width: 11.5%">Major Exam</th>
                        <th class="output-group" colspan="3" width="10.5%" style="width: 10.5%">Final Output</th>
                        <th class="final-heading-spacer" colspan="6" width="22.5%" style="width: 22.5%"></th>
                    </tr>
                    <tr class="final-weight-row">
                        <th class="written-weight" colspan="2" width="7.5%" style="width: 7.5%">30%</th>
                        <th class="performance-weight" colspan="2" width="7.5%" style="width: 7.5%">30%</th>
                        <th class="major-weight" colspan="3" width="11.5%" style="width: 11.5%">15%</th>
                        <th class="output-weight" colspan="3" width="10.5%" style="width: 10.5%">25%</th>
                        <th class="final-result-weight" width="4%" style="width: 4%">60%</th>
                        <th class="final-result-weight" width="4%" style="width: 4%">40%</th>
                        <th class="final-heading-spacer" colspan="4" width="14.5%" style="width: 14.5%"></th>
                    </tr>
                    <tr class="final-column-row">
                        <th class="final-student-heading" width="2.25%" style="width: 2.25%">No.</th>
                        <th class="final-student-heading" width="11%" style="width: 11%">Student No.</th>
                        <th class="final-student-heading" width="11.75%" style="width: 11.75%">Last Name</th>
                        <th class="final-student-heading" width="11.75%" style="width: 11.75%">First Name</th>
                        <th class="final-student-heading" width="2.25%" style="width: 2.25%">MI</th>
                        <th class="written-column" width="3.75%" style="width: 3.75%">%</th>
                        <th class="written-column" width="3.75%" style="width: 3.75%">Pts</th>
                        <th class="performance-column" width="3.75%" style="width: 3.75%">%</th>
                        <th class="performance-column" width="3.75%" style="width: 3.75%">Pts</th>
                        <th class="major-column" width="4.5%" style="width: 4.5%">Score</th>
                        <th class="major-column" width="3.25%" style="width: 3.25%">%</th>
                        <th class="major-column" width="3.75%" style="width: 3.75%">Pts</th>
                        <th class="output-column" width="3.75%" style="width: 3.75%">Score</th>
                        <th class="output-column" width="3.25%" style="width: 3.25%">%</th>
                        <th class="output-column" width="3.5%" style="width: 3.5%">Pts</th>
                        <th class="final-result-heading" width="4%" style="width: 4%">Pre-Final<br>Grade<br>(60%)</th>
                        <th class="final-result-heading" width="4%" style="width: 4%">Midterm<br>Grade<br>(40%)</th>
                        <th class="final-result-heading final-grade-column" width="4%" style="width: 4%">Final<br>Grade</th>
                        <th class="final-result-heading" width="3.25%" style="width: 3.25%">Point<br>Equivalent</th>
                        <th class="final-result-heading" width="3.25%" style="width: 3.25%">Letter<br>Equivalent</th>
                        <th class="final-result-heading" width="4%" style="width: 4%">Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pageRows as $rowIndex => $row)
                        <tr>
                            @for ($columnIndex = 0; $columnIndex < 21; $columnIndex++)
                                @php
                                    $cellValue = $row[$columnIndex] ?? null;

                                    if (in_array($columnIndex, $percentageColumnIndexes, true) && is_string($cellValue)) {
                                        $cellValue = rtrim($cellValue, '%');
                                    }

                                    if (in_array($columnIndex, $numericColumnIndexes, true) && is_numeric($cellValue)) {
                                        $cellValue = number_format((float) $cellValue, 2);
                                    }
                                @endphp
                                @if ($columnIndex === 9)
                                    <td class="final-grade-gap" width="2%" style="width: 2%"></td>
                                @endif
                                <td @class([
                                    'final-grade-column' => $columnIndex === 17,
                                    'final-exam-value' => in_array($columnIndex, [11, 14], true),
                                    'final-points-value' => in_array($columnIndex, [6, 8, 11, 14], true),
                                    'remarks-failed' => $columnIndex === 20 && $cellValue === 'Failed',
                                    'remarks-passed' => $columnIndex === 20 && $cellValue === 'Passed',
                                ])
                                    width="{{ $columnWidths[$columnIndex] }}%"
                                    style="width: {{ $columnWidths[$columnIndex] }}%">
                                    {{ $cellValue ?? ($columnIndex === 0 ? ($pageIndex * $rowsPerPage + $rowIndex + 1) : '') }}
                                </td>
                            @endfor
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endforeach

    <table class="final-signature-block">
        <tr>
            <td class="final-signature-heading">Submitted by:</td>
            <td class="final-signature-heading">Received by:</td>
        </tr>
        <tr>
            <td class="final-signature-cell">
                <div class="final-signature-name">{{ strtoupper($course?->teacher?->name ?? '—') }}</div>
                <div class="final-signature-line final-signature-submitted-line"></div>
                <div class="final-signature-label">Professor's Signature over Printed Name</div>
            </td>
            <td class="final-signature-cell">
                <div class="final-signature-name">LEO CARLO B. RONDINA</div>
                <div class="final-signature-line final-signature-received-line"></div>
                <div class="final-signature-label">Department Head's Signature over Printed Name</div>
            </td>
        </tr>
        <tr>
            <td class="final-signature-date-cell">
                <div class="final-signature-line final-signature-submitted-line"></div>
                <div class="final-signature-date-label">Date</div>
            </td>
            <td class="final-signature-date-cell">
                <div class="final-signature-line final-signature-received-line"></div>
                <div class="final-signature-date-label">Date</div>
            </td>
        </tr>
    </table>
@endsection
