<?php

namespace App\Support;

use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CourseDataRules
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(Request $request, ?Course $course = null): array
    {
        $uniqueCourseCode = Rule::unique('courses', 'course_code')
            ->where('section', $request->input('section'))
            ->where('academic_year', $request->input('academic_year'));

        if ($course !== null) {
            $uniqueCourseCode->ignore($course->id);
        }

        return [
            'semester' => ['required', 'string', 'max:40'],
            'academic_year' => ['required', 'string', 'max:20'],
            'course_code' => ['required', 'string', 'max:40', $uniqueCourseCode],
            'course_title' => ['required', 'string', 'max:180'],
            'section' => ['required', 'string', 'max:80'],
            'schedule' => ['nullable', 'string', 'max:120'],
            'schedule_day' => ['nullable', 'string', 'max:40'],
            'schedule_time' => ['nullable', 'string', 'max:60'],
            'credits' => ['required', 'integer', 'between:1,12'],
            'room' => ['nullable', 'string', 'max:60'],
            'department' => ['nullable', 'string', 'max:120'],
            'passing_threshold' => ['sometimes', 'numeric', 'between:0,100'],
        ];
    }
}
