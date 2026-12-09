<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\AttendanceSession;
use App\Models\Course;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function admin(Request $request): View
    {
        $viewer = $request->user();
        abort_unless($viewer instanceof User && $viewer->isAdmin(), 403);

        return $this->overview($request, $viewer, true);
    }

    public function oversight(Request $request): View
    {
        $viewer = $request->user();
        abort_unless(
            $viewer instanceof User && (
                $viewer->isProgramHead()
                || $viewer->isRegistrar()
                || $viewer->isDean()
                || $viewer->isMis()
            ),
            403
        );

        return $this->overview($request, $viewer, false);
    }

    private function overview(Request $request, User $viewer, bool $isAdmin): View
    {
        $teacherScope = User::query()->withRole(User::ROLE_TEACHER);

        if ($viewer->isProgramHead()) {
            $teacherScope->whereBelongsTo($viewer, 'programHead');
        }

        $courseScope = Course::query();

        if (! $isAdmin) {
            $courseScope->whereIn('teacher_id', (clone $teacherScope)->select('users.id'));
        }

        $activeStudentQuery = Student::query()->where('status', 'active');
        $assessmentQuery = Assessment::query();
        $attendanceSessionQuery = AttendanceSession::query();

        if (! $isAdmin) {
            $courseIds = (clone $courseScope)->select('courses.id');
            $activeStudentQuery->whereIn('course_id', clone $courseIds);
            $assessmentQuery->whereIn('course_id', clone $courseIds);
            $attendanceSessionQuery->whereIn('course_id', $courseIds);
        }

        $search = trim((string) $request->query('q', ''));
        $teachers = (clone $teacherScope)
            ->with([
                'programHead:id,name',
                'courses' => function (HasMany $query): void {
                    $query->select(['id', 'teacher_id', 'course_code', 'section'])
                        ->withCount([
                            'students as active_students_count' => fn (Builder $students): Builder => $students->where('status', 'active'),
                            'assessments',
                            'attendanceSessions',
                        ]);
                },
            ])
            ->withCount('courses')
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
            ->paginate(10)
            ->withQueryString();

        return view('dashboards.overview', [
            'viewerName' => $viewer->name,
            'isAdmin' => $isAdmin,
            'isProgramHead' => $viewer->isProgramHead(),
            'isDean' => $viewer->isDean(),
            'isMis' => $viewer->isMis(),
            'teacherCount' => (clone $teacherScope)->count(),
            'courseCount' => (clone $courseScope)->count(),
            'activeStudentCount' => $activeStudentQuery->count(),
            'assessmentCount' => $assessmentQuery->count(),
            'attendanceSessionCount' => $attendanceSessionQuery->count(),
            'programHeadCount' => $isAdmin
                ? User::query()->withRole(User::ROLE_PROGRAM_HEAD)->count()
                : null,
            'registrarCount' => $isAdmin
                ? User::query()->withRole(User::ROLE_REGISTRAR)->count()
                : null,
            'deanCount' => $isAdmin ? User::query()->withRole(User::ROLE_DEAN)->count() : null,
            'misCount' => $isAdmin ? User::query()->withRole(User::ROLE_MIS)->count() : null,
            'unassignedTeacherCount' => $isAdmin
                ? User::query()->withRole(User::ROLE_TEACHER)->whereNull('program_head_id')->count()
                : null,
            'unassignedCourseCount' => $isAdmin
                ? Course::query()->whereNull('teacher_id')->count()
                : 0,
            'teachers' => $teachers,
            'search' => $search,
            'directoryRoute' => $isAdmin ? 'admin.teachers.index' : 'oversight.teachers.index',
            'showRoute' => $isAdmin ? 'admin.teachers.show' : 'oversight.teachers.show',
            'workbookRoute' => $isAdmin ? 'admin.workbook.index' : 'oversight.workbook.index',
        ]);
    }
}
