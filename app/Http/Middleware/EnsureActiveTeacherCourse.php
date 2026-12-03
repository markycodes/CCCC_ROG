<?php

namespace App\Http\Middleware;

use App\Models\Course;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveTeacherCourse
{
    public function handle(Request $request, Closure $next): Response
    {
        $teacher = $request->user();

        if (! $teacher->isTeacher()) {
            return redirect()->route($teacher->homeRouteName());
        }

        $courses = $teacher->courses()
            ->withCount('students')
            ->orderBy('course_title')
            ->get();
        $activeCourse = $courses->firstWhere('id', $request->session()->get('active_course_id'))
            ?? $courses->first();

        if ($activeCourse instanceof Course) {
            $request->session()->put('active_course_id', $activeCourse->id);
        } else {
            $request->session()->forget('active_course_id');
        }

        $request->attributes->set('activeCourse', $activeCourse);
        view()->share('teacherCourses', $courses);
        view()->share('activeCourse', $activeCourse);

        if ($activeCourse === null && ! $request->routeIs('courses.*', 'profile.*', 'past-assessments.*')) {
            return redirect()->route('courses.index', ['create' => 1])
                ->with('info', 'Create a course workspace to start using your gradebook.');
        }

        return $next($request);
    }
}
