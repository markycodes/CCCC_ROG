@extends('workbook.templates.layout')

@section('content')
    @php
        $gradingRows = $sheet['sections'][0]['rows'] ?? [];
        $rowsPerPage = 15;
        $gradingPages = array_chunk($gradingRows, $rowsPerPage);
        $percentageColumnIndexes = [5, 7, 10];
        $numericColumnIndexes = [6, 8, 9, 11, 12, 13];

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
        .grading-page-break {
            page-break-after: always;
        }

        .grading-course-meta,
        .grading-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .grading-course-meta td {
            height: 27pt;
            padding: 2pt 4pt;
            border: .6pt solid #222;
            vertical-align: top;
        }

        .grading-course-meta .grading-meta-offset {
            border: none;
        }

        .grading-course-meta .field-label {
            display: block;
            font-size: 6.5pt;
            line-height: 1.05;
        }

        .grading-course-meta .field-value {
            display: block;
            margin-top: 3pt;
            font-size: 9pt;
            font-weight: bold;
            line-height: 1.05;
            text-align: center;
            white-space: normal;
            word-wrap: break-word;
        }

        .grading-table {
            margin-top: 12pt;
            font-size: 5.5pt;
        }

        .grading-table th,
        .grading-table td {
            padding: 1pt;
            border: .45pt dotted #555;
            text-align: center;
            vertical-align: middle;
        }

        .grading-table thead th {
            border-style: solid;
            font-size: 6pt;
            font-weight: bold;
            line-height: 1;
        }

        .grading-table thead .grading-spacer {
            background: #fff;
            border: none;
        }

        .grading-table .grading-gap {
            width: 2.5%;
            background: #fff;
            border: none;
        }

        .grading-table thead .student-heading,
        .grading-table thead .written-heading,
        .grading-table thead .major-heading,
        .grading-table thead .result-heading {
            background: #f4d0b3;
        }

        .grading-table thead .midterm-grade-heading {
            background: #d9d9d9;
        }

        .grading-table thead .written-group,
        .grading-table thead .written-column {
            background: #e7f0dc;
        }

        .grading-table thead .performance-group,
        .grading-table thead .performance-column {
            background: #fff200;
        }

        .grading-table thead .major-group,
        .grading-table thead .major-column {
            background: #f4d0b3;
        }

        .grading-table thead .grading-group {
            height: 17pt;
        }

        .grading-table thead .grading-columns {
            height: 23pt;
        }

        .grading-table thead .grading-weights {
            height: 14pt;
        }

        .grading-table tbody td {
            height: 14pt;
            font-size: 9pt;
            line-height: 1;
            white-space: nowrap;
        }

        .grading-table tbody td:nth-child(3),
        .grading-table tbody td:nth-child(4) {
            text-align: justify;
            text-align-last: justify;
            white-space: normal;
        }

        .grading-table tbody td:nth-child(3) {
            font-weight: bold;
        }

        .grading-table .remarks-failed {
            color: #f00;
            font-weight: bold;
        }

        .grading-table .grade-outcome-alert {
            color: #f00;
            font-weight: bold;
        }

        .grading-table .remarks-passed {
            color: #000;
            font-weight: bold;
        }

        .grading-signature-block {
            width: 86%;
            margin: 12pt auto 0;
            border-collapse: collapse;
            table-layout: fixed;
            page-break-inside: avoid;
        }

        .grading-signature-block td {
            padding: 0;
            border: none;
            vertical-align: top;
        }

        .grading-signature-submitted {
            height: 18pt;
            padding-left: 8% !important;
            font-size: 7pt;
        }

        .grading-signature-cell {
            text-align: center;
        }

        .grading-signature-name {
            min-height: 12pt;
            font-size: 7pt;
            font-weight: bold;
            line-height: 1;
        }

        .grading-signature-line {
            width: 54%;
            margin: 0 auto;
            border-top: .6pt solid #222;
        }

        .grading-signature-label,
        .grading-date-label {
            font-size: 6pt;
            line-height: 1.05;
        }

        .grading-date-cell {
            padding-top: 16pt !important;
            text-align: center;
        }

        .grading-date-line {
            width: 54%;
            margin: 0 auto;
            border-top: .6pt solid #000;
        }
    </style>

    @foreach ($gradingPages as $pageIndex => $pageRows)
        <div class="{{ $pageIndex < count($gradingPages) - 1 ? 'grading-page-break' : '' }}">
            <table class="grading-course-meta">
                <tr>
                    <td width="13%" style="width: 13%"><span class="field-label">Semester</span><span class="field-value">{{ strtoupper($course?->semester ?? '—') }}</span></td>
                    <td width="12%" style="width: 12%"><span class="field-label">Academic Year</span><span class="field-value">{{ $course?->academic_year ?? '—' }}</span></td>
                    <td width="12%" style="width: 12%"><span class="field-label">Course Code</span><span class="field-value">{{ strtoupper($course?->course_code ?? '—') }}</span></td>
                    <td width="34%" style="width: 34%"><span class="field-label">Course Title</span><span class="field-value">{{ strtoupper($course?->course_title ?? '—') }}</span></td>
                    <td width="7%" style="width: 7%"><span class="field-label">Credits</span><span class="field-value">{{ $course?->credits ?? '—' }}</span></td>
                    <td width="22%" style="width: 22%"><span class="field-label">Teacher</span><span class="field-value">{{ strtoupper($course?->teacher?->name ?? '—') }}</span></td>
                </tr>
            </table>

            <table class="grading-course-meta">
                <tr>
                    <td class="grading-meta-offset" width="60%" style="width: 60%"></td>
                    <td width="9%" style="width: 9%"><span class="field-label">Section</span><span class="field-value">{{ strtoupper($course?->section ?? '—') }}</span></td>
                    <td width="8%" style="width: 8%"><span class="field-label">Room</span><span class="field-value">{{ strtoupper($course?->room ?? '—') }}</span></td>
                    <td width="11%" style="width: 11%"><span class="field-label">Day</span><span class="field-value">{{ strtoupper(trim($scheduleParts[0])) ?: '—' }}</span></td>
                    <td width="12%" style="width: 12%"><span class="field-label">Time</span><span class="field-value">{{ strtoupper(trim($scheduleParts[1])) ?: '—' }}</span></td>
                </tr>
            </table>

            <table class="grading-table">
                <thead>
                    <tr class="grading-group">
                        <th class="grading-spacer" width="3%" style="width: 3%"></th>
                        <th class="grading-spacer" width="11%" style="width: 11%"></th>
                        <th class="grading-spacer" width="12%" style="width: 12%"></th>
                        <th class="grading-spacer" width="12%" style="width: 12%"></th>
                        <th class="grading-spacer" width="2%" style="width: 2%"></th>
                        <th class="written-group" colspan="2" width="9%" style="width: 9%">Written Works</th>
                        <th class="performance-group" colspan="2" width="10.5%" style="width: 10.5%">Performance Tasks</th>
                        <th class="grading-gap" width="2.5%" style="width: 2.5%"></th>
                        <th class="major-group" colspan="3" width="14%" style="width: 14%">Major Exam</th>
                        <th class="grading-spacer" width="6%" style="width: 6%"></th>
                        <th class="grading-spacer" width="6%" style="width: 6%"></th>
                        <th class="grading-spacer" width="6%" style="width: 6%"></th>
                        <th class="grading-spacer" width="6%" style="width: 6%"></th>
                    </tr>
                    <tr class="grading-weights">
                        <th class="grading-spacer" width="3%" style="width: 3%"></th>
                        <th class="grading-spacer" width="11%" style="width: 11%"></th>
                        <th class="grading-spacer" width="12%" style="width: 12%"></th>
                        <th class="grading-spacer" width="12%" style="width: 12%"></th>
                        <th class="grading-spacer" width="2%" style="width: 2%"></th>
                        <th class="written-weight" colspan="2" width="9%" bgcolor="#fff" style="width: 9%; background-color: #fff">30%</th>
                        <th class="performance-weight" colspan="2" width="10.5%" bgcolor="#fff" style="width: 10.5%; background-color: #fff">30%</th>
                        <th class="grading-gap" width="2.5%" style="width: 2.5%"></th>
                        <th class="major-weight" colspan="3" width="14%" bgcolor="#fff" style="width: 14%; background-color: #fff">40%</th>
                        <th class="grading-spacer" width="6%" style="width: 6%"></th>
                        <th class="grading-spacer" width="6%" style="width: 6%"></th>
                        <th class="grading-spacer" width="6%" style="width: 6%"></th>
                        <th class="grading-spacer" width="6%" style="width: 6%"></th>
                    </tr>
                    <tr class="grading-columns">
                        <th class="student-heading" width="2%" style="width: 2%">No.</th>
                        <th class="student-heading" width="11%" style="width: 11%">Student No.</th>
                        <th class="student-heading" width="12%" style="width: 12%">Last Name</th>
                        <th class="student-heading" width="12%" style="width: 12%">First Name</th>
                        <th class="student-heading" width="2%" style="width: 2%">MI</th>
                        <th class="written-column" width="4.5%" style="width: 4.5%">%</th>
                        <th class="written-column" width="4.5%" style="width: 4.5%">Pts</th>
                        <th class="performance-column" width="4.5%" style="width: 4.5%">%</th>
                        <th class="performance-column" width="6%" style="width: 6%">Pts</th>
                        <th class="grading-gap" width="2.5%" style="width: 2.5%"></th>
                        <th class="major-column" width="5%" style="width: 5%">Score</th>
                        <th class="major-column" width="4%" style="width: 4%">%</th>
                        <th class="major-column" width="5%" style="width: 5%">Pts</th>
                        <th class="result-heading midterm-grade-heading" width="6%" style="width: 6%">Midterm<br>Grade</th>
                        <th class="result-heading" width="6%" style="width: 6%">Point<br>Equivalent</th>
                        <th class="result-heading" width="6%" style="width: 6%">Letter<br>Equivalent</th>
                        <th class="result-heading" width="6%" style="width: 6%">Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pageRows as $rowIndex => $row)
                        @php
                            $gradeOutcomeIsAlert = in_array($row[15] ?? null, ['Failed', 'UD'], true)
                                || in_array('UD', array_slice($row, 12, 3), true);
                        @endphp
                        <tr>
                            @for ($columnIndex = 0; $columnIndex < 16; $columnIndex++)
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
                                    <td class="grading-gap"></td>
                                @endif
                                @if ($gradeOutcomeIsAlert && $columnIndex >= 5)
                                    <td class="grade-outcome-alert{{ $columnIndex === 15 && $cellValue === 'Failed' ? ' remarks-failed' : '' }}">{{ $cellValue ?? ($columnIndex === 0 ? ($pageIndex * $rowsPerPage + $rowIndex + 1) : '') }}</td>
                                @elseif ($columnIndex === 15 && $cellValue === 'Failed')
                                    <td class="remarks-failed">{{ $cellValue }}</td>
                                @elseif ($columnIndex === 15 && $cellValue === 'Passed')
                                    <td class="remarks-passed">{{ $cellValue }}</td>
                                @else
                                    <td>{{ $cellValue ?? ($columnIndex === 0 ? ($pageIndex * $rowsPerPage + $rowIndex + 1) : '') }}</td>
                                @endif
                            @endfor
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endforeach

    <table class="grading-signature-block">
        <tr>
            <td class="grading-signature-submitted" colspan="2">Submitted by:</td>
        </tr>
        <tr>
            <td class="grading-signature-cell">
                <div class="grading-signature-name">{{ strtoupper($course?->teacher?->name ?? '—') }}</div>
                <div class="grading-signature-line"></div>
                <div class="grading-signature-label">Professor's Signature over Printed Name</div>
            </td>
            <td class="grading-signature-cell">
                <div class="grading-signature-name">&nbsp;</div>
                <div class="grading-signature-line"></div>
                <div class="grading-signature-label">Department Head's Signature over Printed Name</div>
            </td>
        </tr>
        <tr>
            <td class="grading-date-cell">
                <div class="grading-date-line"></div>
                <div class="grading-date-label">Date</div>
            </td>
            <td class="grading-date-cell">
                <div class="grading-date-line"></div>
                <div class="grading-date-label">Date</div>
            </td>
        </tr>
    </table>
@endsection
