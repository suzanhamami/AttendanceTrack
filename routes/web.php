<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\LectureController;
use App\Http\Middleware\CheckModule4Department;
use App\Http\Middleware\RequireModule4Student;
use App\Models\Attendance;
use App\Models\Lecture;
use App\Models\Student;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

$staffMiddleware = [
    'auth',
    'verify.session',
    'role:admin,manager,employee',
    CheckModule4Department::class,
];

Route::middleware($staffMiddleware)->where(['id' => '[0-9]+', 'lecture' => '[0-9]+', 'attendance' => '[0-9]+'])->group(function () {
    Route::middleware('role:admin,manager')->group(function () {
        Route::get('/lectures/trash', [LectureController::class, 'trash'])->name('lectures.trash');
        Route::patch('/lectures/{id}/restore', [LectureController::class, 'restore'])->name('lectures.restore');
        Route::delete('/lectures/{id}/force-delete', [LectureController::class, 'forceDelete'])->name('lectures.forceDelete');
        Route::delete('/lectures/{id}', [LectureController::class, 'destroy'])->name('lectures.destroy');

        Route::get('/attendances/trash', [AttendanceController::class, 'trash'])->name('attendances.trash');
        Route::patch('/attendances/{id}/restore', [AttendanceController::class, 'restore'])->name('attendances.restore');
        Route::delete('/attendances/{id}/force-delete', [AttendanceController::class, 'forceDelete'])->name('attendances.forceDelete');
        Route::delete('/attendances/{id}', [AttendanceController::class, 'destroy'])->name('attendances.destroy');
        Route::get('/attendances/statistics', [AttendanceController::class, 'statistics'])->name('attendances.statistics');
        Route::get('/attendances/absence-report', [AttendanceController::class, 'absenceReport'])->name('attendances.absence-report');
    });

    Route::resource('lectures', LectureController::class)->except('destroy');
    Route::resource('attendances', AttendanceController::class)->except('destroy');

    Route::get('/dashboard', function () {
        return view('dashboard', [
            'lectureCount' => Lecture::count(),
            'attendanceCount' => Attendance::count(),
            'studentCount' => Student::count(),
        ]);
    })->name('dashboard');
});

Route::middleware(['auth', 'verify.session', 'role:student', RequireModule4Student::class])
    ->prefix('my')
    ->name('student.')
    ->where(['lecture' => '[0-9]+', 'attendance' => '[0-9]+'])
    ->group(function () {
        Route::resource('lectures', LectureController::class)->only(['index', 'show']);
        Route::resource('attendances', AttendanceController::class)->only(['index', 'show']);
    });
