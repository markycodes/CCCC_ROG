@extends('workbook.templates.layout')

@section('content')
    @php
        $studentRows = $sheet['sections'][0]['rows'] ?? [];
        $studentPages = array_chunk($studentRows, 30);

        if ($studentPages === []) {
            $studentPages = [[]];
        }

        $scheduleParts = array_pad(
            preg_split('/\s*(?:·|\|)\s*|\s+[-–—]\s+(?=\d)/u', $course?->schedule ?? '', 2),
            2,
            ''
        );
        $scheduleTime = preg_replace(
            '/\s*-\s*/',
            '-',
            str_replace(['–', '—'], '-', trim($scheduleParts[1]))
        );
        $programCoordinator = $course?->teacher?->programHead?->name
            ?? $course?->teacher?->name
            ?? '—';
    @endphp

    <style>
        .student-page-break {
            page-break-after: always;
        }

        .student-title,
        .student-roster {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .student-meta {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .student-meta + .student-meta td {
            border-top: 0;
        }

        .student-title {
            margin-bottom: 12pt;
        }

        .student-title td {
            height: 22pt;
            padding: 2pt;
            background: #dce8f4;
            color: #111;
            font-size: 14pt;
            font-weight: bold;
            line-height: 1;
            text-align: center;
        }

        .student-meta td {
            height: 29pt;
            padding: 2pt 5pt;
            border: .6pt solid #222;
            vertical-align: top;
        }

        .student-meta .field-label {
            display: block;
            font-size: 7.5pt;
            line-height: 1.1;
        }

        .student-meta .field-value {
            display: block;
            margin-top: 3pt;
            font-size: 9pt;
            font-weight: bold;
            line-height: 1.05;
            text-align: center;
            white-space: normal;
            word-wrap: break-word;
        }

        .student-roster {
            margin-top: 13pt;
            font-size: 7.5pt;
        }

        .student-roster th,
        .student-roster td {
            border: .5pt dotted #555;
            padding: 1pt 2pt;
            text-align: center;
            vertical-align: middle;
        }

        .student-roster th {
            height: 19pt;
            border-style: solid;
            font-size: 8pt;
            font-weight: bold;
        }

        .student-roster th:nth-child(-n+5) {
            background: #f4d0b3;
        }

        .student-roster th:nth-child(n+6) {
            background: #d9edf2;
        }

        .student-roster tbody td {
            height: 18pt;
            font-size: 9pt;
            white-space: nowrap;
        }

        .student-roster td:nth-child(3) {
            font-weight: bold;
        }

        .student-roster tbody td:nth-child(3),
        .student-roster tbody td:nth-child(4) {
            text-align: justify;
            text-align-last: justify;
            white-space: normal;
        }
    </style>

    @foreach ($studentPages as $pageIndex => $pageRows)
        <div class="{{ $pageIndex < count($studentPages) - 1 ? 'student-page-break' : '' }}">
            <table class="student-title">
                <tr><td>NAME OF STUDENTS</td></tr>
            </table>

            <table class="student-meta">
                <tr>
                    <td width="19%" style="width: 19%"><span class="field-label">Semester</span><span class="field-value">{{ strtoupper($course?->semester ?? '—') }}</span></td>
                    <td width="15.5%" style="width: 15.5%"><span class="field-label">Academic Year</span><span class="field-value">{{ $course?->academic_year ?? '—' }}</span></td>
                    <td width="19%" style="width: 19%"><span class="field-label">Course Code</span><span class="field-value">{{ strtoupper($course?->course_code ?? '—') }}</span></td>
                    <td width="46.5%" style="width: 46.5%"><span class="field-label">Course Title</span><span class="field-value">{{ strtoupper($course?->course_title ?? '—') }}</span></td>
                </tr>
            </table>

            <table class="student-meta">
                <tr>
                    <td width="19%" style="width: 19%"><span class="field-label">Section</span><span class="field-value">{{ strtoupper($course?->section ?? '—') }}</span></td>
                    <td width="15.5%" style="width: 15.5%"><span class="field-label">Day</span><span class="field-value">{{ strtoupper(trim($scheduleParts[0])) ?: '—' }}</span></td>
                    <td width="19%" style="width: 19%"><span class="field-label">Time</span><span class="field-value">{{ strtoupper($scheduleTime) ?: '—' }}</span></td>
                    <td width="46.5%" style="width: 46.5%"><span class="field-label">Program Coordinator</span><span class="field-value">{{ strtoupper($programCoordinator) }}</span></td>
                </tr>
            </table>

            <table class="student-meta">
                <tr>
                    <td width="19%" style="width: 19%"><span class="field-label">Credits</span><span class="field-value">{{ $course?->credits ?? '—' }}</span></td>
                    <td width="15.5%" style="width: 15.5%"><span class="field-label">Room</span><span class="field-value">{{ strtoupper($course?->room ?? '—') }}</span></td>
                    <td width="19%" style="width: 19%"><span class="field-label">Department</span><span class="field-value">{{ strtoupper($course?->department ?? '—') }}</span></td>
                    <td width="33%" style="width: 33%"><span class="field-label">Teacher</span><span class="field-value">{{ strtoupper($course?->teacher?->name ?? '—') }}</span></td>
                    <td width="13.5%" style="width: 13.5%"><span class="field-label">Date</span><span class="field-value">{{ now()->format('j-M') }}</span></td>
                </tr>
            </table>

            <table class="student-roster">
                <thead>
                    <tr>
                        <th width="3.5%" style="width: 3.5%">No.</th>
                        <th width="15.5%" style="width: 15.5%">Student No.</th>
                        <th width="15.5%" style="width: 15.5%">Last Name</th>
                        <th width="19%" style="width: 19%">First Name</th>
                        <th width="3.5%" style="width: 3.5%">MI</th>
                        <th width="29.5%" style="width: 29.5%">Signature</th>
                        <th width="13.5%" style="width: 13.5%">Absences</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pageRows as $rowIndex => $row)
                        <tr>
                            <td>{{ $row[0] ?? ($pageIndex * 30 + $rowIndex + 1) }}</td>
                            <td>{{ $row[1] ?? '' }}</td>
                            <td>{{ strtoupper($row[2] ?? '') }}</td>
                            <td>{{ strtoupper($row[3] ?? '') }}</td>
                            <td>{{ strtoupper($row[4] ?? '') }}</td>
                            <td></td>
                            <td>{{ $row[6] ?? '' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endforeach
@endsection
