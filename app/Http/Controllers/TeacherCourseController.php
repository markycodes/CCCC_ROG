<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Support\CourseDataRules;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TeacherCourseController extends Controller
{
    public function index(): View
    {
        return view('courses.index', [
            'courses' => request()->user()->courses()
                ->withCount(['students', 'assessments', 'attendanceSessions'])
                ->orderBy('course_title')
                ->get(),
        ]);
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('courses.index', ['create' => 1]);
    }

    public function store(Request $request): RedirectResponse
    {
        $course = $request->user()->courses()->create($request->validate(CourseDataRules::rules($request)));
        $request->session()->put('active_course_id', $course->id);

        return redirect()->route('dashboard')->with('success', 'Course created and selected.');
    }

    public function edit(Course $course): View
    {
        $course = request()->user()->courses()->findOrFail($course->id);

        return view('courses.edit', compact('course'));
    }

    public function update(Request $request, Course $course): RedirectResponse
    {
        $course = $request->user()->courses()->findOrFail($course->id);
        $course->update($request->validate(CourseDataRules::rules($request, $course)));

        return redirect()->route('courses.index')->with('success', 'Course details updated.');
    }

    public function activate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'course_id' => ['required', 'integer', Rule::exists('courses', 'id')->where('teacher_id', $request->user()->id)],
        ]);
        $course = $request->user()->courses()->findOrFail($data['course_id']);
        $request->session()->put('active_course_id', $course->id);

        return redirect()->route('dashboard')->with('success', $course->course_code.' is now the active class.');
    }
}
