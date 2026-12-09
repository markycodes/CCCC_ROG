<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'teacher_id' => User::factory(),
            'semester' => '1st Semester',
            'academic_year' => '2026-2027',
            'course_code' => fake()->unique()->bothify('CRS###'),
            'course_title' => fake()->words(3, true),
            'section' => 'A',
            'credits' => 3,
        ];
    }
}
