<form method="POST" action="{{ route('admin.teachers.store') }}" class="admin-create-form">
    @csrf
    <section class="panel admin-form-section">
        <div class="admin-form-heading"><span class="admin-step">01</span><div><strong>Account details</strong><small>Administrators manage account creation and role assignment.</small></div></div>
        <div class="admin-form-grid">
            <label><span>Account role</span>
                <select class="select-input" name="role" data-account-role required>
                    <option value="teacher" @selected(old('role', 'teacher') === 'teacher')>Teacher</option>
                    <option value="program_head" @selected(old('role') === 'program_head')>Program head</option>
                    <option value="registrar" @selected(old('role') === 'registrar')>Registrar</option>
                </select>
            </label>
            <label><span>Full name</span><input class="text-input" name="name" value="{{ old('name') }}" placeholder="e.g. Alex Santos" autocomplete="name" required></label>
            <label><span>Email address</span><input class="text-input" name="email" type="email" value="{{ old('email') }}" placeholder="name@school.edu" autocomplete="email" required></label>
            <label><span>Temporary password</span><input class="text-input" name="password" type="password" minlength="12" autocomplete="new-password" placeholder="At least 12 characters" required></label>
            <label><span>Confirm password</span><input class="text-input" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" placeholder="Enter the password again" required></label>
        </div>
    </section>
    <div data-teacher-account-fields @if (old('role', 'teacher') !== 'teacher') hidden @endif>
        <section class="panel admin-form-section">
            <div class="admin-form-heading"><span class="admin-step">02</span><div><strong>Program head assignment</strong><small>Optional. The selected program head can monitor this teacher’s records read-only.</small></div></div>
            <div class="admin-form-grid">
                <label><span>Program head</span>
                    <select class="select-input" name="program_head_id">
                        <option value="">No program head assigned</option>
                        @foreach ($programHeads as $programHead)
                            <option value="{{ $programHead->id }}" @selected(old('program_head_id') == $programHead->id)>{{ $programHead->name }} · {{ $programHead->email }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
        </section>
        <section class="panel admin-form-section">
            <div class="admin-form-heading"><span class="admin-step">03</span><div><strong>Course workspace</strong><small>Assign existing class data or enter details for a new class.</small></div></div>
            @if ($unassignedCourses->isNotEmpty())
                <div class="existing-course-callout">
                    <label class="existing-course-label" for="existing-course">ASSIGN IMPORTED COURSE</label>
                    <select class="select-input" name="existing_course_id" id="existing-course">
                        <option value="">Create a new course</option>
                        @foreach ($unassignedCourses as $course)
                            <option value="{{ $course->id }}" @selected(old('existing_course_id') == $course->id)>{{ $course->course_code }} · {{ $course->section }} · {{ $course->course_title }}</option>
                        @endforeach
                    </select>
                    <small>Choosing an imported course attaches its existing students and grades to this teacher.</small>
                </div>
            @endif
            <div class="admin-form-grid course-fields" data-course-fields>
                <label><span>Semester</span><input class="text-input" name="semester" value="{{ old('semester', '1st Semester') }}" placeholder="1st Semester"></label>
                <label><span>Academic year</span><input class="text-input" name="academic_year" value="{{ old('academic_year', '2026-2027') }}" placeholder="2026-2027"></label>
                <label><span>Course code</span><input class="text-input" name="course_code" value="{{ old('course_code') }}" placeholder="e.g. GED 1009"></label>
                <label><span>Course title</span><input class="text-input" name="course_title" value="{{ old('course_title') }}" placeholder="Course title"></label>
                <label><span>Section</span><input class="text-input" name="section" value="{{ old('section') }}" placeholder="e.g. SECTION A"></label>
                <label><span>Schedule</span><input class="text-input" name="schedule" value="{{ old('schedule') }}" placeholder="e.g. MWF · 9:00–10:00 AM"></label>
                <label><span>Credits</span><input class="text-input" name="credits" type="number" min="1" max="12" value="{{ old('credits', 3) }}"></label>
                <label><span>Room</span><input class="text-input" name="room" value="{{ old('room') }}" placeholder="Room"></label>
                <label><span>Department</span><input class="text-input" name="department" value="{{ old('department') }}" placeholder="Department"></label>
            </div>
        </section>
    </div>
    <div class="admin-form-actions"><span>Program heads and registrars can view records only.</span><button class="button button-primary" type="submit">Create account <span>→</span></button></div>
</form>
