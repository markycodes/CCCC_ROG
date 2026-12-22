<?php

namespace Tests\Feature\Registrar;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProspectusTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_checklist_is_only_available_to_the_registrar(): void
    {
        $registrar = User::factory()->create(['role' => User::ROLE_REGISTRAR]);
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);

        $this->actingAs($registrar)
            ->get(route('registrar.checklist.index'))
            ->assertOk()
            ->assertSee('id="sidebar"', false)
            ->assertSee('data-toggle-sidebar', false)
            ->assertSee(route('oversight.dashboard'), false)
            ->assertSee(route('activity.index'), false)
            ->assertSee('class="nav-link active"', false)
            ->assertSee('internal-portal registrar-portal')
            ->assertSee('class="records-layout"', false)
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
