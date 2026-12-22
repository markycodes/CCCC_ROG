@extends('workbook.templates.layout')

@section('content')
    @php
        $gradeScale = $sheet['sections'][0]['rows'] ?? [];
        $studentRows = $sheet['sections'][1]['rows'] ?? [];
        $studentPages = array_chunk($studentRows, 30);

        if ($studentPages === []) {
            $studentPages = [[]];
        }

        $leftGradeScale = array_slice($gradeScale, 0, 5);
        $rightGradeScale = array_slice($gradeScale, 5, 6);
        $room = preg_replace('/^.*\b(?:ROOM|RM)\.?\s*/i', '', trim($course?->room ?? '')) ?? '';
        $roomDisplay = $room !== '' ? 'ROOM '.$room : '—';
        $scheduleParts = array_pad(
            preg_split('/\s*(?:·|\|)\s*|\s+[-–—]\s+(?=\d)/u', $course?->schedule ?? '', 2),
            2,
            ''
        );
        $day = strtoupper(trim($scheduleParts[0] ?? ''));
        $dayDisplay = $day === 'TF' ? 'TUESDAY/FRIDAY' : $day;
    @endphp

    <style>
        .rog-page-break {
            page-break-after: always;
        }

        .rog-course-frame,
        .rog-course-meta,
        .rog-grade-scale,
        .rog-student-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .rog-course-frame > tbody > tr > .rog-course-cell {
            padding: 0;
            border: none;
            vertical-align: top;
        }

        .rog-course-frame > tbody > tr > .rog-scale-cell {
            padding: 2pt;
            border: .6pt solid #222;
            vertical-align: top;
        }

        .rog-course-meta td {
            height: 24pt;
            padding: 2pt 4pt;
            border: .6pt solid #222;
            vertical-align: top;
        }

        .rog-course-meta .field-label {
            display: block;
            font-size: 6.5pt;
            line-height: 1.05;
        }

        .rog-course-meta .field-value {
            display: block;
            margin-top: 3pt;
            font-size: 9pt;
            font-weight: bold;
            line-height: 1.05;
            text-align: center;
            white-space: normal;
            word-wrap: break-word;
        }

        .rog-grade-scale {
            font-size: 6pt;
        }

        .rog-grade-scale th {
            height: 20pt;
            padding: 2pt 0 4pt;
            border-bottom: .6pt solid #222;
            font-size: 9pt;
            font-weight: bold;
            text-align: center;
        }

        .rog-grade-scale td {
            padding: 1.5pt 1pt;
            font-size: 6pt;
            font-weight: bold;
            text-align: center;
            white-space: nowrap;
        }

        .rog-grade-scale .grade-scale-gap,
        .rog-grade-scale .grade-scale-margin {
            padding: 0;
        }

        .rog-grade-scale .grade-scale-note {
            padding-top: 4pt;
            font-size: 5pt;
            font-style: italic;
            font-weight: normal;
            white-space: normal;
        }

        .rog-grade-scale .grade-scale-resolution {
            padding-top: 2pt;
            font-size: 5pt;
            font-weight: bold;
            text-align: center;
            white-space: normal;
        }

        .rog-data-gap {
            height: 8pt;
        }

        .rog-resolution {
            margin-top: 7pt;
            margin-bottom: 12pt;
            font-size: 7.5pt;
            font-weight: bold;
            text-align: right;
        }

        .rog-student-table {
            font-size: 7pt;
        }

        .rog-student-table th,
        .rog-student-table td {
            padding: 1pt 2pt;
            border: .45pt dotted #555;
            text-align: center;
            vertical-align: middle;
        }

        .rog-student-table th {
            height: 24pt;
            border-style: solid;
            background: #f4d0b3;
            font-size: 7pt;
            line-height: 1.05;
        }

        .rog-student-table tbody td {
            height: 13pt;
            font-size: 9pt;
            line-height: 1;
            white-space: nowrap;
        }

        .rog-student-table .grade-outcome-alert {
            color: #f00;
            font-weight: bold;
        }

        .rog-student-table .remarks-passed {
            color: #000;
            font-weight: bold;
        }

        .rog-student-table tbody td:nth-child(3) {
            font-weight: bold;
        }

        .rog-student-table tbody td:nth-child(3),
        .rog-student-table tbody td:nth-child(4) {
            text-align: justify;
            text-align-last: justify;
            white-space: normal;
        }

        .rog-student-table tbody td:nth-child(6),
        .rog-student-table tbody td:nth-child(7),
        .rog-student-table tbody td:nth-child(8) {
            font-weight: bold;
        }

        .rog-signoff {
            width: 100%;
            margin-top: 5pt;
            border-collapse: collapse;
            table-layout: fixed;
            page-break-inside: avoid;
        }

        .rog-signoff td {
            height: 22pt;
            padding: 1pt 2pt;
            border: .45pt dotted #555;
            vertical-align: middle;
        }

        .rog-signoff .rog-signatory {
            width: 37%;
        }

        .rog-signoff .rog-signature {
            width: 45%;
        }

        .rog-signoff .rog-date {
            width: 18%;
        }

        .rog-signatory-heading {
            font-size: 6pt;
            font-weight: bold;
            line-height: 1;
        }

        .rog-signatory-name {
            font-size: 8pt;
            font-weight: bold;
            line-height: 1.05;
            text-align: center;
        }

        .rog-signatory-role {
            font-size: 5.5pt;
            line-height: 1;
            text-align: center;
        }

        .rog-signature-space {
            height: 12pt;
        }

        .rog-signature,
        .rog-date {
            font-size: 6pt;
            text-align: center;
        }
    </style>

    @foreach ($studentPages as $pageIndex => $pageStudents)
        <div class="{{ $pageIndex < count($studentPages) - 1 ? 'rog-page-break' : '' }}">
            <table class="rog-course-frame">
                <tr>
                    <td class="rog-course-cell" width="65%" style="width: 65%">
                        <table class="rog-course-meta">
                            <tr>
                                <td width="28%" style="width: 28%"><span class="field-label">Semester</span><span class="field-value">{{ strtoupper($course?->semester ?? '—') }}</span></td>
                                <td width="47%" style="width: 47%"><span class="field-label">Academic Year</span><span class="field-value">{{ $course?->academic_year ?? '—' }}</span></td>
                                <td width="25%" style="width: 25%"><span class="field-label">Department</span><span class="field-value">{{ strtoupper($course?->department ?? '—') }}</span></td>
                            </tr>
                        </table>
                        <table class="rog-course-meta">
                            <tr>
                                <td width="28%" style="width: 28%"><span class="field-label">Course Code</span><span class="field-value">{{ strtoupper($course?->course_code ?? '—') }}</span></td>
                                <td width="72%" style="width: 72%"><span class="field-label">Course Title</span><span class="field-value">{{ strtoupper($course?->course_title ?? '—') }}</span></td>
                            </tr>
                        </table>
                        <table class="rog-course-meta">
                            <tr>
                                <td width="28%" style="width: 28%"><span class="field-label">Section</span><span class="field-value">{{ strtoupper($course?->section ?? '—') }}</span></td>
                                <td width="47%" style="width: 47%"><span class="field-label">Credit</span><span class="field-value">{{ $course?->credits !== null ? $course->credits.' Units' : '—' }}</span></td>
                                <td width="25%" style="width: 25%"><span class="field-label">Day</span><span class="field-value">{{ $dayDisplay ?: '—' }}</span></td>
                            </tr>
                        </table>
                        <table class="rog-course-meta">
                            <tr>
                                <td width="28%" style="width: 28%"><span class="field-label">Room</span><span class="field-value">{{ strtoupper($roomDisplay) }}</span></td>
                                <td width="47%" style="width: 47%"><span class="field-label">Professor</span><span class="field-value">{{ strtoupper($course?->teacher?->name ?? '—') }}</span></td>
                                <td width="25%" style="width: 25%"><span class="field-label">Time</span><span class="field-value">{{ strtoupper($scheduleParts[1] ?? '') ?: '—' }}</span></td>
                            </tr>
                        </table>
                    </td>
                    <td class="rog-scale-cell" width="35%" style="width: 35%">
                        <table class="rog-grade-scale">
                            <colgroup>
                                <col width="6%" style="width: 6%">
                                <col width="20%" style="width: 20%">
                                <col width="10%" style="width: 10%">
                                <col width="8%" style="width: 8%">
                                <col width="12%" style="width: 12%">
                                <col width="20%" style="width: 20%">
                                <col width="10%" style="width: 10%">
                                <col width="8%" style="width: 8%">
                                <col width="6%" style="width: 6%">
                            </colgroup>
                            <thead><tr><th colspan="9">GRADING SYSTEM</th></tr></thead>
                            <tbody>
                                @for ($scaleIndex = 0; $scaleIndex < 6; $scaleIndex++)
                                    @php
                                        $leftScaleRow = $leftGradeScale[$scaleIndex] ?? ['', '', ''];
                                        $rightScaleRow = $rightGradeScale[$scaleIndex] ?? ['', '', ''];
                                    @endphp
                                    <tr>
                                        <td class="grade-scale-margin"></td>
                                        @foreach ($leftScaleRow as $scaleValue)
                                            <td>{{ str_replace(['–', '−'], [' - ', '-'], $scaleValue) }}</td>
                                        @endforeach
                                        <td class="grade-scale-gap"></td>
                                        @foreach ($rightScaleRow as $scaleValue)
                                            <td>{{ str_replace(['–', '−'], [' - ', '-'], $scaleValue) }}</td>
                                        @endforeach
                                        <td class="grade-scale-margin"></td>
                                    </tr>
                                @endfor
                                <tr>
                                    <td class="grade-scale-note" colspan="9">
                                        * AD (Authorized Dropped) // D (Officially Dropped) // LOA (Leave of Absence)
                                    </td>
                                </tr>
                                <tr>
                                    <td class="grade-scale-resolution" colspan="9">
                                        As per Board Resolution No. 18, Series 2024
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </td>
                </tr>
            </table>

            <div class="rog-data-gap" aria-hidden="true"></div>

            <table class="rog-student-table">
                <thead>
                    <tr>
                        <th width="4%" style="width: 4%">No.</th>
                        <th width="13%" style="width: 13%">Student No.</th>
                        <th width="13%" style="width: 13%">Last Name</th>
                        <th width="21%" style="width: 21%">First Name</th>
                        <th width="5.5%" style="width: 5.5%">MI</th>
                        <th width="9.5%" style="width: 9.5%">Final<br>Grade</th>
                        <th width="9.5%" style="width: 9.5%">Point<br>Equivalent</th>
                        <th width="9.5%" style="width: 9.5%">Letter<br>Equivalent</th>
                        <th width="15%" style="width: 15%">Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pageStudents as $rowIndex => $student)
                        <tr>
                            @for ($columnIndex = 0; $columnIndex < 10; $columnIndex++)
                                @php
                                    $cellValue = $student[$columnIndex] ?? null;
                                    $remarks = $student[9] ?? null;

                                    if (in_array($columnIndex, [2, 3, 4], true) && is_string($cellValue)) {
                                        $cellValue = strtoupper($cellValue);
                                    }

                                    if (in_array($columnIndex, [6, 7], true) && is_numeric($cellValue)) {
                                        $cellValue = number_format((float) $cellValue, 2);
                                    }
                                @endphp
                                @if ($columnIndex !== 5)
                                    @if (in_array($columnIndex, [6, 7, 8, 9], true) && in_array($remarks, ['Failed', 'UD'], true))
                                        <td class="grade-outcome-alert">{{ $cellValue }}</td>
                                    @elseif ($columnIndex === 9 && $cellValue === 'Passed')
                                        <td class="remarks-passed">{{ $cellValue }}</td>
                                    @else
                                        <td>{{ $cellValue ?? ($columnIndex === 0 ? ($pageIndex * 30 + $rowIndex + 1) : '') }}</td>
                                    @endif
                                @endif
                            @endfor
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endforeach

    <table class="rog-signoff">
        <tbody>
            <tr>
                <td class="rog-signatory">
                    <div class="rog-signatory-heading">SUBMITTED BY:</div>
                    <div class="rog-signatory-name">{{ strtoupper($course?->teacher?->name ?? '—') }}</div>
                    <div class="rog-signatory-role">CCCC FACULTY</div>
                </td>
                <td class="rog-signature">
                    <div class="rog-signature-space"></div>
                    SIGNATURE
                </td>
                <td class="rog-date">
                    11/17/2026<br>
                    DATE
                </td>
            </tr>
            <tr>
                <td class="rog-signatory">
                    <div class="rog-signatory-heading">CHECKED BY:</div>
                    <div class="rog-signatory-name">LEO CARLO B. RONDINA</div>
                    <div class="rog-signatory-role">DEAN, ICEGPS</div>
                </td>
                <td class="rog-signature">
                    <div class="rog-signature-space"></div>
                    SIGNATURE
                </td>
                <td class="rog-date">
                    <div class="rog-signature-space"></div>
                    DATE
                </td>
            </tr>
            <tr>
                <td class="rog-signatory">
                    <div class="rog-signatory-heading">NOTED:</div>
                    <div class="rog-signatory-name">MARY JOY M. CAPITO</div>
                    <div class="rog-signatory-role">OIC-VICE PRESIDENT FOR ACADEMIC AFFAIRS</div>
                </td>
                <td class="rog-signature">
                    <div class="rog-signature-space"></div>
                    SIGNATURE
                </td>
                <td class="rog-date">
                    <div class="rog-signature-space"></div>
                    DATE
                </td>
            </tr>
            <tr>
                <td class="rog-signatory">
                    <div class="rog-signatory-heading">SUBMITTED TO:</div>
                    <div class="rog-signatory-name">ZERRAH JILL P. LOBREGUITO</div>
                    <div class="rog-signatory-role">REGISTRAR</div>
                </td>
                <td class="rog-signature">
                    <div class="rog-signature-space"></div>
                    SIGNATURE
                </td>
                <td class="rog-date">
                    <div class="rog-signature-space"></div>
                    DATE
                </td>
            </tr>
        </tbody>
    </table>
@endsection
