<?php

namespace App\Services;

use App\Models\AttendanceEntry;
use App\Models\Student;

class AttendanceCalculator
{
    public function forStudent(Student $student): array
    {
        $absencesByTerm = $student->attendanceEntries
            ->filter(fn (AttendanceEntry $entry): bool => $entry->is_absent)
            ->groupBy(fn (AttendanceEntry $entry): ?string => $entry->session?->term)
            ->map(fn ($entries): int => $entries->count());

        $midtermAbsences = $absencesByTerm->get('midterm', 0);
        $finalAbsences = $absencesByTerm->get('final', 0);

        return [
            'midterm_absences' => $midtermAbsences,
            'midterm_percentage' => $this->percentage($midtermAbsences, 'midterm'),
            'final_absences' => $finalAbsences,
            'final_percentage' => $this->percentage($finalAbsences, 'final'),
        ];
    }

    public function percentage(int $absences, string $term): float
    {
        $divisor = match ($term) {
            'midterm' => 0.18,
            'final' => 0.36,
            default => throw new \InvalidArgumentException('Attendance term must be midterm or final.'),
        };

        return 100 - ($absences / $divisor);
    }
}
