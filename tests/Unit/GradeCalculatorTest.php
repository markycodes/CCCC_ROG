<?php

namespace Tests\Unit;

use App\Services\GradeCalculator;
use PHPUnit\Framework\TestCase;

class GradeCalculatorTest extends TestCase
{
    public function test_grade_equivalents_match_the_workbook_ranges_after_rounding(): void
    {
        $calculator = new GradeCalculator;

        $this->assertSame(['point' => 3.5, 'letter' => 'A-', 'passed' => true, 'remarks' => 'Passed'], $calculator->equivalent(91.5));
        $this->assertSame(['point' => 2.0, 'letter' => 'C-', 'passed' => true, 'remarks' => 'Passed'], $calculator->equivalent(74.5));
        $this->assertSame(['point' => 1.0, 'letter' => 'D', 'passed' => false, 'remarks' => 'Failed'], $calculator->equivalent(74.49));
    }

    public function test_workbook_term_remarks_and_final_ud_threshold_are_preserved(): void
    {
        $calculator = new GradeCalculator;

        $this->assertSame(
            ['point' => 1.0, 'letter' => 'D', 'passed' => false, 'remarks' => 'AD - LOA'],
            $calculator->equivalent(25)
        );
        $this->assertSame(
            ['point' => 'UD', 'letter' => 'UD', 'passed' => false, 'remarks' => 'UD'],
            $calculator->equivalent(25, 'final')
        );
        $this->assertSame(
            ['point' => 1.0, 'letter' => 'D', 'passed' => false, 'remarks' => 'Failed'],
            $calculator->equivalent(69.5, 'final')
        );
    }
}
