<?php

namespace Database\Seeders;

use App\Models\Course;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class GradebookSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/gradebook.json');
        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new RuntimeException('Workbook seed data could not be read.');
        }

        $data = json_decode($contents, true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($data): void {
            $course = Course::query()->updateOrCreate(
                [
                    'course_code' => $data['course']['course_code'],
                    'section' => $data['course']['section'],
                    'academic_year' => str_replace('–', '-', $data['course']['academic_year']),
                ],
                [
                    'semester' => $data['course']['semester'],
                    'course_title' => $data['course']['course_title'],
                    'schedule' => $data['course']['schedule'],
                    'credits' => $data['course']['credits'],
                    'room' => $data['course']['room'],
                    'department' => $data['course']['department'],
                ]
            );

            $students = [];

            foreach ($data['students'] as $record) {
                $student = $course->students()->updateOrCreate(
                    ['student_number' => $record['student_number']],
                    [
                        'last_name' => $record['last_name'],
                        'first_name' => $record['first_name'],
                        'middle_initial' => $record['middle_initial'],
                        'status' => 'active',
                    ]
                );
                $students[$student->student_number] = $student;
            }

            $assessments = [];

            foreach ($data['assessments'] as $record) {
                $assessment = $course->assessments()->updateOrCreate(
                    ['term' => $record['term'], 'title' => ucfirst($record['title'])],
                    [
                        'category' => $record['category'],
                        'max_score' => $record['max_score'],
                        'position' => $record['position'],
                    ]
                );
                $assessments[$record['title']] = $assessment;
            }

            foreach ($data['scores'] as $record) {
                $student = $students[$record['student_number']] ?? null;
                $assessment = $assessments[$record['assessment_title']] ?? null;

                if ($student === null || $assessment === null) {
                    throw new RuntimeException('Workbook score references an unknown student or assessment.');
                }

                $student->scores()->updateOrCreate(
                    ['assessment_id' => $assessment->id],
                    ['score' => $record['score']]
                );
            }
        });
    }
}
