<?php

use App\Http\Controllers\ActiveGradingPeriodController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Admin\TeacherAccountController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GradeApprovalController;
use App\Http\Controllers\GradebookController;
use App\Http\Controllers\GradeChangeRequestController;
use App\Http\Controllers\GradeSubmissionController;
use App\Http\Controllers\MantaAssistantController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PastAssessmentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Registrar\GwaController;
use App\Http\Controllers\Registrar\ProspectusController;
use App\Http\Controllers\RoleSwitchController;
use App\Http\Controllers\TeacherCourseController;
use App\Http\Controllers\WorkbookSheetController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.store');
    Route::get('/forgot-password', [PasswordResetController::class, 'createRequest'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])
        ->middleware('throttle:5,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])
        ->middleware('throttle:5,1')
        ->name('password.update');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::post('/manta/ask', [MantaAssistantController::class, 'ask'])
        ->middleware('throttle:manta-ai')
        ->name('manta.ask');
    Route::post('/manta/confirm', [MantaAssistantController::class, 'confirmGradeUpdate'])
        ->middleware('throttle:manta-write')
        ->name('manta.confirm');
    Route::post('/manta/cancel', [MantaAssistantController::class, 'cancelGradeUpdate'])
        ->middleware('throttle:manta-write')
        ->name('manta.cancel');
    Route::post('/active-role', [RoleSwitchController::class, 'update'])->name('active-role.update');
    Route::post('/active-grading-period', [ActiveGradingPeriodController::class, 'update'])
        ->middleware('role:teacher')
        ->name('grading-period.update');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/notifications/{notification}', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('/activity', [ActivityLogController::class, 'index'])
        ->middleware('role:admin,registrar,dean,mis')
        ->name('activity.index');
    Route::get('/', function () {
        return redirect()->route(auth()->user()->homeRouteName());
    })->name('home');
});

Route::middleware(['auth', 'role:dean,mis'])->group(function (): void {
    Route::get('/approvals', [GradeApprovalController::class, 'index'])->name('approvals.index');
});

Route::prefix('registrar')
    ->name('registrar.')
    ->middleware(['auth', 'role:registrar'])
    ->group(function (): void {
        Route::get('/compute-gwa', [GwaController::class, 'index'])->name('gwa.index');
        Route::post('/compute-gwa', [GwaController::class, 'store'])->name('gwa.store');
        Route::get('/checklist', [ProspectusController::class, 'index'])->name('checklist.index');
        Route::post('/checklist/assign', [ProspectusController::class, 'assign'])->name('checklist.assign');
        Route::get('/checklist/students/search', [ProspectusController::class, 'searchStudents'])->name('checklist.students.search');
        Route::get('/checklist/{student}', [ProspectusController::class, 'show'])->name('checklist.show');
        Route::get('/checklist/{student}/prospectus', [ProspectusController::class, 'preview'])->name('prospectus.preview');
    });

Route::middleware(['auth', 'role:dean'])->group(function (): void {
    Route::post('/approvals/{gradeChangeRequest}/dean/approve', [GradeApprovalController::class, 'approveAsDean'])
        ->name('approvals.dean.approve');
    Route::post('/approvals/{gradeChangeRequest}/dean/reject', [GradeApprovalController::class, 'rejectAsDean'])
        ->name('approvals.dean.reject');
});

Route::middleware(['auth', 'role:mis'])->group(function (): void {
    Route::post('/approvals/{gradeChangeRequest}/mis/approve', [GradeApprovalController::class, 'approveAsMis'])
        ->name('approvals.mis.approve');
    Route::post('/approvals/{gradeChangeRequest}/mis/reject', [GradeApprovalController::class, 'rejectAsMis'])
        ->name('approvals.mis.reject');
});

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:admin'])
    ->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');
        Route::get('/teachers', [TeacherAccountController::class, 'index'])->name('teachers.index');
        Route::get('/teachers/create', [TeacherAccountController::class, 'create'])->name('teachers.create');
        Route::post('/teachers', [TeacherAccountController::class, 'store'])->name('teachers.store');
        Route::get('/teachers/{teacher}', [TeacherAccountController::class, 'show'])->name('teachers.show');
        Route::patch('/teachers/{teacher}/program-head', [TeacherAccountController::class, 'updateProgramHead'])->name('teachers.program-head.update');
        Route::post('/teachers/{teacher}/courses', [TeacherAccountController::class, 'storeCourse'])->name('teachers.courses.store');
        Route::get('/workbook', [WorkbookSheetController::class, 'index'])->name('workbook.index');
        Route::get('/workbook/{sheet}/preview.pdf', [WorkbookSheetController::class, 'preview'])->name('workbook.preview');
        Route::get('/workbook/{sheet}', [WorkbookSheetController::class, 'show'])->name('workbook.show');
    });

Route::prefix('oversight')
    ->name('oversight.')
    ->middleware(['auth', 'role:program_head,registrar,dean,mis'])
    ->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'oversight'])->name('dashboard');
        Route::get('/teachers', [TeacherAccountController::class, 'index'])->name('teachers.index');
        Route::get('/teachers/{teacher}', [TeacherAccountController::class, 'show'])->name('teachers.show');
        Route::post('/teachers/{teacher}/sections', [TeacherAccountController::class, 'storeCourse'])->name('teachers.sections.store');
        Route::get('/workbook', [WorkbookSheetController::class, 'index'])->name('workbook.index');
        Route::get('/workbook/{sheet}/preview.pdf', [WorkbookSheetController::class, 'preview'])->name('workbook.preview');
        Route::get('/workbook/{sheet}', [WorkbookSheetController::class, 'show'])->name('workbook.show');
    });

Route::get('/dashboard', [GradebookController::class, 'dashboard'])
    ->middleware(['auth', 'teacher.course'])
    ->name('dashboard');

Route::get('/past-assessments', [PastAssessmentController::class, 'index'])
    ->middleware(['auth', 'role:teacher', 'teacher.course'])
    ->name('past-assessments.index');
Route::get('/past-assessments/{assessment}', [PastAssessmentController::class, 'show'])
    ->middleware(['auth', 'role:teacher', 'teacher.course'])
    ->name('past-assessments.show');

Route::middleware(['auth', 'role:teacher', 'teacher.course'])->group(function (): void {
    Route::get('/courses', [TeacherCourseController::class, 'index'])->name('courses.index');
    Route::get('/courses/create', [TeacherCourseController::class, 'create'])->name('courses.create');
    Route::post('/courses', [TeacherCourseController::class, 'store'])->name('courses.store');
    Route::get('/courses/{course}/edit', [TeacherCourseController::class, 'edit'])->name('courses.edit');
    Route::patch('/courses/{course}', [TeacherCourseController::class, 'update'])->name('courses.update');
    Route::post('/courses/activate', [TeacherCourseController::class, 'activate'])->name('courses.activate');
    Route::get('/students', [GradebookController::class, 'students'])->name('students.index');
    Route::post('/students', [GradebookController::class, 'storeStudent'])->name('students.store');
    Route::get('/students/{student}/edit', [GradebookController::class, 'editStudent'])->name('students.edit');
    Route::patch('/students/{student}', [GradebookController::class, 'updateStudent'])->name('students.update');
    Route::patch('/students/{student}/status', [GradebookController::class, 'updateStudentStatus'])->name('students.status');

    Route::get('/attendance', [GradebookController::class, 'attendance'])->name('attendance.index');
    Route::post('/attendance', [GradebookController::class, 'saveAttendance'])->name('attendance.store');

    Route::get('/assessments', [GradebookController::class, 'assessments'])->name('assessments.index');
    Route::post('/assessments', [GradebookController::class, 'storeAssessment'])->name('assessments.store');
    Route::get('/assessments/{assessment}/edit', [GradebookController::class, 'editAssessment'])->name('assessments.edit');
    Route::patch('/assessments/{assessment}', [GradebookController::class, 'updateAssessment'])->name('assessments.update');
    Route::post('/assessments/{assessment}/scores', [GradebookController::class, 'saveScores'])->name('assessments.scores');

    Route::post('/grades/submit', [GradeSubmissionController::class, 'store'])->name('grades.submit');
    Route::get('/grade-change-requests/create', [GradeChangeRequestController::class, 'create'])->name('grade-change-requests.create');
    Route::post('/grade-change-requests', [GradeChangeRequestController::class, 'store'])->name('grade-change-requests.store');

    Route::get('/grades', [GradebookController::class, 'grades'])->name('grades.index');
    Route::get('/workbook', [WorkbookSheetController::class, 'index'])->name('workbook.index');
    Route::get('/workbook/{sheet}/preview.pdf', [WorkbookSheetController::class, 'preview'])->name('workbook.preview');
    Route::get('/workbook/{sheet}', [WorkbookSheetController::class, 'show'])->name('workbook.show');
});
