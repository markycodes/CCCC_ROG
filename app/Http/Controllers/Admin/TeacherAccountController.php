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
        $usesExistingCourse = $request->filled('existing_course_id');
        $requestedRoles = $request->input('roles', []);
        $isTeacher = is_array($requestedRoles) && in_array(User::ROLE_TEACHER, $requestedRoles, true);
        $rules = [
            'roles' => ['required', 'array', 'min:1', 'max:2'],
            'roles.*' => ['required', 'string', 'distinct', Rule::in($allowedRoles)],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ];

        if ($isTeacher) {
            $rules += [
                'program_head_id' => [
                    'nullable',
                    'integer',
                    Rule::exists('users', 'id')->where(fn ($query) => $query
                        ->where('role', User::ROLE_PROGRAM_HEAD)
                        ->orWhereJsonContains('additional_roles', User::ROLE_PROGRAM_HEAD)),
                ],
                'existing_course_id' => [
                    'nullable',
                    'integer',
                    Rule::exists('courses', 'id')->whereNull('teacher_id'),
                ],
                'semester' => [Rule::requiredIf(! $usesExistingCourse), 'nullable', 'string', 'max:40'],
                'academic_year' => [Rule::requiredIf(! $usesExistingCourse), 'nullable', 'string', 'max:20'],
                'course_code' => [Rule::requiredIf(! $usesExistingCourse), 'nullable', 'string', 'max:40'],
                'course_title' => [Rule::requiredIf(! $usesExistingCourse), 'nullable', 'string', 'max:180'],
                'section' => [Rule::requiredIf(! $usesExistingCourse), 'nullable', 'string', 'max:80'],
                'schedule' => ['nullable', 'string', 'max:120'],
                'credits' => [Rule::requiredIf(! $usesExistingCourse), 'nullable', 'integer', 'between:1,12'],
                'room' => ['nullable', 'string', 'max:60'],
                'department' => ['nullable', 'string', 'max:120'],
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

        $account = DB::transaction(function () use ($data, $isTeacher, $primaryRole, $additionalRoles): User {
            $account = new User;
            $account->name = $data['name'];
            $account->email = $data['email'];
            $account->password = $data['password'];
            $account->role = $primaryRole;
            $account->additional_roles = $additionalRoles;
            $account->program_head_id = $isTeacher ? ($data['program_head_id'] ?? null) : null;
            $account->save();

            if ($isTeacher && ! empty($data['existing_course_id'])) {
                $course = Course::whereNull('teacher_id')
                    ->lockForUpdate()
                    ->findOrFail($data['existing_course_id']);
                $course->teacher()->associate($account);
                $course->save();
            } elseif ($isTeacher) {
                $account->courses()->create([
                    'semester' => $data['semester'],
                    'academic_year' => $data['academic_year'],
                    'course_code' => $data['course_code'],
                    'course_title' => $data['course_title'],
                    'section' => $data['section'],
                    'schedule' => $data['schedule'] ?? null,
                    'credits' => $data['credits'],
                    'room' => $data['room'] ?? null,
                    'department' => $data['department'] ?? null,
                ]);
            }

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
            ->with('success', 'Teacher account created and class assigned.');
    }

    public function show(User $teacher, GradeCalculator $calculator): View
    {
        $viewer = request()->user();
        abort_unless($teacher->hasRole(User::ROLE_TEACHER), 404);
        abort_if($viewer->isProgramHead() && $teacher->program_head_id !== $viewer->id, 404);
        $teacher->load('programHead');

        $viewContext = [
            'isAdmin' => $viewer->isAdmin(),
            'directoryRoute' => $viewer->isAdmin() ? 'admin.teachers.index' : 'oversight.teachers.index',
            'showRoute' => $viewer->isAdmin() ? 'admin.teachers.show' : 'oversight.teachers.show',
            'programHeads' => $viewer->isAdmin()
                ? User::query()->withRole(User::ROLE_PROGRAM_HEAD)->orderBy('name')->get()
                : collect(),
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

        $validator = Validator::make($request->all(), CourseDataRules::rules($request));

        if ($validator->fails()) {
            return $this->teacherDetailsRedirect($request, $teacher, 'course')
                ->withErrors($validator, 'course')
                ->withInput();
        }

        $course = $teacher->courses()->create($validator->validated());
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
            route('admin.teachers.show', ['teacher' => $teacher, 'course' => $course->id], false),
        );
        $teacher->loadMissing('programHead');
        $notifier->notifyUsers(
            [$teacher, $teacher->programHead],
            'course.created',
            'Course added',
            $course->course_code.' · '.$course->section.' was added to '.$teacher->name.'’s account.',
            route('home', [], false),
        );

        return redirect()->route('admin.teachers.show', [
            'teacher' => $teacher,
            'course' => $course->id,
        ])->with('success', 'Course added to the teacher account.');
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

        return redirect()->route('admin.teachers.show', $parameters);
    }
}
