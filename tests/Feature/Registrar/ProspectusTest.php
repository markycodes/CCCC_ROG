<?php

namespace Tests\Feature\Registrar;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProspectusTest extends TestCase
{
    use RefreshDatabase;

    public function test_registrar_can_search_all_students_for_assignment(): void
    {
        $registrar = User::factory()->create(['role' => User::ROLE_REGISTRAR]);
        $course = Course::factory()->create();
        $course->students()->create([
            'student_number' => 'SEARCH-100',
            'program' => 'BPA',
            'last_name' => 'Rivera',
            'first_name' => 'Alex',
        ]);

        $this->actingAs($registrar)
            ->getJson(route('registrar.checklist.students.search', ['q' => 'Alex']))
            ->assertOk()
            ->assertJsonFragment(['label' => 'Alex Rivera - SEARCH-100']);
    }

    public function test_registrar_can_create_a_teacher_course_section_with_schedule_and_program_head(): void
    {
        $registrar = User::factory()->create(['role' => User::ROLE_REGISTRAR]);
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $programHead = User::factory()->create(['role' => User::ROLE_PROGRAM_HEAD]);

        $this->actingAs($registrar)
            ->post(route('oversight.teachers.sections.store', $teacher), [
                'program_head_id' => $programHead->id,
                'available_course_code' => 'GED 1009',
                'semester' => '1st Semester',
                'academic_year' => '2026-2027',
                'course_code' => 'GED 1009',
                'course_title' => 'Life and Works',
                'section' => 'SECTION C',
                'schedule_day' => 'MWF',
                'schedule_time' => '9:00-10:00 AM',
                'credits' => 3,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('courses', [
            'teacher_id' => $teacher->id,
            'course_code' => 'GED 1009',
            'section' => 'SECTION C',
            'schedule' => 'MWF · 9:00-10:00 AM',
        ]);
        $this->assertSame($programHead->id, $teacher->fresh()->program_head_id);
    }

    public function test_taken_course_is_excluded_from_the_teacher_section_dropdown(): void
    {
        $registrar = User::factory()->create(['role' => User::ROLE_REGISTRAR]);
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $teacher->courses()->create([
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => 'GED 1009',
            'course_title' => 'The Life and Works of Rizal',
            'section' => 'SECTION A',
            'credits' => 3,
        ]);

        $this->actingAs($registrar)
            ->get(route('oversight.teachers.show', $teacher))
            ->assertOk()
            ->assertDontSee('value="GED 1009"', false);
    }

    public function test_registrar_can_create_a_course_section_and_assign_it_to_a_teacher(): void
    {
        $registrar = User::factory()->create(['role' => User::ROLE_REGISTRAR]);
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $sourceCourse = Course::factory()->create(['course_code' => 'SOURCE 001']);
        $student = $sourceCourse->students()->create([
            'student_number' => 'SECTION-001',
            'program' => 'BSENTREP',
            'last_name' => 'Santos',
            'first_name' => 'Alex',
        ]);

        $this->actingAs($registrar)
            ->post(route('oversight.teachers.sections.store', $teacher), [
                'semester' => '1st Semester',
                'academic_year' => '2026-2027',
                'course_code' => 'ENTREP 101',
                'course_title' => 'Entrepreneurship',
                'section' => 'SECTION B',
                'credits' => 3,
            ])
            ->assertRedirect();

        $sectionCourse = Course::query()
            ->where('course_code', 'ENTREP 101')
            ->where('section', 'SECTION B')
            ->first();

        $this->assertNotNull($sectionCourse);
        $this->assertSame($teacher->id, $sectionCourse->teacher_id);
        $this->actingAs($registrar)
            ->post(route('registrar.checklist.assign'), [
                'student_id' => $student->id,
                'course_id' => $sectionCourse->id,
            ])
            ->assertRedirect();
        $this->assertDatabaseHas('students', [
            'student_number' => $student->student_number,
            'course_id' => $sourceCourse->id,
        ]);
        $this->assertDatabaseHas('students', [
            'student_number' => $student->student_number,
            'course_id' => $sectionCourse->id,
        ]);
    }

    public function test_registrar_can_assign_a_student_to_another_teacher_without_removing_existing_course(): void
    {
        $registrar = User::factory()->create(['role' => User::ROLE_REGISTRAR]);
        $firstTeacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $secondTeacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $firstCourse = Course::factory()->create([
            'teacher_id' => $firstTeacher->id,
            'course_code' => 'CLASS-101',
        ]);
        $secondCourse = Course::factory()->create([
            'teacher_id' => $secondTeacher->id,
            'course_code' => 'CLASS-202',
        ]);
        $student = $firstCourse->students()->create([
            'student_number' => 'ASSIGN-001',
            'program' => 'BPA',
            'last_name' => 'Rivera',
            'first_name' => 'Taylor',
        ]);

        $this->actingAs($registrar)
            ->post(route('registrar.checklist.assign'), [
                'student_id' => $student->id,
                'course_id' => $secondCourse->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'course_id' => $firstCourse->id,
        ]);
        $this->assertDatabaseHas('students', [
            'student_number' => $student->student_number,
            'course_id' => $secondCourse->id,
            'program' => 'BPA',
        ]);
        $this->assertDatabaseCount('students', 2);
    }

    public function test_registrar_cannot_assign_a_student_to_a_subject_they_already_have(): void
    {
        $registrar = User::factory()->create(['role' => User::ROLE_REGISTRAR]);
        $firstTeacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $secondTeacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $firstCourse = Course::factory()->create([
            'teacher_id' => $firstTeacher->id,
            'course_code' => 'BIO 101',
        ]);
        $secondCourse = Course::factory()->create([
            'teacher_id' => $secondTeacher->id,
            'course_code' => 'bio101',
        ]);
        $student = $firstCourse->students()->create([
            'student_number' => 'DUPLICATE-SUBJECT-001',
            'program' => 'BPA',
            'last_name' => 'Rivera',
            'first_name' => 'Taylor',
        ]);

        $this->actingAs($registrar)
            ->from(route('registrar.checklist.show', $student))
            ->post(route('registrar.checklist.assign'), [
                'student_id' => $student->id,
                'course_id' => $secondCourse->id,
            ])
            ->assertRedirect(route('registrar.checklist.show', $student))
            ->assertSessionHasErrors([
                'course_id' => 'This student is already enrolled in this subject (bio101).',
            ]);

        $this->assertDatabaseCount('students', 1);
        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'course_id' => $firstCourse->id,
        ]);
    }

    public function test_student_search_returns_one_student_with_all_assigned_subjects(): void
    {
        $registrar = User::factory()->create(['role' => User::ROLE_REGISTRAR]);
        $firstTeacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $secondTeacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $firstCourse = Course::factory()->create([
            'teacher_id' => $firstTeacher->id,
            'course_code' => 'BIO 101',
            'section' => 'SECTION A',
        ]);
        $secondCourse = Course::factory()->create([
            'teacher_id' => $secondTeacher->id,
            'course_code' => 'ENG 101',
            'section' => 'SECTION B',
        ]);
        $studentDetails = [
            'student_number' => 'MULTI-COURSE-001',
            'program' => 'BPA',
            'last_name' => 'Rivera',
            'first_name' => 'Taylor',
        ];
        $firstCourse->students()->create($studentDetails);
        $secondCourse->students()->create($studentDetails);

        $this->actingAs($registrar)
            ->getJson(route('registrar.checklist.students.search', ['q' => 'MULTI-COURSE-001']))
            ->assertOk()
            ->assertJsonCount(1, 'students')
            ->assertJsonFragment(['course_code' => 'BIO 101'])
            ->assertJsonFragment(['course_code' => 'ENG 101']);
    }

    public function test_student_checklist_marks_existing_subjects_as_unavailable(): void
    {
        $registrar = User::factory()->create(['role' => User::ROLE_REGISTRAR]);
        $firstTeacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $secondTeacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $firstCourse = Course::factory()->create([
            'teacher_id' => $firstTeacher->id,
            'course_code' => 'BIO 101',
            'section' => 'SECTION A',
        ]);
        $secondCourse = Course::factory()->create([
            'teacher_id' => $secondTeacher->id,
            'course_code' => 'BIO101',
            'section' => 'SECTION B',
        ]);
        $student = $firstCourse->students()->create([
            'student_number' => 'DISABLED-SUBJECT-001',
            'program' => 'BPA',
            'last_name' => 'Rivera',
            'first_name' => 'Taylor',
        ]);

        $this->actingAs($registrar)
            ->get(route('registrar.checklist.show', $student))
            ->assertOk()
            ->assertSee('Already assigned:', false)
            ->assertSee('BIO 101 · SECTION A', false)
            ->assertSee('BIO101 -', false)
            ->assertSee('Already assigned', false)
            ->assertSee('disabled', false);
    }

    public function test_student_becomes_ready_for_enrollment_after_all_latest_term_grades_are_submitted(): void
    {
        $registrar = User::factory()->create(['role' => User::ROLE_REGISTRAR]);
        $firstTeacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $secondTeacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $nextTeacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $firstCourse = Course::factory()->create([
            'teacher_id' => $firstTeacher->id,
            'course_code' => 'BIO 101',
            'academic_year' => '2025-2026',
            'semester' => '1st Semester',
        ]);
        $secondCourse = Course::factory()->create([
            'teacher_id' => $secondTeacher->id,
            'course_code' => 'ENG 101',
            'academic_year' => '2025-2026',
            'semester' => '1st Semester',
        ]);
        $studentDetails = [
            'student_number' => 'READY-ENROLLMENT-001',
            'program' => 'BPA',
            'last_name' => 'Rivera',
            'first_name' => 'Taylor',
        ];
        $student = $firstCourse->students()->create($studentDetails);
        $secondCourse->students()->create($studentDetails);
        $assessment = $firstCourse->assessments()->create([
            'term' => 'midterm',
            'category' => 'written',
            'title' => 'Midterm exam',
            'max_score' => 100,
            'position' => 1,
        ]);
        $student->scores()->create([
            'assessment_id' => $assessment->id,
            'score' => 95,
        ]);
        $firstCourse->forceFill(['grades_submitted_at' => now()])->save();

        $this->actingAs($registrar)
            ->get(route('registrar.checklist.index'))
            ->assertOk()
            ->assertViewHas('enrollmentStatuses', [
                $student->student_number => 'enrolled',
            ])
            ->assertDontSee('For Enrollment');

        $secondCourse->forceFill(['grades_submitted_at' => now()])->save();

        $this->get(route('registrar.checklist.index'))
            ->assertOk()
            ->assertViewHas('enrollmentStatuses', [
                $student->student_number => 'for_enrollment',
            ])
            ->assertSee('For Enrollment');

        $nextCourse = Course::factory()->create([
            'teacher_id' => $nextTeacher->id,
            'course_code' => 'HIST 101',
            'academic_year' => '2025-2026',
            'semester' => '2nd Semester',
        ]);

        $this->post(route('registrar.checklist.assign'), [
            'student_id' => $student->id,
            'course_id' => $nextCourse->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'course_id' => $firstCourse->id,
        ]);
        $this->assertDatabaseHas('students', [
            'student_number' => $student->student_number,
            'course_id' => $nextCourse->id,
        ]);
        $this->assertDatabaseHas('student_scores', [
            'student_id' => $student->id,
            'assessment_id' => $assessment->id,
            'score' => 95,
        ]);

        $this->get(route('registrar.checklist.index'))
            ->assertOk()
            ->assertViewHas('enrollmentStatuses', [
                $student->student_number => 'enrolled',
            ])
            ->assertDontSee('For Enrollment');
    }

    public function test_student_checklist_is_only_available_to_the_registrar(): void
    {
        $registrar = User::factory()->create(['role' => User::ROLE_REGISTRAR]);
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);

        $this->actingAs($registrar)
            ->get(route('registrar.checklist.index'))
            ->assertOk()
            ->assertSee('id="sidebar"', false)
            ->assertSee('data-toggle-sidebar', false)
            ->assertSee('class="search-form topbar-quick-search-form"', false)
            ->assertSee('action="'.route('registrar.checklist.index').'"', false)
            ->assertSee('data-notification-toggle', false)
            ->assertSee('data-profile-menu-toggle', false)
            ->assertSee('<details class="sidebar-group" open>', false)
            ->assertSee('<summary class="sidebar-group-label">Assessments</summary>', false)
            ->assertSee('<summary class="sidebar-group-label">Tools</summary>', false)
            ->assertSee(route('oversight.dashboard'), false)
            ->assertSee(route('activity.index'), false)
            ->assertSee('class="nav-link active"', false)
            ->assertSee('internal-portal registrar-portal')
            ->assertSee('class="records-layout"', false)
            ->assertSee('id="manta-assistant-sheet"', false)
            ->assertSee('data-manta-form', false)
            ->assertSee('Student records');

        $this->actingAs($teacher)
            ->get(route('registrar.checklist.index'))
            ->assertForbidden();
    }

    public function test_student_records_can_be_filtered_by_search_program_and_school_year(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $registrar = User::factory()->create(['role' => User::ROLE_REGISTRAR]);
        $programs = array_keys(config('prospectus.templates'));

        $this->assertGreaterThanOrEqual(2, count($programs));

        [$firstProgram, $secondProgram] = array_slice($programs, 0, 2);

        $firstCourse = Course::factory()->create([
            'teacher_id' => $teacher->id,
            'academic_year' => '2025-2026',
        ]);
        $firstCourse->students()->create([
            'student_number' => 'REG-FILTER-01',
            'program' => $firstProgram,
            'last_name' => 'Rivera',
            'first_name' => 'Taylor',
        ]);

        $secondCourse = Course::factory()->create([
            'teacher_id' => $teacher->id,
            'academic_year' => '2026-2027',
        ]);
        $secondCourse->students()->create([
            'student_number' => 'REG-FILTER-02',
            'program' => $firstProgram,
            'last_name' => 'Rivera',
            'first_name' => 'Morgan',
        ]);

        $thirdCourse = Course::factory()->create([
            'teacher_id' => $teacher->id,
            'academic_year' => '2025-2026',
        ]);
        $thirdCourse->students()->create([
            'student_number' => 'REG-FILTER-03',
            'program' => $secondProgram,
            'last_name' => 'Santos',
            'first_name' => 'Alex',
        ]);

        $this->actingAs($registrar)
            ->get(route('registrar.checklist.index', ['q' => 'REG-FILTER-01']))
            ->assertOk()
            ->assertSee('REG-FILTER-01')
            ->assertDontSee('REG-FILTER-02')
            ->assertDontSee('REG-FILTER-03');

        $this->get(route('registrar.checklist.index', ['program' => $firstProgram]))
            ->assertOk()
            ->assertSee('REG-FILTER-01')
            ->assertSee('REG-FILTER-02')
            ->assertDontSee('REG-FILTER-03');

        $this->get(route('registrar.checklist.index', ['school_year' => '2025-2026']))
            ->assertOk()
            ->assertSee('REG-FILTER-01')
            ->assertDontSee('REG-FILTER-02')
            ->assertSee('REG-FILTER-03');
    }

    public function test_prospectus_displays_course_grade_only_after_submission(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $registrar = User::factory()->create(['role' => User::ROLE_REGISTRAR]);
        $course = Course::factory()->create([
            'teacher_id' => $teacher->id,
            'course_code' => 'PAC 1101',
            'grades_submitted_at' => null,
        ]);
        $student = $course->students()->create([
            'student_number' => 'REG-0001',
            'program' => 'BPA',
            'last_name' => 'Rivera',
            'first_name' => 'Taylor',
        ]);
        $otherStudent = $course->students()->create([
            'student_number' => 'REG-0002',
            'program' => 'BPA',
            'last_name' => 'Santos',
            'first_name' => 'Morgan',
        ]);

        $this->actingAs($registrar)
            ->get(route('registrar.checklist.index'))
            ->assertOk()
            ->assertSee('REG-0001')
            ->assertSee('Bachelor of Public Administration (BPA)');

        $this->get(route('registrar.checklist.show', $student))
            ->assertOk()
            ->assertSee('class="student-detail-layout"', false)
            ->assertSee('id="year-tabs"', false)
            ->assertSee('class="student-switcher"', false)
            ->assertSee('id="student-switcher-search"', false)
            ->assertSee($otherStudent->student_number)
            ->assertSee(route('registrar.checklist.show', $otherStudent), false)
            ->assertSee('Progress for REG-0001.')
            ->assertSee('id="overall-percent" class="stat-value"><span id="overall-number">0</span><span class="stat-percent-suffix">%</span></strong>', false)
            ->assertSee('class="stat-indicator" aria-hidden="true">✓</span>', false)
            ->assertSee('class="stat-indicator" aria-hidden="true">U</span>', false)
            ->assertSee(asset('css/claude-amber.css').'?v='.md5_file(public_path('css/claude-amber.css')), false)
            ->assertSee(asset('js/student-checklist.js').'?v='.md5_file(public_path('js/student-checklist.js')), false)
            ->assertSee('id="prospectus-preview-dialog"', false)
            ->assertSee('id="prospectus-preview-frame"', false)
            ->assertSee('data-prospectus-preview', false)
            ->assertSee('data-prospectus-url="'.route('registrar.prospectus.preview', $student).'"', false)
            ->assertDontSee('<a class="student-record-action"', false)
            ->assertSee('Read-only Registrar view')
            ->assertSee('Course record: PAC 1101')
            ->assertDontSee('Enter a whole-number grade')
            ->assertDontSee('percentage_score', false);

        $pdfResponse = $this->get(route('registrar.prospectus.preview', $student));

        $pdfResponse->assertOk();
        $this->assertSame('application/pdf', $pdfResponse->headers->get('Content-Type'));
        $this->assertTrue(str_starts_with($pdfResponse->headers->get('Content-Disposition', ''), 'inline;'));
        $this->assertSame('%PDF', substr($pdfResponse->getContent(), 0, 4));

        $course->forceFill(['grades_submitted_at' => now()])->save();

        $this->get(route('registrar.checklist.show', $student))
            ->assertOk()
            ->assertSee('percentage_score', false)
            ->assertSee('PAC 1101');

        $pdfResponse = $this->get(route('registrar.prospectus.preview', $student));

        $pdfResponse->assertOk();
        $this->assertSame('application/pdf', $pdfResponse->headers->get('Content-Type'));
        $this->assertSame('%PDF', substr($pdfResponse->getContent(), 0, 4));

        $this->actingAs($teacher)
            ->get(route('registrar.checklist.show', $student))
            ->assertForbidden();
    }

    public function test_each_configured_program_has_a_renderable_prospectus_template(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $registrar = User::factory()->create(['role' => User::ROLE_REGISTRAR]);

        foreach (array_keys(config('prospectus.templates')) as $index => $program) {
            $course = Course::factory()->create(['teacher_id' => $teacher->id]);
            $student = $course->students()->create([
                'student_number' => 'REG-TEMPLATE-'.$index,
                'program' => $program,
                'last_name' => 'Template',
                'first_name' => 'Student',
            ]);

            $pdfResponse = $this->actingAs($registrar)
                ->get(route('registrar.prospectus.preview', $student));

            $pdfResponse->assertOk();
            $this->assertSame('application/pdf', $pdfResponse->headers->get('Content-Type'));
            $this->assertSame('%PDF', substr($pdfResponse->getContent(), 0, 4));
        }
    }
}
