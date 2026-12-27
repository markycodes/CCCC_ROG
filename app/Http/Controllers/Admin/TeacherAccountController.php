<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AttendanceEntry;
use App\Models\Course;
use App\Models\Student;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\GradeCalculator;
use App\Services\TransactionNotifier;
use App\Support\CourseDataRules;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator as ValidationValidator;
use Illuminate\View\View;

class TeacherAccountController extends Controller
{
    public function index(Request $request): View
    {
        $viewer = $request->user();
        $isAdmin = $viewer->isAdmin();
        $search = trim((string) $request->query('q', ''));
        $unassignedCourses = $isAdmin ? Course::whereNull('teacher_id')
            ->orderBy('course_title')
            ->get() : collect();
        $teacherQuery = User::query()
            ->withRole(User::ROLE_TEACHER)
            ->with([
                'programHead',
                'courses' => fn ($query) => $query->withCount(['students', 'assessments', 'attendanceSessions']),
            ]);

        if ($viewer->isProgramHead()) {
            $teacherQuery->whereBelongsTo($viewer, 'programHead');
        }

        $teachers = $teacherQuery
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhereHas('programHead', function (Builder $programHead) use ($search): void {
                            $programHead->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        })
                        ->orWhereHas('courses', function (Builder $courses) use ($search): void {
                            $courses->where('course_code', 'like', "%{$search}%")
                                ->orWhere('course_title', 'like', "%{$search}%")
                                ->orWhere('section', 'like', "%{$search}%");
                        });
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();
        $teacherCountQuery = User::query()->withRole(User::ROLE_TEACHER);

        if ($viewer->isProgramHead()) {
            $teacherCountQuery->whereBelongsTo($viewer, 'programHead');
        }

        return view('admin.teachers.index', [
            'teachers' => $teachers,
            'unassignedCourses' => $unassignedCourses,
            'teacherCount' => $teacherCountQuery->count(),
            'programHeads' => $isAdmin
                ? User::query()->withRole(User::ROLE_PROGRAM_HEAD)->withCount('managedTeachers')->orderBy('name')->get()
                : collect(),
            'registrars' => $isAdmin
                ? User::query()->withRole(User::ROLE_REGISTRAR)->orderBy('name')->get()
                : collect(),
            'deans' => $isAdmin
                ? User::query()->withRole(User::ROLE_DEAN)->orderBy('name')->get()
                : collect(),
            'misAccounts' => $isAdmin
                ? User::query()->withRole(User::ROLE_MIS)->orderBy('name')->get()
                : collect(),
            'search' => $search,
            'isAdmin' => $isAdmin,
            'isProgramHead' => $viewer->isProgramHead(),
            'isRegistrar' => $viewer->isRegistrar(),
            'isDean' => $viewer->isDean(),
            'isMis' => $viewer->isMis(),
            'directoryRoute' => $isAdmin ? 'admin.teachers.index' : 'oversight.teachers.index',
            'showRoute' => $isAdmin ? 'admin.teachers.show' : 'oversight.teachers.show',
        ]);
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('admin.teachers.index', ['create' => 1]);
    }

    public function store(
        Request $request,
        TransactionNotifier $notifier,
        ActivityLogger $activityLogger,
    ): RedirectResponse {
        if (! $request->has('roles') && $request->has('role')) {
            $request->merge(['roles' => [$request->input('role')]]);
        }

        $allowedRoles = [
            User::ROLE_TEACHER,
            User::ROLE_PROGRAM_HEAD,
            User::ROLE_REGISTRAR,
            User::ROLE_DEAN,
            User::ROLE_MIS,
        ];
        $requestedRoles = $request->input('roles', []);
        $isTeacher = is_array($requestedRoles) && in_array(User::ROLE_TEACHER, $requestedRoles, true);
        $rules = [
            'roles' => ['required', 'array', 'min:1', 'max:2'],
            'roles.*' => ['required', 'string', 'distinct', Rule::in($allowedRoles)],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ];

        if ($isTeacher && $request->filled('program_head_id')) {
            $rules['program_head_id'] = [
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query
                    ->where('role', User::ROLE_PROGRAM_HEAD)
                    ->orWhereJsonContains('additional_roles', User::ROLE_PROGRAM_HEAD)),
            ];
        }

        $validator = Validator::make($request->all(), $rules);
        $validator->after(function (ValidationValidator $validator) use ($request): void {
            $roles = $request->input('roles');

            if (! is_array($roles)) {
                return;
            }

            $roles = array_values(array_unique($roles));

            if (
                count($roles) === 2
                && (
                    ! in_array(User::ROLE_TEACHER, $roles, true)
                    || ! in_array(User::ROLE_PROGRAM_HEAD, $roles, true)
                )
            ) {
                $validator->errors()->add('roles', 'Only Teacher and Program head accounts can be combined.');
            }
        });
        $data = $validator->validate();
        $roles = $data['roles'];
        $isTeacher = in_array(User::ROLE_TEACHER, $roles, true);
        $primaryRole = $isTeacher ? User::ROLE_TEACHER : $roles[0];
        $additionalRoles = array_values(array_diff($roles, [$primaryRole]));

        $account = DB::transaction(function () use ($data, $primaryRole, $additionalRoles): User {
            $account = new User;
            $account->name = $data['name'];
            $account->email = $data['email'];
            $account->password = $data['password'];
            $account->role = $primaryRole;
            $account->additional_roles = $additionalRoles;
            $account->save();

            return $account;
        });

        $account->loadMissing('programHead');
        $roleLabels = implode(' + ', array_map(
            fn (string $role): string => $account->roleLabel($role),
            $roles,
        ));
        $activityLogger->record(
            $request->user(),
            ActivityLog::CATEGORY_PROFILE,
            'account.created',
            'Created '.$account->name.' account with '.$roleLabels.' access.',
        );

        if ($isTeacher) {
            $activityLogger->record(
                $request->user(),
                ActivityLog::CATEGORY_RECORDS,
                'course.assigned',
                'Assigned a course to teacher '.$account->name.'.',
            );
        }

        $notifier->notifyUsers(
            [$request->user()],
            'account.created',
            'Account created',
            $account->name.' was created with '.$roleLabels.' access.',
            route('admin.teachers.index', [], false),
        );
        $notifier->notifyUsers(
            [$account],
            'account.created',
            'Your account was created',
            'Your '.$roleLabels.' account is ready.',
            route('home', [], false),
        );
        $notifier->notifyUsers(
            [$account->programHead],
            'teacher.assigned',
            'Teacher assigned',
            'A teacher account was assigned to you.',
            route('home', [], false),
        );

        if (! $isTeacher) {
            $roleLabel = $account->roleLabel($primaryRole);

            return redirect()->route('admin.teachers.index')
                ->with('success', "{$roleLabel} account created.");
        }

        return redirect()->route('admin.teachers.show', $account)
            ->with('success', 'Teacher account created. The registrar can now assign its courses and sections.');
    }

    public function show(User $teacher, GradeCalculator $calculator): View
    {
        $viewer = request()->user();
        abort_unless($teacher->hasRole(User::ROLE_TEACHER), 404);
        abort_if($viewer->isProgramHead() && $teacher->program_head_id !== $viewer->id, 404);
        $teacher->load('programHead');

        $viewContext = [
            'isAdmin' => $viewer->isAdmin(),
            'isRegistrar' => $viewer->isRegistrar(),
            'directoryRoute' => $viewer->isAdmin() ? 'admin.teachers.index' : 'oversight.teachers.index',
            'showRoute' => $viewer->isAdmin() ? 'admin.teachers.show' : 'oversight.teachers.show',
            'programHeads' => ($viewer->isAdmin() || $viewer->isRegistrar())
                ? User::query()->withRole(User::ROLE_PROGRAM_HEAD)->orderBy('name')->get()
                : collect(),
            'availableCourses' => $this->availableCourses($teacher),
        ];
        $courses = $teacher->courses()->orderBy('course_title')->get();
        $requestedCourseId = request()->query('course');
        $course = $requestedCourseId === null
            ? $courses->first()
            : $courses->firstWhere('id', (int) $requestedCourseId);

        abort_if($requestedCourseId !== null && $course === null, 404);

        if ($course === null) {
            return view('admin.teachers.show', array_merge($viewContext, [
                'teacher' => $teacher,
                'courses' => $courses,
                'course' => null,
                'students' => collect(),
                'attendanceSessions' => collect(),
                'attendanceRate' => null,
                'averageFinal' => 0,
                'enteredScores' => 0,
                'assessmentsCount' => 0,
            ]));
        }

        $students = $course->students()
            ->with(['course.assessments', 'scores.assessment'])
            ->withCount([
                'attendanceEntries as absences_count' => fn (Builder $query) => $query->where('is_absent', true),
            ])
            ->orderBy('last_name')
            ->get();

        $gradeRows = $students->map(fn (Student $student): array => [
            'student' => $student,
            'result' => $calculator->finalResult($student),
        ]);
        $activeGradeRows = $gradeRows->filter(fn (array $row): bool => $row['student']->status === 'active');

        $attendanceSessions = $course->attendanceSessions()
            ->withCount('entries')
            ->withCount(['entries as absent_count' => fn (Builder $query) => $query->where('is_absent', true)])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->take(15)
            ->get();

        $entryCount = $course->attendanceSessions()->withCount('entries')->get()->sum('entries_count');
        $absentCount = AttendanceEntry::query()
            ->whereHas('session', fn (Builder $query) => $query->where('course_id', $course->id))
            ->where('is_absent', true)
            ->count();

        return view('admin.teachers.show', array_merge($viewContext, [
            'teacher' => $teacher,
            'courses' => $courses,
            'course' => $course,
            'students' => $students,
            'attendanceSessions' => $attendanceSessions,
            'attendanceRate' => $entryCount > 0 ? 100 - (($absentCount / $entryCount) * 100) : null,
            'averageFinal' => $activeGradeRows->avg(fn (array $row): float => $row['result']['final_grade']) ?? 0,
            'enteredScores' => $calculator->enteredScoreCount($students),
            'assessmentsCount' => $course->assessments()->count(),
            'assessments' => $course->assessments()->withCount('scores')->orderBy('term')->orderBy('position')->get(),
            'gradeRows' => $gradeRows,
        ]));
    }

    public function updateProgramHead(
        Request $request,
        User $teacher,
        TransactionNotifier $notifier,
        ActivityLogger $activityLogger,
    ): RedirectResponse {
        abort_unless($teacher->hasRole(User::ROLE_TEACHER), 404);

        $validator = Validator::make($request->all(), [
            'program_head_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query
                    ->where('role', User::ROLE_PROGRAM_HEAD)
                    ->orWhereJsonContains('additional_roles', User::ROLE_PROGRAM_HEAD)),
            ],
        ]);

        if ($validator->fails()) {
            return $this->teacherDetailsRedirect($request, $teacher, 'program-head')
                ->withErrors($validator, 'programHead')
                ->withInput();
        }

        $teacher->loadMissing('programHead');
        $previousProgramHead = $teacher->programHead;
        $programHeadId = $validator->validated()['program_head_id'] ?? null;
        $newProgramHead = $programHeadId === null ? null : User::query()->findOrFail($programHeadId);
        $teacher->program_head_id = $programHeadId;
        $teacher->save();
        $activityLogger->record(
            $request->user(),
            ActivityLog::CATEGORY_PROFILE,
            'teacher.program_head_updated',
            'Updated the program head assignment for teacher '.$teacher->name.'.',
        );
        $notifier->notifyUsers(
            [$request->user()],
            'teacher.program_head_updated',
            'Program head assignment updated',
            'The program head assignment for '.$teacher->name.' was updated.',
            route('admin.teachers.show', $teacher, false),
        );
        $notifier->notifyUsers(
            [$teacher, $previousProgramHead, $newProgramHead],
            'teacher.program_head_updated',
            'Program head assignment updated',
            'The program head assignment for '.$teacher->name.' was updated.',
            route('home', [], false),
        );

        return $this->teacherDetailsRedirect($request, $teacher)
            ->with('success', 'Program head assignment updated.');
    }

    public function storeCourse(
        Request $request,
        User $teacher,
        TransactionNotifier $notifier,
        ActivityLogger $activityLogger,
    ): RedirectResponse {
        abort_unless($teacher->hasRole(User::ROLE_TEACHER), 404);
        abort_unless($request->user()->isAdmin() || $request->user()->isRegistrar(), 403);

        $availableCourseCode = trim((string) $request->input('available_course_code', ''));
        if ($availableCourseCode !== '') {
            $selectedCourse = collect($this->availableCourses($teacher))
                ->firstWhere('code', $availableCourseCode);
            abort_unless($selectedCourse !== null, 422, 'The selected course is invalid.');
            $request->merge([
                'course_code' => $selectedCourse['code'],
                'course_title' => $selectedCourse['title'],
                'credits' => $selectedCourse['credits'],
            ]);
        }

        $rules = CourseDataRules::rules($request);
        $rules['program_head_id'] = [
            'nullable',
            'integer',
            Rule::exists('users', 'id')->where(fn ($query) => $query
                ->where('role', User::ROLE_PROGRAM_HEAD)
                ->orWhereJsonContains('additional_roles', User::ROLE_PROGRAM_HEAD)),
        ];
        $rules['available_course_code'] = ['nullable', 'string', 'max:40'];
        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return $this->teacherDetailsRedirect($request, $teacher, 'course')
                ->withErrors($validator, 'course')
                ->withInput();
        }

        $data = $validator->validated();
        $programHeadId = $data['program_head_id'] ?? null;
        unset($data['program_head_id']);
        unset($data['available_course_code']);
        $input = $request->all();
        $day = trim((string) ($input['schedule_day'] ?? ''));
        $time = trim((string) ($input['schedule_time'] ?? ''));

        if ($day !== '' && $time !== '') {
            $data['schedule'] = $day.' · '.$time;
        } elseif ($day !== '') {
            $data['schedule'] = $day;
        } elseif ($time !== '') {
            $data['schedule'] = $time;
        }
        unset($data['schedule_day'], $data['schedule_time']);

        $course = $teacher->courses()->create($data);
        if ($programHeadId !== null) {
            $teacher->program_head_id = $programHeadId;
            $teacher->save();
        }
        $activityLogger->record(
            $request->user(),
            ActivityLog::CATEGORY_RECORDS,
            'course.created',
            'Added course '.$course->course_code.' · '.$course->section.' to '.$teacher->name.'’s account.',
        );
        $notifier->notifyUsers(
            [$request->user()],
            'course.created',
            'Course added',
            $course->course_code.' · '.$course->section.' was added to '.$teacher->name.'’s account.',
            $request->user()->isAdmin()
                ? route('admin.teachers.show', ['teacher' => $teacher, 'course' => $course->id], false)
                : route('oversight.teachers.show', ['teacher' => $teacher, 'course' => $course->id], false),
        );
        $teacher->loadMissing('programHead');
        $notifier->notifyUsers(
            [$teacher, $teacher->programHead],
            'course.created',
            'Course added',
            $course->course_code.' · '.$course->section.' was added to '.$teacher->name.'’s account.',
            route('home', [], false),
        );

        $redirectRoute = $request->user()->isAdmin() ? 'admin.teachers.show' : 'oversight.teachers.show';

        return redirect()->route($redirectRoute, [
            'teacher' => $teacher,
            'course' => $course->id,
        ])->with('success', 'Course added to the teacher account.');
    }

    private function availableCourses(?User $teacher = null): array
    {
        $courses = [];
        $assignedCourseCodes = $teacher === null
            ? []
            : $teacher->courses()->pluck('course_code')
                ->map(fn (string $code): string => strtoupper(trim($code)))
                ->unique()
                ->all();

        foreach (config('prospectus.templates', []) as $template) {
            $cfg = require $template['config'];

            foreach ($cfg['curriculum'] as $year) {
                foreach ($year['semesters'] as $semester) {
                    foreach ($semester['courses'] as $course) {
                        $code = (string) $course[0];
                        if (in_array(strtoupper(trim($code)), $assignedCourseCodes, true)) {
                            continue;
                        }
                        $courses[$code] = [
                            'code' => $code,
                            'title' => (string) $course[1],
                            'credits' => (int) $course[4],
                        ];
                    }
                }
            }
        }

        return array_values($courses);
    }

    private function teacherDetailsRedirect(Request $request, User $teacher, ?string $modal = null): RedirectResponse
    {
        $parameters = ['teacher' => $teacher];
        $courseId = $request->query('course');

        if ($courseId !== null) {
            $parameters['course'] = $courseId;
        }

        if ($modal !== null) {
            $parameters['modal'] = $modal;
        }

        $redirectRoute = $request->user()->isAdmin() ? 'admin.teachers.show' : 'oversight.teachers.show';

        return redirect()->route($redirectRoute, $parameters);
    }
}
