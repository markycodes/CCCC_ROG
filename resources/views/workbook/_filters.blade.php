<form method="GET" action="{{ $filterAction }}" class="panel workbook-course-filter">
    <label for="workbook-year"><span>ACADEMIC YEAR</span>
        <select class="select-input" id="workbook-year" name="year">
            <option value="all" @selected($academicYear === null)>All academic years</option>
            @foreach ($academicYears as $year)
                <option value="{{ $year }}" @selected($academicYear === $year)>{{ $year }}</option>
            @endforeach
        </select>
    </label>
    <label for="workbook-course"><span>{{ $isAdmin || $isOversight ? 'TEACHER COURSE' : 'WORKBOOK COURSE' }}</span>
        <select class="select-input" id="workbook-course" name="course">
            @forelse ($courses as $option)
                <option value="{{ $option->id }}" @selected($course?->id === $option->id)>
                    {{ $option->course_code }} · {{ $option->section }} · {{ $option->academic_year }}
                    @if ($isAdmin || $isOversight)
                        — {{ $option->teacher?->name ?? 'Unassigned' }}
                    @endif
                </option>
            @empty
                <option value="">No course workspaces available</option>
            @endforelse
        </select>
    </label>
    <label for="workbook-date-from"><span>FROM DATE</span>
        <input class="text-input" id="workbook-date-from" name="date_from" type="date" value="{{ $dateFrom }}">
    </label>
    <label for="workbook-date-to"><span>TO DATE</span>
        <input class="text-input" id="workbook-date-to" name="date_to" type="date" value="{{ $dateTo }}">
    </label>
    <div class="table-actions">
        <button class="button button-primary" type="submit">Apply filters</button>
        <a class="button button-light" href="{{ $clearFilterUrl }}">Clear</a>
    </div>
</form>
<p class="muted -mt-2 mb-4 px-1 text-xs">
    Academic year and course select the dataset. Date filters use assessment saved dates and attendance session dates; grade calculations are recomputed from matching assessments.
</p>
