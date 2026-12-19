@extends('workbook.templates.layout')

@section('content')
    @php
        $majorRows = $sheet['sections'][0]['rows'] ?? [];
        $rowsPerPage = 30;
        $identityColumnWidths = [3.5, 14.5, 13.5, 15, 3.5];
        $examColumnWidth = (100 - array_sum($identityColumnWidths)) / 6;
        $columnWidths = [...$identityColumnWidths, ...array_fill(0, 6, $examColumnWidth)];
        $majorPages = array_chunk($majorRows, $rowsPerPage);

        if ($majorPages === []) {
            $majorPages = [[]];
        }

        $scheduleParts = array_pad(
            preg_split('/\s*(?:·|\|)\s*|\s+[-–—]\s+(?=\d)/u', $course?->schedule ?? '', 2),
            2,
            ''
        );
        $programCoordinator = $course?->teacher?->programHead?->name
            ?? $course?->teacher?->name
            ?? '—';
        $assessments = $course?->assessments ?? collect();
        $questionMaximums = [
            'midterm' => $assessments->where('term', 'midterm')->where('category', 'major')->sum('max_score') ?: 100,
            'final' => $assessments->where('term', 'final')->where('category', 'major')->sum('max_score') ?: 100,
            'output' => $assessments->where('term', 'final')->where('category', 'final_output')->sum('max_score') ?: 25,
        ];
    @endphp

    <style>
        .major-page-break {
            page-break-after: always;
        }

        .major-title,
        .major-meta,
        .major-questions,
        .major-records {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .major-title {
            margin-bottom: 5pt;
        }

        .major-title td {
            height: 24pt;
            padding: 2pt;
            background: #dce8f4;
            color: #111;
            font-size: 15pt;
            font-weight: bold;
            line-height: 1;
            text-align: center;
        }

        .major-meta td {
            height: 25pt;
            padding: 2pt 4pt;
            border: .6pt solid #222;
            vertical-align: top;
        }

        .major-meta .field-label {
            display: block;
            font-size: 6.5pt;
            line-height: 1.05;
        }

        .major-meta .field-value {
            display: block;
            margin-top: 2pt;
            font-size: 9pt;
            font-weight: bold;
            line-height: 1.05;
            text-align: center;
            white-space: normal;
            word-wrap: break-word;
        }

        .major-records {
            font-size: 6.5pt;
        }

        .major-questions {
            margin-top: 7pt;
            font-size: 6.5pt;
        }

        .major-questions th,
        .major-records th,
        .major-records td {
            padding: 1pt;
            border: .45pt dotted #000;
            text-align: center;
            vertical-align: middle;
        }

        .major-questions th {
            height: 17pt;
            border-style: solid;
            font-size: 6pt;
            font-weight: bold;
            line-height: 1.05;
        }

        .major-records thead th {
            border-style: solid;
            font-size: 7pt;
            font-weight: bold;
            line-height: 1.05;
        }

        .major-questions thead .major-note {
            color: #ff0000;
            font-size: 8pt;
            text-align: center;
        }

        .major-questions thead .question-label {
            font-size: 6pt;
        }

        .major-questions thead .question-maximum {
            background: #ffff00;
            font-size: 11pt;
        }

        .major-records thead .student-heading {
            background: #fcd5b4;
        }

        .major-records thead .exam-heading {
            background: #daeef3;
        }

        .major-records tbody td {
            height: 18pt;
            font-size: 9pt;
            line-height: 1;
            white-space: nowrap;
        }

        .major-records tbody td:nth-child(3),
        .major-records tbody td:nth-child(4) {
            text-align: justify;
            text-align-last: justify;
            white-space: normal;
        }

        .major-records tbody td:nth-child(3),
        .major-records tbody td:nth-child(n + 6) {
            font-weight: bold;
        }
    </style>

    @foreach ($majorPages as $pageIndex => $pageRows)
        <div class="{{ $pageIndex < count($majorPages) - 1 ? 'major-page-break' : '' }}">
            <table class="major-title">
                <tr><td>MAJOR EXAM RECORDS</td></tr>
            </table>

            <table class="major-meta">
                <tr>
                    <td width="15%" style="width: 15%"><span class="field-label">Semester</span><span class="field-value">{{ strtoupper($course?->semester ?? '—') }}</span></td>
                    <td width="14%" style="width: 14%"><span class="field-label">School Year</span><span class="field-value">{{ $course?->academic_year ?? '—' }}</span></td>
                    <td width="16%" style="width: 16%"><span class="field-label">Course Code</span><span class="field-value">{{ strtoupper($course?->course_code ?? '—') }}</span></td>
                    <td width="55%" style="width: 55%"><span class="field-label">Course Title</span><span class="field-value">{{ strtoupper($course?->course_title ?? '—') }}</span></td>
                </tr>
                <tr>
                    <td><span class="field-label">Section</span><span class="field-value">{{ strtoupper($course?->section ?? '—') }}</span></td>
                    <td><span class="field-label">Day</span><span class="field-value">{{ strtoupper(trim($scheduleParts[0])) ?: '—' }}</span></td>
                    <td><span class="field-label">Time</span><span class="field-value">{{ strtoupper(trim($scheduleParts[1])) ?: '—' }}</span></td>
                    <td><span class="field-label">Coordinator</span><span class="field-value">{{ strtoupper($programCoordinator) }}</span></td>
                </tr>
                <tr>
                    <td><span class="field-label">Credits</span><span class="field-value">{{ $course?->credits ?? '—' }}</span></td>
                    <td><span class="field-label">Room</span><span class="field-value">{{ strtoupper($course?->room ?? '—') }}</span></td>
                    <td><span class="field-label">Department</span><span class="field-value">{{ strtoupper($course?->department ?? '—') }}</span></td>
                    <td><span class="field-label">Professor</span><span class="field-value">{{ strtoupper($course?->teacher?->name ?? '—') }}</span></td>
                </tr>
            </table>

            <table class="major-questions">
                <colgroup>
                    <col width="{{ array_sum($identityColumnWidths) }}%" style="width: {{ array_sum($identityColumnWidths) }}%">
                    @foreach (array_slice($columnWidths, 5) as $width)
                        <col width="{{ $width }}%" style="width: {{ $width }}%">
                    @endforeach
                </colgroup>
                <thead>
                    <tr>
                        <th class="major-note" width="{{ array_sum($identityColumnWidths) }}%" style="width: {{ array_sum($identityColumnWidths) }}%">Note: If AD (Authorized Dropped), encode -100</th>
                        <th class="question-label" width="{{ $columnWidths[5] }}%" style="width: {{ $columnWidths[5] }}%">Number of<br>Questions</th>
                        <th class="question-maximum" width="{{ $columnWidths[6] }}%" style="width: {{ $columnWidths[6] }}%">{{ $questionMaximums['midterm'] }}</th>
                        <th class="question-label" width="{{ $columnWidths[7] }}%" style="width: {{ $columnWidths[7] }}%">Number of<br>Questions</th>
                        <th class="question-maximum" width="{{ $columnWidths[8] }}%" style="width: {{ $columnWidths[8] }}%">{{ $questionMaximums['final'] }}</th>
                        <th width="{{ $columnWidths[9] }}%" style="width: {{ $columnWidths[9] }}%"></th>
                        <th class="question-maximum" width="{{ $columnWidths[10] }}%" style="width: {{ $columnWidths[10] }}%">{{ $questionMaximums['output'] }}</th>
                    </tr>
                </thead>
            </table>

            <table class="major-records">
                <colgroup>
                    @foreach ($columnWidths as $width)
                        <col width="{{ $width }}%" style="width: {{ $width }}%">
                    @endforeach
                </colgroup>
                <thead>
                    <tr>
                        <th class="student-heading" width="{{ $columnWidths[0] }}%" style="width: {{ $columnWidths[0] }}%">No.</th>
                        <th class="student-heading" width="{{ $columnWidths[1] }}%" style="width: {{ $columnWidths[1] }}%">Student No.</th>
                        <th class="student-heading" width="{{ $columnWidths[2] }}%" style="width: {{ $columnWidths[2] }}%">Last Name</th>
                        <th class="student-heading" width="{{ $columnWidths[3] }}%" style="width: {{ $columnWidths[3] }}%">First Name</th>
                        <th class="student-heading" width="{{ $columnWidths[4] }}%" style="width: {{ $columnWidths[4] }}%">MI</th>
                        <th class="exam-heading" width="{{ $columnWidths[5] }}%" style="width: {{ $columnWidths[5] }}%">ME Score</th>
                        <th class="exam-heading" width="{{ $columnWidths[6] }}%" style="width: {{ $columnWidths[6] }}%">%</th>
                        <th class="exam-heading" width="{{ $columnWidths[7] }}%" style="width: {{ $columnWidths[7] }}%">FE Score</th>
                        <th class="exam-heading" width="{{ $columnWidths[8] }}%" style="width: {{ $columnWidths[8] }}%">%</th>
                        <th class="exam-heading" width="{{ $columnWidths[9] }}%" style="width: {{ $columnWidths[9] }}%">Final Output</th>
                        <th class="exam-heading" width="{{ $columnWidths[10] }}%" style="width: {{ $columnWidths[10] }}%">%</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pageRows as $rowIndex => $row)
                        <tr>
                            @for ($columnIndex = 0; $columnIndex < 11; $columnIndex++)
                                @php
                                    $cellValue = $row[$columnIndex] ?? null;

                                    if (in_array($columnIndex, [6, 8, 10], true) && is_string($cellValue)) {
                                        $cellValue = rtrim($cellValue, '%');
                                    }

                                    if (in_array($columnIndex, [5, 7, 9], true) && is_numeric($cellValue)) {
                                        $cellValue = rtrim(rtrim(number_format((float) $cellValue, 2, '.', ''), '0'), '.');
                                    }
                                @endphp
                                <td width="{{ $columnWidths[$columnIndex] }}%" style="width: {{ $columnWidths[$columnIndex] }}%">{{ $cellValue ?? ($columnIndex === 0 ? ($pageIndex * $rowsPerPage + $rowIndex + 1) : '') }}</td>
                            @endfor
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endforeach
@endsection
