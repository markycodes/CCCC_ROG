<form method="POST" action="{{ $action }}" class="admin-create-form">
    @csrf
    @if ($editing)
        @method('PATCH')
    @endif
    <section class="panel admin-form-section">
        <div class="admin-form-heading"><span class="admin-step">01</span><div><strong>Course details</strong><small>These details and records belong to this class only.</small></div></div>
        <div class="admin-form-grid">
            <label><span>Semester</span><input class="text-input" name="semester" value="{{ old('semester', $course?->semester) }}" placeholder="1st Semester" required></label>
            <label><span>Academic year</span><input class="text-input" name="academic_year" value="{{ old('academic_year', $course?->academic_year) }}" placeholder="2026-2027" required></label>
            <label><span>Course code</span><input class="text-input" name="course_code" value="{{ old('course_code', $course?->course_code) }}" placeholder="e.g. ENTREP 102" required></label>
            <label><span>Course title</span><input class="text-input" name="course_title" value="{{ old('course_title', $course?->course_title) }}" placeholder="Course title" required></label>
            <label><span>Section</span><input class="text-input" name="section" value="{{ old('section', $course?->section) }}" placeholder="e.g. SECTION A" required></label>
            <label><span>Schedule</span><input class="text-input" name="schedule" value="{{ old('schedule', $course?->schedule) }}" placeholder="e.g. MWF · 9:00–10:00 AM"></label>
            <label><span>Credits</span><input class="text-input" name="credits" type="number" min="1" max="12" value="{{ old('credits', $course?->credits ?? 3) }}" required></label>
            <label><span>Room</span><input class="text-input" name="room" value="{{ old('room', $course?->room) }}" placeholder="Room"></label>
            <label><span>Department</span><input class="text-input" name="department" value="{{ old('department', $course?->department) }}" placeholder="Department"></label>
        </div>
    </section>
    <div class="admin-form-actions"><span>Student, assessment, score, and attendance data stays attached to this course.</span><button class="button button-primary" type="submit">{{ $editing ? 'Save course' : 'Create course' }} <span>→</span></button></div>
</form>
