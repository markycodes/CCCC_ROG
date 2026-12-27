<?php

namespace Tests\Feature\Registrar;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_registrar_can_load_prospectus_courses_without_pe_pathfit_or_nstp(): void
    {
        $registrar = $this->createRegistrar();

        $this->actingAs($registrar)
            ->get(route('registrar.gwa.index', ['program' => 'BPA', 'year' => 0, 'semester' => 0]))
            ->assertOk()
            ->assertSee('<summary class="sidebar-group-label">Assessments</summary>', false)
            ->assertSee('class="nav-link active" href="'.route('registrar.gwa.index').'"', false)
            ->assertDontSee('class="nav-link active" href="'.route('registrar.checklist.index').'"', false)
            ->assertSee('Compute GWA')
            ->assertSee('PAC 1101')
            ->assertSee('Intro. to Public Administration')
            ->assertSee('UNITS')
            ->assertDontSee('PATHFit 1101')
            ->assertDontSee('NSTP 1101a')
            ->assertSee(route('registrar.gwa.store'), false)
            ->assertSee('css/student-checklist.css', false);

        $this->get(route('registrar.gwa.index', ['program' => 'BSCRIM', 'year' => 0, 'semester' => 0]))
            ->assertOk()
            ->assertDontSee('PE DEFTAC 1101')
            ->assertDontSee('NSTP 1101');
    }

    public function test_registrar_can_compute_units_weighted_gwa_from_entered_final_grades(): void
    {
        $registrar = $this->createRegistrar();

        $this->actingAs($registrar)
            ->post(route('registrar.gwa.store'), [
                'program' => 'BPA',
                'year' => 3,
                'semester' => 0,
                'grades' => ['91.74', '94.50', '95.25', '93.50', '92.75'],
            ])
            ->assertRedirect(route('registrar.gwa.index', ['program' => 'BPA', 'year' => 3, 'semester' => 0]))
            ->assertSessionHas('gwaResult.gwa', 93.55)
            ->assertSessionHas('gwaResult.total_units', 15)
            ->assertSessionHas('gwaResult.total_weighted_grade', 1403.22);
        $this->assertDatabaseCount('students', 0);

        $this->get(route('registrar.gwa.index', ['program' => 'BPA', 'year' => 3, 'semester' => 0]))
            ->assertOk()
            ->assertSee('93.55')
            ->assertSee('1,403.22 weighted grade')
            ->assertSee('275.22');
    }

    public function test_gwa_uses_prospectus_units_when_course_units_differ(): void
    {
        $registrar = $this->createRegistrar();

        $this->actingAs($registrar)
            ->post(route('registrar.gwa.store'), [
                'program' => 'BPA',
                'year' => 3,
                'semester' => 1,
                'grades' => ['90', '100'],
            ])
            ->assertRedirect(route('registrar.gwa.index', ['program' => 'BPA', 'year' => 3, 'semester' => 1]))
            ->assertSessionHas('gwaResult.gwa', 96.67)
            ->assertSessionHas('gwaResult.total_units', 9)
            ->assertSessionHas('gwaResult.total_weighted_grade', 870.0);
    }

    public function test_gwa_rejects_a_final_grade_outside_the_percentage_scale(): void
    {
        $registrar = $this->createRegistrar();

        $this->actingAs($registrar)
            ->from(route('registrar.gwa.index', ['program' => 'BPA', 'year' => 0, 'semester' => 0]))
            ->post(route('registrar.gwa.store'), [
                'program' => 'BPA',
                'year' => 0,
                'semester' => 0,
                'grades' => [101, 88, 85, 75, 74, 96],
            ])
            ->assertRedirect(route('registrar.gwa.index', ['program' => 'BPA', 'year' => 0, 'semester' => 0]))
            ->assertSessionHasErrors('grades.0');
    }

    public function test_gwa_rejects_a_grade_with_more_than_two_decimal_places(): void
    {
        $registrar = $this->createRegistrar();

        $this->actingAs($registrar)
            ->from(route('registrar.gwa.index', ['program' => 'BPA', 'year' => 3, 'semester' => 0]))
            ->post(route('registrar.gwa.store'), [
                'program' => 'BPA',
                'year' => 3,
                'semester' => 0,
                'grades' => ['91.741', '94.50', '95.25', '93.50', '92.75'],
            ])
            ->assertRedirect(route('registrar.gwa.index', ['program' => 'BPA', 'year' => 3, 'semester' => 0]))
            ->assertSessionHasErrors('grades.0');
    }

    public function test_gwa_requires_a_grade_for_every_eligible_course(): void
    {
        $registrar = $this->createRegistrar();

        $this->actingAs($registrar)
            ->from(route('registrar.gwa.index', ['program' => 'BPA', 'year' => 0, 'semester' => 0]))
            ->post(route('registrar.gwa.store'), [
                'program' => 'BPA',
                'year' => 0,
                'semester' => 0,
                'grades' => [95, 88, 85, 75, 74],
            ])
            ->assertRedirect(route('registrar.gwa.index', ['program' => 'BPA', 'year' => 0, 'semester' => 0]))
            ->assertSessionHasErrors('grades.5');
    }

    public function test_only_registrars_can_open_or_submit_the_gwa_page(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);

        $this->actingAs($teacher)
            ->get(route('registrar.gwa.index'))
            ->assertForbidden();

        $this->post(route('registrar.gwa.store'), [])
            ->assertForbidden();

        $this->actingAs($this->createRegistrar())
            ->get(route('registrar.checklist.index'))
            ->assertOk()
            ->assertSee('Compute GWA');
    }

    private function createRegistrar(): User
    {
        return User::factory()->create(['role' => User::ROLE_REGISTRAR]);
    }
}
