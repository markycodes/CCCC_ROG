<?php

namespace App\View\Composers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View as ViewFactory;
use Illuminate\View\View;

/**
 * Keeps the class switcher and sidebar correct on pages that do not run
 * the teacher.course middleware, such as My account.
 */
class TeacherCourseComposer
{
    public function compose(View $view): void
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $user->isTeacher() || ViewFactory::shared('teacherCourses') !== null) {
            return;
        }

        $courses = $user->courses()->withCount('students')->orderBy('course_title')->get();

        $view->with([
            'teacherCourses' => $courses,
            'activeCourse' => $courses->firstWhere('id', session('active_course_id')) ?? $courses->first(),
        ]);
    }
}
