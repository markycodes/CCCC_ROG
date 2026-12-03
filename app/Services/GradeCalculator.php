<?php

namespace App\Services;

use App\Models\Assessment;
use App\Models\Student;
use Illuminate\Support\Collection;

class GradeCalculator
{
    private const WEIGHTS = [
        'midterm' => [
            'written' => 0.30,
            'performance' => 0.30,
            'major' => 0.40,
        ],
        'final' => [
            'written' => 0.30,
            'performance' => 0.30,
            'major' => 0.15,
            'final_output' => 0.25,
        ],
    ];

    public static function weightsFor(string $term): array
    {
        return self::WEIGHTS[$term];
    }

    public function term(Student $student, string $term): array
    {
        $weights = self::weightsFor($term);
        $scoresByAssessment = $student->scores->keyBy('assessment_id');
        $definitions = $student->course->assessments;

        $categories = [];
        $grade = 0.0;

        foreach ($weights as $category => $weight) {
            $categoryAssessments = $definitions
                ->where('term', $term)
                ->where('category', $category);
            $maximum = $categoryAssessments->sum('max_score');
            $earned = $categoryAssessments->sum(
                fn (Assessment $assessment): float => $scoresByAssessment->get($assessment->id)?->score ?? 0.0
            );
            $percentage = $maximum > 0 ? 50 + (($earned / $maximum) * 50) : 50.0;
            $weightedPoints = $percentage * $weight;
            $grade += $weightedPoints;

            $categories[$category] = [
                'score' => $earned,
                'maximum' => $maximum,
                'percentage' => $percentage,
                'weight' => $weight,
                'weighted_points' => $weightedPoints,
            ];
        }

        return [
            'grade' => $grade,
            'rounded_grade' => (int) round($grade, 0, PHP_ROUND_HALF_UP),
            'categories' => $categories,
        ];
    }

    public function finalResult(Student $student): array
    {
        $midterm = $this->term($student, 'midterm');
        $preFinal = $this->term($student, 'final');
        $grade = ($preFinal['grade'] * 0.60) + ($midterm['grade'] * 0.40);
        $equivalent = $this->equivalent($grade, 'final');

        return [
            'midterm' => $midterm,
            'pre_final' => $preFinal,
            'final_grade' => $grade,
            'rounded_grade' => (int) round($grade, 0, PHP_ROUND_HALF_UP),
            'point' => $equivalent['point'],
            'letter' => $equivalent['letter'],
            'remarks' => $equivalent['remarks'],
        ];
    }

    public function equivalent(float $grade, string $term = 'midterm'): array
    {
        if ($term === 'final' && $grade < 69.5) {
            return ['point' => 'UD', 'letter' => 'UD', 'passed' => false, 'remarks' => 'UD'];
        }

        $rounded = (int) round($grade, 0, PHP_ROUND_HALF_UP);

        foreach ([
            [98, 100, 4.00, 'A+'],
            [95, 97, 3.75, 'A'],
            [92, 94, 3.50, 'A-'],
            [89, 91, 3.25, 'B+'],
            [86, 88, 3.00, 'B'],
            [83, 85, 2.75, 'B-'],
            [79, 82, 2.50, 'C+'],
            [76, 78, 2.25, 'C'],
            [75, 75, 2.00, 'C-'],
        ] as [$minimum, $maximum, $point, $letter]) {
            if ($rounded >= $minimum && $rounded <= $maximum) {
                return ['point' => $point, 'letter' => $letter, 'passed' => true, 'remarks' => 'Passed'];
            }
        }

        $remarks = $term === 'midterm' && $grade <= 25 ? 'AD - LOA' : 'Failed';

        return ['point' => 1.00, 'letter' => 'D', 'passed' => false, 'remarks' => $remarks];
    }

    public function enteredScoreCount(Collection $students): int
    {
        return $students->sum(
            fn (Student $student): int => $student->scores->filter(fn ($score): bool => $score->score !== null)->count()
        );
    }
}
