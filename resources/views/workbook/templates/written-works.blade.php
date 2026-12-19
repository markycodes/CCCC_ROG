@extends('workbook.templates.layout')

@section('content')
    @php
        $writtenRows = $sheet['sections'][0]['rows'] ?? [];
        $studentPages = array_chunk($students->all(), 30);

        if ($studentPages === []) {
            $studentPages = [[]];
        }

        $courseAssessments = $course?->assessments ?? collect();
        $midtermWorks = $courseAssessments
            ->where('term', 'midterm')
            ->where('category', 'written')
            ->sortBy('position')
            ->values()
            ->all();
        $finalWorks = $courseAssessments
            ->where('term', 'final')
            ->where('category', 'written')
            ->sortBy('position')
            ->values()
            ->all();
        $midtermMaxTotal = $midtermWorks === [] ? null : array_sum(array_map(
            static fn ($work): float => (float) ($work->max_score ?? 0),
            $midtermWorks
        ));
        $finalMaxTotal = $finalWorks === [] ? null : array_sum(array_map(
            static fn ($work): float => (float) ($work->max_score ?? 0),
            $finalWorks
        ));

        $scoreColumnCount = 5;
        $midtermColumns = array_pad($midtermWorks, max($scoreColumnCount, count($midtermWorks)), null);
        $finalColumns = array_pad($finalWorks, max($scoreColumnCount, count($finalWorks)), null);
        $termGroupWidth = 30.25;
        $termColumnGapWidth = $termGroupWidth * .125;
        $termContentWidth = $termGroupWidth - $termColumnGapWidth;
        $termScoreWidth = ($termContentWidth * .5) / count($midtermColumns);
        $finalScoreWidth = ($termContentWidth * .5) / count($finalColumns);
        $totalWidth = $termContentWidth * .12;
        $percentWidth = $termContentWidth * .19;
        $pointsWidth = $termContentWidth * .19;
        $scheduleParts = array_pad(
            preg_split('/\s*(?:·|\|)\s*|\s+[-–—]\s+(?=\d)/u', $course?->schedule ?? '', 2),
            2,
            ''
        );
        $formatScore = static function (mixed $value): string {
            if (! is_numeric($value)) {
                return $value === null ? '' : (string) $value;
            }

            return rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
        };
        $formatPoints = static fn (mixed $value): string => is_numeric($value)
            ? number_format((float) $value, 0)
            : '';
    @endphp

    <style>
        .written-page-break {
            page-break-after: always;
        }

        .written-title,
        .written-meta,
        .written-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .written-title {
            margin-bottom: 8pt;
        }

        .written-title td {
            height: 23pt;
            padding: 2pt;
            background: #dce8f4;
            color: #111;
            font-size: 17pt;
            font-weight: bold;
            line-height: 1;
            text-align: center;
        }

        .written-meta td {
            height: 21pt;
            padding: 2pt 4pt;
            border: .6pt solid #222;
            vertical-align: top;
        }

        .written-meta .field-label {
            display: block;
            font-size: 6.5pt;
            line-height: 1.05;
        }

        .written-meta .field-value {
            display: block;
            margin-top: 2pt;
            font-size: 9pt;
            font-weight: bold;
            line-height: 1;
            text-align: center;
            white-space: normal;
            word-wrap: break-word;
        }

        .written-table {
            margin-top: 12pt;
            font-size: 5.5pt;
        }

        .written-table th,
        .written-table td {
            padding: 0 1pt;
            border: .45pt dotted #555;
            text-align: center;
            vertical-align: middle;
        }

        .written-table thead th {
            border-style: solid;
            font-size: 6.5pt;
            font-weight: bold;
            line-height: 1;
        }

        .written-table thead .group-row th,
        .written-table thead .weight-row th {
            border: none;
        }

        .written-table thead .student-heading {
            background: #f4d0b3;
        }

        .written-table thead .heading-spacer,
        .written-table .term-gap {
            background: #fff;
            border: none;
        }

        .written-table thead .midterm-band,
        .written-table thead .midterm-column {
            background: #dce8f4;
        }

        .written-table thead .midterm-score-column,
        .written-table thead .midterm-summary-column {
            background: #fff;
        }

        .written-table thead .final-band {
            background: #f4d0b3;
        }

        .written-table thead .final-column {
            background: #fff;
        }

        .written-table thead .total-column {
            background: #d9ead3;
        }

        .written-table thead .term-weight {
            background: #fff;
        }

        .written-table thead .weight-row .weight-gap,
        .written-table thead .weight-row .midterm-band,
        .written-table thead .weight-row .total-column,
        .written-table thead .weight-row .term-weight {
            background: #f4d0b3;
        }

        .written-table thead .weight-row .final-band,
        .written-table thead .weight-row .final-total-column {
            background: #dce8f4;
            border-bottom: .45pt solid #222;
        }

        .written-table thead .weight-row .final-weight {
            background: #fff;
            border-bottom: .45pt solid #222;
        }

        .written-table thead .weight-row .final-weight-gap {
            background: #fff;
        }

        .written-table thead .group-row {
            height: 11pt;
        }

        .written-table thead .weight-row {
            height: 12pt;
        }

        .written-table thead .column-row {
            height: 14pt;
        }

        .written-table tbody td {
            height: 12pt;
            font-size: 9pt;
            line-height: 1;
            white-space: nowrap;
        }

        .written-table tbody td:nth-child(3),
        .written-table tbody td:nth-child(4) {
            text-align: justify;
            text-align-last: justify;
            white-space: normal;
        }

        .written-table tbody .student-cell {
            background: #fff;
        }

        .written-table tbody .student-name,
        .written-table tbody .total-cell,
        .written-table tbody .points-cell {
            font-weight: bold;
        }
    </style>

    @foreach ($studentPages as $pageIndex => $pageStudents)
        <div class="{{ $pageIndex < count($studentPages) - 1 ? 'written-page-break' : '' }}">
            <table class="written-title">
                <tr><td>Written Works</td></tr>
            </table>

            <table class="written-meta">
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

            <table class="written-table">
                <thead>
                    <tr class="group-row">
                        <th class="heading-spacer" rowspan="2" width="2%" style="width: 2%"></th>
                        <th class="heading-spacer" rowspan="2" width="10%" style="width: 10%"></th>
                        <th class="heading-spacer" rowspan="2" width="9%" style="width: 9%"></th>
                        <th class="heading-spacer" rowspan="2" width="11%" style="width: 11%"></th>
                        <th class="heading-spacer" rowspan="2" width="3%" style="width: 3%"></th>
                        <th class="midterm-band" colspan="{{ count($midtermColumns) + 4 }}" width="{{ $termGroupWidth }}%" style="width: {{ $termGroupWidth }}%">MIDTERM</th>
                        <th class="term-gap" rowspan="3" width="4.5%" style="width: 4.5%"></th>
                        <th class="final-band" colspan="{{ count($finalColumns) + 4 }}" width="{{ $termGroupWidth }}%" style="width: {{ $termGroupWidth }}%">FINALS</th>
                    </tr>
                    <tr class="weight-row">
                        <th class="midterm-band" colspan="{{ count($midtermColumns) }}" width="{{ $termContentWidth * .5 }}%" style="width: {{ $termContentWidth * .5 }}%">Score</th>
                        <th class="total-column" width="{{ $totalWidth }}%" style="width: {{ $totalWidth }}%">Total</th>
                        <th class="term-gap weight-gap" width="{{ $termColumnGapWidth }}%" style="width: {{ $termColumnGapWidth }}%"></th>
                        <th class="term-weight" width="{{ $percentWidth }}%" style="width: {{ $percentWidth }}%"></th>
                        <th class="term-weight" width="{{ $pointsWidth }}%" style="width: {{ $pointsWidth }}%">30%</th>
                        <th class="final-band" colspan="{{ count($finalColumns) }}" width="{{ $termContentWidth * .5 }}%" style="width: {{ $termContentWidth * .5 }}%">Score</th>
                        <th class="total-column final-total-column" width="{{ $totalWidth }}%" style="width: {{ $totalWidth }}%">Total</th>
                        <th class="term-gap weight-gap final-weight-gap" width="{{ $termColumnGapWidth }}%" style="width: {{ $termColumnGapWidth }}%"></th>
                        <th class="term-weight final-weight" width="{{ $percentWidth }}%" style="width: {{ $percentWidth }}%"></th>
                        <th class="term-weight final-weight" width="{{ $pointsWidth }}%" style="width: {{ $pointsWidth }}%">30%</th>
                    </tr>
                    <tr class="column-row">
                        <th class="student-heading" width="2%" style="width: 2%">No.</th>
                        <th class="student-heading" width="10%" style="width: 10%">Student No.</th>
                        <th class="student-heading" width="9%" style="width: 9%">Last Name</th>
                        <th class="student-heading" width="11%" style="width: 11%">First Name</th>
                        <th class="student-heading" width="3%" style="width: 3%">MI</th>
                        @foreach ($midtermColumns as $work)
                            <th class="midterm-column midterm-score-column" width="{{ $termScoreWidth }}%" style="width: {{ $termScoreWidth }}%">{{ $work?->max_score === null ? '' : $formatScore($work->max_score) }}</th>
                        @endforeach
                        <th class="total-column" width="{{ $totalWidth }}%" style="width: {{ $totalWidth }}%">{{ $formatScore($midtermMaxTotal) }}</th>
                        <th class="term-gap" width="{{ $termColumnGapWidth }}%" style="width: {{ $termColumnGapWidth }}%"></th>
                        <th class="midterm-column midterm-summary-column" width="{{ $percentWidth }}%" style="width: {{ $percentWidth }}%">Percent</th>
                        <th class="midterm-column midterm-summary-column" width="{{ $pointsWidth }}%" style="width: {{ $pointsWidth }}%">Points</th>
                        @foreach ($finalColumns as $work)
                            <th class="final-column final-score-column" width="{{ $finalScoreWidth }}%" style="width: {{ $finalScoreWidth }}%">{{ $work?->max_score === null ? '' : $formatScore($work->max_score) }}</th>
                        @endforeach
                        <th class="total-column" width="{{ $totalWidth }}%" style="width: {{ $totalWidth }}%">{{ $formatScore($finalMaxTotal) }}</th>
                        <th class="term-gap" width="{{ $termColumnGapWidth }}%" style="width: {{ $termColumnGapWidth }}%"></th>
                        <th class="final-column" width="{{ $percentWidth }}%" style="width: {{ $percentWidth }}%">Percent</th>
                        <th class="final-column" width="{{ $pointsWidth }}%" style="width: {{ $pointsWidth }}%">Points</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pageStudents as $rowIndex => $student)
                        @php
                            $rowNumber = ($pageIndex * 30) + $rowIndex;
                            $row = $writtenRows[$rowNumber] ?? [];
                            $studentScores = $student?->scores?->keyBy('assessment_id') ?? collect();
                        @endphp
                        <tr>
                            <td class="student-cell">{{ $row[0] ?? ($rowNumber + 1) }}</td>
                            <td class="student-cell">{{ $row[1] ?? '' }}</td>
                            <td class="student-cell student-name">{{ strtoupper($row[2] ?? '') }}</td>
                            <td class="student-cell">{{ strtoupper($row[3] ?? '') }}</td>
                            <td class="student-cell">{{ strtoupper($row[4] ?? '') }}</td>
                            @foreach ($midtermColumns as $work)
                                @php
                                    $workScore = $work === null ? null : $studentScores->get($work->id)?->score;
                                @endphp
                                <td>{{ $formatScore($workScore) }}</td>
                            @endforeach
                            <td class="total-cell">{{ $formatScore($row[6] ?? null) }}</td>
                            <td class="term-gap"></td>
                            <td>{{ is_string($row[7] ?? null) ? rtrim($row[7], '%') : ($row[7] ?? '') }}</td>
                            <td class="points-cell">{{ $formatPoints($row[8] ?? null) }}</td>
                            <td class="term-gap"></td>
                            @foreach ($finalColumns as $work)
                                @php
                                    $workScore = $work === null ? null : $studentScores->get($work->id)?->score;
                                @endphp
                                <td>{{ $formatScore($workScore) }}</td>
                            @endforeach
                            <td class="total-cell">{{ $formatScore($row[10] ?? null) }}</td>
                            <td class="term-gap"></td>
                            <td>{{ is_string($row[11] ?? null) ? rtrim($row[11], '%') : ($row[11] ?? '') }}</td>
                            <td class="points-cell">{{ $formatPoints($row[12] ?? null) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endforeach
@endsection
