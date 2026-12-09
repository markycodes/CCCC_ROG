<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Course;
use App\Services\ActivityLogger;
use App\Services\TransactionNotifier;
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

    public function store(
        Request $request,
        TransactionNotifier $notifier,
        ActivityLogger $activityLogger,
    ): RedirectResponse {
        $course = $request->user()->courses()->create($this->validatedCourseData($request));
        $request->session()->put('active_course_id', $course->id);
        $activityLogger->record(
            $request->user(),
            ActivityLog::CATEGORY_RECORDS,
            'course.created',
            'Created course '.$course->course_code.' · '.$course->section.'.',
        );
        $notifier->notifyCourseParticipants(
            $request->user(),
            $course,
            'course.created',
            'Course created',
            $course->course_code.' · '.$course->section.' was created.',
            route('home', [], false),
        );

        return redirect()->route('dashboard')->with('success', 'Course created and selected.');
    }

    public function edit(Course $course): View
    {
        $course = request()->user()->courses()->findOrFail($course->id);

        return view('courses.edit', compact('course'));
    }

    public function update(
        Request $request,
        Course $course,
        TransactionNotifier $notifier,
        ActivityLogger $activityLogger,
    ): RedirectResponse {
        $course = $request->user()->courses()->findOrFail($course->id);
        $course->update($this->validatedCourseData($request, $course));
        $activityLogger->record(
            $request->user(),
            ActivityLog::CATEGORY_RECORDS,
            'course.updated',
            'Updated course '.$course->course_code.' · '.$course->section.'.',
        );
        $notifier->notifyCourseParticipants(
            $request->user(),
            $course,
            'course.updated',
            'Course updated',
            $course->course_code.' · '.$course->section.' was updated.',
            route('home', [], false),
        );

        return redirect()->route('courses.index')->with('success', 'Course details updated.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedCourseData(Request $request, ?Course $course = null): array
    {
        $input = $request->all();
        $data = $request->validate(CourseDataRules::rules($request, $course));

        if (array_key_exists('schedule_day', $input) || array_key_exists('schedule_time', $input)) {
            $day = trim($data['schedule_day'] ?? '');
            $time = trim($data['schedule_time'] ?? '');

            if ($day !== '' && $time !== '') {
                $data['schedule'] = $day.' · '.$time;
            } elseif ($day !== '') {
                $data['schedule'] = $day;
            } elseif ($time !== '') {
                $data['schedule'] = ' · '.$time;
            } else {
                $data['schedule'] = null;
            }
        }

        unset($data['schedule_day'], $data['schedule_time']);

        return $data;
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
