@extends('workbook.templates.layout')

@section('content')
    @php
        $attendanceRows = $sheet['sections'][0]['rows'] ?? [];
        $studentPages = array_chunk($students->all(), 30);

        if ($studentPages === []) {
            $studentPages = [[]];
        }

        $attendanceSessions = $attendanceSessions->values();
        $dateColumnCount = max(36, $attendanceSessions->count());
        $attendanceColumns = array_pad($attendanceSessions->all(), $dateColumnCount, null);
        $dateColumnWidth = 59 / $dateColumnCount;
        $scheduleParts = array_pad(
            preg_split('/\s*(?:·|\|)\s*|\s+[-–—]\s+(?=\d)/u', $course?->schedule ?? '', 2),
            2,
            ''
        );
    @endphp

    <style>
        .attendance-page-break {
            page-break-after: always;
        }

        .attendance-title,
        .attendance-meta,
        .attendance-note,
        .attendance-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .attendance-title {
            margin-bottom: 8pt;
        }

        .attendance-title td {
            height: 21pt;
            padding: 2pt;
            background: #dce8f4;
            font-size: 15pt;
            font-weight: bold;
            text-align: center;
        }

        .attendance-meta td {
            height: 21pt;
            padding: 2pt 4pt;
            border: .6pt solid #222;
            vertical-align: top;
        }

        .attendance-meta .field-label {
            display: block;
            font-size: 6.5pt;
            line-height: 1.05;
        }

        .attendance-meta .field-value {
            display: block;
            margin-top: 2pt;
            font-size: 9pt;
            font-weight: bold;
            line-height: 1;
            text-align: center;
            white-space: normal;
            word-wrap: break-word;
        }

        .attendance-note {
            margin-top: 7pt;
            margin-bottom: 0;
            background: #dce8f4;
            font-size: 7.5pt;
            font-weight: bold;
            text-align: center;
        }

        .attendance-note td {
            height: 17pt;
            padding: 2pt 4pt;
        }

        .attendance-note .warning {
            color: #f00000;
        }

        .attendance-table {
            font-size: 5.5pt;
        }

        .attendance-table th,
        .attendance-table td {
            padding: 0 1pt;
            border: .45pt dotted #555;
            text-align: center;
            vertical-align: middle;
        }

        .attendance-table thead th {
            height: 13pt;
            background: #f4d0b3;
            border-style: solid;
            font-size: 6pt;
            line-height: 1;
        }

        .attendance-table thead tr:first-child th {
            height: 8pt;
            border-left: none;
            border-right: none;
        }

        .attendance-table thead tr:first-child th:first-child {
            border-left: .45pt solid #555;
        }

        .attendance-table thead tr:first-child th:last-child {
            border-right: .45pt solid #555;
        }

        .attendance-table thead tr:first-child .dated-session-band,
        .attendance-table thead tr:first-child .unused-session-band {
            border: none;
        }

        .attendance-table thead .summary-heading {
            background: #fff;
            white-space: nowrap;
        }

        .attendance-table thead .dated-session-band,
        .attendance-table thead .dated-session-heading {
            background: #fff200;
        }

        .attendance-table thead .unused-session-band {
            height: 8pt;
            background: #f4d0b3;
        }

        .attendance-table thead .unused-session-heading {
            background: #f4d0b3;
        }

        .attendance-table thead .dated-session-heading,
        .attendance-table thead .unused-session-heading {
            padding: 0;
            font-size: 5.5pt;
            white-space: normal;
        }

        .attendance-table tbody td {
            height: 11pt;
            font-size: 8pt;
            line-height: 1;
            white-space: nowrap;
        }

        .attendance-table tbody td:nth-child(3),
        .attendance-table tbody td:nth-child(4) {
            text-align: justify;
            text-align-last: justify;
            white-space: normal;
        }

        .attendance-table .student-cell {
            background: #fff;
        }

        .attendance-table thead tr:nth-child(2) .student-cell {
            background: #f4d0b3;
        }

        .attendance-table .absence-cell {
            background: #fff200;
        }

        .attendance-table .regular-cell {
            background: #fff;
        }

        .attendance-table .summary-cell {
            font-weight: bold;
        }
    </style>

    @foreach ($studentPages as $pageIndex => $pageStudents)
        <div class="{{ $pageIndex < count($studentPages) - 1 ? 'attendance-page-break' : '' }}">
            <table class="attendance-title">
                <tr><td>ATTENDANCE RECORD</td></tr>
            </table>

            <table class="attendance-meta">
                <tr>
                    <td width="9%" style="width: 9%"><span class="field-label">Semester</span><span class="field-value">{{ strtoupper($course?->semester ?? '—') }}</span></td>
                    <td width="8%" style="width: 8%"><span class="field-label">Academic Year</span><span class="field-value">{{ $course?->academic_year ?? '—' }}</span></td>
                    <td width="8%" style="width: 8%"><span class="field-label">Course Code</span><span class="field-value">{{ strtoupper($course?->course_code ?? '—') }}</span></td>
                    <td width="23%" style="width: 23%"><span class="field-label">Course Title</span><span class="field-value">{{ strtoupper($course?->course_title ?? '—') }}</span></td>
                    <td width="9%" style="width: 9%"><span class="field-label">Section</span><span class="field-value">{{ strtoupper($course?->section ?? '—') }}</span></td>
                    <td width="7%" style="width: 7%"><span class="field-label">Day</span><span class="field-value">{{ strtoupper(trim($scheduleParts[0])) ?: '—' }}</span></td>
                    <td width="10%" style="width: 10%"><span class="field-label">Time</span><span class="field-value">{{ strtoupper(trim($scheduleParts[1])) ?: '—' }}</span></td>
                    <td width="5%" style="width: 5%"><span class="field-label">Credits</span><span class="field-value">{{ $course?->credits ?? '—' }}</span></td>
                    <td width="6%" style="width: 6%"><span class="field-label">Room</span><span class="field-value">{{ strtoupper($course?->room ?? '—') }}</span></td>
                    <td width="15%" style="width: 15%"><span class="field-label">Professor</span><span class="field-value">{{ strtoupper($course?->teacher?->name ?? '—') }}</span></td>
                </tr>
            </table>

            <table class="attendance-note">
                <tr>
                    <td>
                        Note: Encode <span class="warning">1</span> if the student is absent; leave present and unrecorded sessions blank.
                        If Authorized Dropped (<span class="warning">AD or LOA</span>), encode <span class="warning">1</span>
                        until the last day of the semester.
                    </td>
                </tr>
            </table>

            <table class="attendance-table">
                <thead>
                    <tr>
                        <th class="student-cell" width="1.5%" style="width: 1.5%"></th>
                        <th class="student-cell" width="8%" style="width: 8%"></th>
                        <th class="student-cell" width="7.5%" style="width: 7.5%"></th>
                        <th class="student-cell" width="8%" style="width: 8%"></th>
                        <th class="student-cell" width="2%" style="width: 2%"></th>
                        @foreach ($attendanceColumns as $session)
                            <th class="{{ $session === null ? 'unused-session-band' : 'dated-session-band' }}" width="{{ $dateColumnWidth }}%" style="width: {{ $dateColumnWidth }}%"></th>
                        @endforeach
                        <th class="summary-heading" width="3.5%" style="width: 3.5%"></th>
                        <th class="summary-heading" width="3.5%" style="width: 3.5%"></th>
                        <th class="summary-heading" width="3.5%" style="width: 3.5%"></th>
                        <th class="summary-heading" width="3.5%" style="width: 3.5%"></th>
                    </tr>
                    <tr>
                        <th class="student-cell" width="1.5%" style="width: 1.5%">No.</th>
                        <th class="student-cell" width="8%" style="width: 8%">Student No.</th>
                        <th class="student-cell" width="7.5%" style="width: 7.5%">Last Name</th>
                        <th class="student-cell" width="8%" style="width: 8%">First Name</th>
                        <th class="student-cell" width="2%" style="width: 2%">MI</th>
                        @foreach ($attendanceColumns as $session)
                            <th class="{{ $session === null ? 'unused-session-heading' : 'dated-session-heading' }}" width="{{ $dateColumnWidth }}%" style="width: {{ $dateColumnWidth }}%">@if ($session?->date){{ $session->date->format('d') }}<br>{{ $session->date->format('M') }}@endif</th>
                        @endforeach
                        <th class="summary-heading" width="3.5%" style="width: 3.5%">Total MT</th>
                        <th class="summary-heading" width="3.5%" style="width: 3.5%">Total FN</th>
                        <th class="summary-heading" width="3.5%" style="width: 3.5%">Midterm</th>
                        <th class="summary-heading" width="3.5%" style="width: 3.5%">Finals</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pageStudents as $rowIndex => $student)
                        @php
                            $rowNumber = ($pageIndex * 30) + $rowIndex;
                            $row = $attendanceRows[$rowNumber] ?? [];
                            $entriesBySession = $student === null
                                ? collect()
                                : $student->attendanceEntries->keyBy('attendance_session_id');
                        @endphp
                        <tr>
                            <td class="student-cell">{{ $rowNumber + 1 }}</td>
                            <td class="student-cell">{{ $row[1] ?? '' }}</td>
                            <td class="student-cell">{{ strtoupper($row[2] ?? '') }}</td>
                            <td class="student-cell">{{ strtoupper($row[3] ?? '') }}</td>
                            <td class="student-cell">{{ strtoupper($row[4] ?? '') }}</td>
                            @foreach ($attendanceColumns as $session)
                                @php
                                    $entry = $session === null ? null : $entriesBySession->get($session->id);
                                    $attendanceCellClass = $session === null ? 'regular-cell' : 'absence-cell';
                                    $attendanceCode = $entry?->statusCode() ?? '';
                                @endphp
                                <td class="{{ $attendanceCellClass }}">{{ $attendanceCode }}</td>
                            @endforeach
                            <td class="student-cell summary-cell">{{ $row[6] ?? '' }}</td>
                            <td class="student-cell summary-cell">{{ $row[7] ?? '' }}</td>
                            <td class="student-cell summary-cell">{{ isset($row[8]) ? number_format((float) $row[8], 2) : '100.00' }}</td>
                            <td class="student-cell summary-cell">{{ isset($row[9]) ? number_format((float) $row[9], 2) : '100.00' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endforeach
@endsection
