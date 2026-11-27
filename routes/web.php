<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminReportController;
use App\Http\Controllers\AiAssistantController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Student\StudentAuthController;
use App\Http\Controllers\Student\StudentDashboardController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Teacher\TeacherAcademicController;
use App\Http\Controllers\Teacher\TeacherDashboardController;
use App\Http\Controllers\Parent\ParentDashboardController;
use App\Http\Controllers\ParentPortal\MpesaController;

Route::get('/', function () {
    if (! auth()->check()) {
        return view('auth.login');
    }

    return match (auth()->user()->role) {
        'admin' => redirect()->route('admin.dashboard'),
        'teacher' => redirect()->route('teacher.dashboard'),
        'parent' => redirect()->route('parent.dashboard'),
        'student' => redirect()->route('student.dashboard'),
        default => abort(403, 'No portal is configured for this account.'),
    };
})->name('home');

// Visual Picture-PIN Login for younger/non-typing students
Route::middleware('guest')->group(function () {
    Route::get('/student/picture-login',  [StudentAuthController::class, 'showPictureLogin'])->name('student.picture-login');
    Route::post('/student/picture-login', [StudentAuthController::class, 'handlePictureLogin'])->name('student.picture-login.submit');
});

// Role-based redirect after login
Route::get('/dashboard', function () {
    return match (auth()->user()->role) {
        'admin'   => redirect()->route('admin.dashboard'),
        'teacher' => redirect()->route('teacher.dashboard'),
        'parent'  => redirect()->route('parent.dashboard'),
        'student' => redirect()->route('student.dashboard'),
        default   => abort(403, 'No portal is configured for this account.'),
    };
})->middleware(['auth'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::post('/ai-helper', [AiAssistantController::class, 'reply'])->name('ai-helper');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // =====================================================================
    // ADMIN PORTAL (Separate Pages)
    // =====================================================================
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        // Admit Learner & Enrolled Students
        Route::get('/students/create', [AdminDashboardController::class, 'createStudent'])->name('students.create');
        Route::get('/students', [AdminDashboardController::class, 'students'])->name('students.index');
        Route::post('/students', [AdminDashboardController::class, 'storeStudent'])->name('students.store');
        Route::get('/students/{student}/edit', [AdminDashboardController::class, 'editStudent'])->name('students.edit');
        Route::put('/students/{student}', [AdminDashboardController::class, 'updateStudent'])->name('students.update');
        Route::delete('/students/{student}', [AdminDashboardController::class, 'deleteStudent'])->name('students.destroy');
        Route::get('/students/{student}', [AdminDashboardController::class, 'showStudent'])->name('students.show');
        Route::patch('/students/{student}/guardian', [AdminDashboardController::class, 'linkGuardian'])->name('students.guardian');

        // Teachers & Support Classes
        Route::get('/classes', [AdminDashboardController::class, 'classes'])->name('classes.index');
        Route::post('/teachers', [AdminDashboardController::class, 'storeTeacher'])->name('teachers.store');
        Route::put('/teachers/{teacher}', [AdminDashboardController::class, 'updateTeacher'])->name('teachers.update');
        Route::delete('/teachers/{teacher}', [AdminDashboardController::class, 'deleteTeacher'])->name('teachers.destroy');
        Route::post('/classes', [AdminDashboardController::class, 'storeClass'])->name('classes.store');

        // Clubs & Live Campus Broadcasts
        Route::get('/clubs', [AdminDashboardController::class, 'clubs'])->name('clubs.index');
        Route::post('/clubs', [AdminDashboardController::class, 'storeClub'])->name('clubs.store');
        Route::post('/streams', [AdminDashboardController::class, 'storeStream'])->name('streams.store');
        Route::patch('/streams/{stream}/end', [AdminDashboardController::class, 'endStream'])->name('streams.end');

        // Fees & Guardian Payments
        Route::get('/fees', [AdminDashboardController::class, 'fees'])->name('fees.index');
        Route::post('/fees', [AdminDashboardController::class, 'storeFeePayment'])->name('fees.store');

        Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/fee-balances.csv', [AdminReportController::class, 'feeBalances'])->name('reports.fees');
        Route::get('/reports/attendance.csv', [AdminReportController::class, 'attendanceSummary'])->name('reports.attendance');
    });

    Route::middleware('role:teacher')->prefix('teacher')->name('teacher.')->group(function () {
        Route::get('/dashboard', [TeacherDashboardController::class, 'index'])->name('dashboard');
        Route::get('/classes', [TeacherDashboardController::class, 'classes'])->name('classes.index');
        Route::get('/learners/{student}/insights', [TeacherDashboardController::class, 'learnerInsights'])->name('learners.insights');
        Route::get('/clubs', [TeacherDashboardController::class, 'clubs'])->name('clubs.index');

        Route::get('/check-ins', [TeacherDashboardController::class, 'checkIns'])->name('checkins.index');
        Route::post('/check-ins/attendance', [TeacherDashboardController::class, 'storeAttendance'])->name('checkins.attendance.store');
        Route::post('/progress-logs', [TeacherDashboardController::class, 'storeProgressLog'])->name('progress-logs.store');

        Route::get('/attendance', [TeacherAcademicController::class, 'attendance'])->name('attendance.index');
        Route::post('/attendance', [TeacherAcademicController::class, 'storeBulkAttendance'])->name('attendance.store');

        Route::get('/exams', [TeacherAcademicController::class, 'exams'])->name('exams.index');
        Route::post('/exams/preview', [TeacherAcademicController::class, 'previewExam'])->name('exams.preview');
        Route::post('/exams', [TeacherAcademicController::class, 'publishExam'])->name('exams.store');
        Route::post('/exams/grade-one-iq', [TeacherAcademicController::class, 'publishGradeOneIqExam'])->name('exams.grade-one-iq');
        Route::get('/exams/{exam}/pdf', [TeacherAcademicController::class, 'downloadExamPdf'])->name('exams.pdf');
        Route::post('/exams/{exam}/results', [TeacherAcademicController::class, 'storeResult'])->name('exams.results.store');

        Route::get('/activities', [TeacherAcademicController::class, 'activities'])->name('activities.index');
        Route::post('/activities', [TeacherAcademicController::class, 'storeActivity'])->name('activities.store');
        Route::post('/activities/{activity}/students/{student}/complete', [TeacherAcademicController::class, 'completeActivity'])->name('activities.complete');

        Route::get('/reports', [TeacherAcademicController::class, 'reports'])->name('reports.index');
        Route::get('/reports/{student}/csv', [TeacherAcademicController::class, 'exportLearnerReport'])->name('reports.csv');

        Route::get('/iep', [TeacherDashboardController::class, 'iep'])->name('iep.index');
        Route::post('/iep', [TeacherDashboardController::class, 'storeMilestone'])->name('iep.store');
        Route::patch('/iep/{milestone}', [TeacherDashboardController::class, 'updateMilestone'])->name('iep.update');
    });

    // =====================================================================
    // PARENT & STUDENT PLACEHOLDER ROUTES (Until Built)
    // =====================================================================
    Route::middleware('role:parent')->prefix('parent')->name('parent.')->group(function () {
        Route::get('/dashboard', [ParentDashboardController::class, 'index'])->name('dashboard');
        Route::get('/check-ins', [ParentDashboardController::class, 'checkIns'])->name('checkins.index');
        Route::post('/check-ins/{log}/reply', [ParentDashboardController::class, 'replyCheckIn'])->name('checkins.reply');
        Route::post('/check-ins/note', [ParentDashboardController::class, 'storeParentNote'])->name('checkins.note');
        Route::get('/iep', [ParentDashboardController::class, 'iep'])->name('iep.index');
        Route::get('/fees', [ParentDashboardController::class, 'fees'])->name('fees.index');
        Route::post('/fees/mpesa/stk-push', [MpesaController::class, 'stkPush'])->name('fees.mpesa.stk');
        Route::get('/fees/mpesa/status/{feePayment}', [MpesaController::class, 'status'])->name('fees.mpesa.status');
    });

    Route::middleware('role:student')->prefix('student')->name('student.')->group(function () {
        Route::get('/dashboard',                                   [StudentDashboardController::class, 'dashboard'])->name('dashboard');
        Route::post('/check-in',                                   [StudentDashboardController::class, 'checkIn'])->name('check-in');

        // Exams
        Route::get('/exams',                                       [StudentDashboardController::class, 'exams'])->name('exams');
        Route::get('/exams/{exam}',                                [StudentDashboardController::class, 'takeExam'])->name('exam.take');
        Route::post('/exams/{exam}/submit',                        [StudentDashboardController::class, 'submitExam'])->name('exam.submit');
        Route::get('/exams/{exam}/result',                         [StudentDashboardController::class, 'examResult'])->name('exam.result');

        // Activities
        Route::get('/activities',                                  [StudentDashboardController::class, 'activities'])->name('activities');
        Route::post('/activities/{activity}/complete',             [StudentDashboardController::class, 'completeActivity'])->name('activities.complete');

        // Clubs & Gazette
        Route::get('/clubs',                                       [StudentDashboardController::class, 'clubs'])->name('clubs');
        Route::get('/clubs/{club}',                                [StudentDashboardController::class, 'showClub'])->name('clubs.show');
        Route::post('/clubs/{club}/join',                          [StudentDashboardController::class, 'joinClub'])->name('clubs.join');
        Route::post('/clubs/challenges/{challenge}/hint',          [StudentDashboardController::class, 'requestHint'])->name('clubs.hint');
        Route::get('/gazette',                                     [StudentDashboardController::class, 'gazetteIndex'])->name('gazette.index');
        Route::post('/gazette',                                    [StudentDashboardController::class, 'submitGazette'])->name('gazette.store');

        // AAC Help & Communication Board
        Route::get('/iep',                                         [StudentDashboardController::class, 'aacHelp'])->name('iep');

    });
});

require __DIR__ . '/auth.php';
