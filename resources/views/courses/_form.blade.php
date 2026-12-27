@php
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
@endphp

<form method="POST" action="{{ $action }}" class="admin-create-form">
    @csrf
    @if ($editing)
        @method('PATCH')
    @endif
    <section class="panel admin-form-section">
        @if (!empty($showProgramHeads))
            <div class="admin-form-heading"><span class="admin-step">01</span><div><strong>Program head</strong><small>Choose who can monitor this teacher’s course records.</small></div></div>
            <div class="admin-form-grid">
                <label><span>Program head</span>
                    <select class="select-input" name="program_head_id">
                        <option value="">No program head assigned</option>
                        @foreach ($programHeads as $programHead)
                            <option value="{{ $programHead->id }}" @selected($teacher->program_head_id === $programHead->id)>{{ $programHead->name }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
        @endif
        @if (!empty($showAvailableCourses))
            <div class="admin-form-heading"><span class="admin-step">02</span><div><strong>Available course</strong><small>Choose an official course from the college curricula.</small></div></div>
            <div class="admin-form-grid">
                <label><span>Course</span>
                    <select class="select-input" name="available_course_code" data-available-course required>
                        <option value="">Select an available course</option>
                        @foreach ($availableCourses as $availableCourse)
                            <option value="{{ $availableCourse['code'] }}" data-course-title="{{ $availableCourse['title'] }}" data-course-credits="{{ $availableCourse['credits'] }}">
                                {{ $availableCourse['code'] }} - {{ $availableCourse['title'] }}
                            </option>
                        @endforeach
                    </select>
                </label>
            </div>
        @endif
        <div class="admin-form-heading"><span class="admin-step">01</span><div><strong>class details</strong><small>These details and records belong to this class only.</small></div></div>
        <div class="admin-form-grid">
            <label><span>Semester</span><input class="text-input" name="semester" value="{{ old('semester', $course?->semester) }}" placeholder="1st Semester" required></label>
            <label><span>Academic year</span><input class="text-input" name="academic_year" value="{{ old('academic_year', $course?->academic_year) }}" placeholder="2026-2027" required></label>
            <label><span>Class code</span><input class="text-input" name="course_code" value="{{ old('course_code', $course?->course_code) }}" placeholder="e.g. ENTREP 102" @readonly(!empty($showAvailableCourses)) required></label>
            <label><span>Subject title</span><input class="text-input" name="course_title" value="{{ old('course_title', $course?->course_title) }}" placeholder="Class title" @readonly(!empty($showAvailableCourses)) required></label>
            <label><span>Section</span><input class="text-input" name="section" value="{{ old('section', $course?->section) }}" placeholder="e.g. SECTION A" required></label>
            <label><span>Day</span><input class="text-input" name="schedule_day" value="{{ old('schedule_day', strtoupper(trim($scheduleParts[0]))) }}" placeholder="e.g. MTH"></label>
            <label><span>Time</span><input class="text-input" name="schedule_time" value="{{ old('schedule_time', strtoupper($scheduleTime)) }}" placeholder="e.g. 7:00-8:30 AM"></label>
            <label><span>Credits</span><input class="text-input" name="credits" type="number" min="1" max="12" value="{{ old('credits', $course?->credits ?? 3) }}" @readonly(!empty($showAvailableCourses)) required></label>
            <label><span>Room</span><input class="text-input" name="room" value="{{ old('room', $course?->room) }}" placeholder="Room"></label>
            <label><span>Department</span><input class="text-input" name="department" value="{{ old('department', $course?->department) }}" placeholder="Department"></label>
            <label><span>Passing threshold (%)</span><input class="text-input" name="passing_threshold" type="number" min="0" max="100" step="0.01" value="{{ old('passing_threshold', $course?->passing_threshold ?? 75) }}" required></label>
        </div>
    </section>
    <div class="admin-form-actions"><span>Student, assessment, score, and attendance data stays attached to this class.</span><button class="button button-primary" type="submit">{{ $editing ? 'Save class' : 'Create class' }} <span>→</span></button></div>
</form>
