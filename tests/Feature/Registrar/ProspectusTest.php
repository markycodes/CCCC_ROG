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
            ->assertSee('Student course');

        $this->actingAs($teacher)
            ->get(route('registrar.checklist.index'))
            ->assertForbidden();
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
