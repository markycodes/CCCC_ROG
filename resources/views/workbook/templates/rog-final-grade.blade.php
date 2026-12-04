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
        $scheduleParts = array_pad(
            preg_split('/\s*(?:·|\|)\s*|\s+[-–—]\s+(?=\d)/u', $course?->schedule ?? '', 2),
            2,
            ''
        );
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
            font-size: 7.5pt;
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

        .rog-resolution {
            margin-top: 7pt;
            margin-bottom: 31pt;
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
            height: 16pt;
            line-height: 1;
            white-space: nowrap;
        }

        .rog-student-table tbody td:nth-child(3) {
            font-weight: bold;
        }

        .rog-student-table tbody td:nth-child(6),
        .rog-student-table tbody td:nth-child(7),
        .rog-student-table tbody td:nth-child(8),
        .rog-student-table tbody td:nth-child(9) {
            font-weight: bold;
        }
    </style>

    @foreach ($studentPages as $pageIndex => $pageStudents)
        @php
            $displayStudents = array_pad($pageStudents, 30, []);
        @endphp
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
                                <td width="47%" style="width: 47%"><span class="field-label">Credit</span><span class="field-value">{{ $course?->credits ?? '—' }}</span></td>
                                <td width="25%" style="width: 25%"><span class="field-label">Day</span><span class="field-value">{{ strtoupper($scheduleParts[0] ?? '') ?: '—' }}</span></td>
                            </tr>
                        </table>
                        <table class="rog-course-meta">
                            <tr>
                                <td width="28%" style="width: 28%"><span class="field-label">Room</span><span class="field-value">{{ strtoupper($course?->room ?? '—') }}</span></td>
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
                                            <td>{{ str_replace('–', ' - ', $scaleValue) }}</td>
                                        @endforeach
                                        <td class="grade-scale-gap"></td>
                                        @foreach ($rightScaleRow as $scaleValue)
                                            <td>{{ str_replace('–', ' - ', $scaleValue) }}</td>
                                        @endforeach
                                        <td class="grade-scale-margin"></td>
                                    </tr>
                                @endfor
                                <tr>
                                    <td class="grade-scale-note" colspan="9">
                                        * AD (Authorized Dropped) // D (Officially Dropped) // LOA (Leave of Absence)
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </td>
                </tr>
            </table>

            <p class="rog-resolution">As per Board Resolution No. 18, Series 2024</p>

            <table class="rog-student-table">
                <thead>
                    <tr>
                        <th width="4%" style="width: 4%">No.</th>
                        <th width="15%" style="width: 15%">Student No.</th>
                        <th width="16%" style="width: 16%">Last Name</th>
                        <th width="16%" style="width: 16%">First Name</th>
                        <th width="5.5%" style="width: 5.5%">MI</th>
                        <th width="7%" style="width: 7%">Midterm<br>Grade</th>
                        <th width="7%" style="width: 7%">Final<br>Grade</th>
                        <th width="7%" style="width: 7%">Point<br>Equivalent</th>
                        <th width="7%" style="width: 7%">Letter<br>Equivalent</th>
                        <th width="15.5%" style="width: 15.5%">Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($displayStudents as $rowIndex => $student)
                        <tr>
                            @for ($columnIndex = 0; $columnIndex < 10; $columnIndex++)
                                @php
                                    $cellValue = $student[$columnIndex] ?? null;

                                    if (in_array($columnIndex, [2, 3, 4], true) && is_string($cellValue)) {
                                        $cellValue = strtoupper($cellValue);
                                    }

                                    if (in_array($columnIndex, [5, 6], true) && is_numeric($cellValue)) {
                                        $cellValue = number_format((float) $cellValue, 0);
                                    } elseif ($columnIndex === 7 && is_numeric($cellValue)) {
                                        $cellValue = number_format((float) $cellValue, 2);
                                    }
                                @endphp
                                <td>{{ $cellValue ?? ($columnIndex === 0 ? ($pageIndex * 30 + $rowIndex + 1) : '') }}</td>
                            @endfor
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endforeach
@endsection
