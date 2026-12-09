<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\GradeChangeRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GradeChangeRequest>
 */
class GradeChangeRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'course_id' => Course::factory(),
            'status' => GradeChangeRequest::STATUS_PENDING_DEAN,
        ];
    }
}
