
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\LectureController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Homework1\LectureController as Homework1LectureController;
use App\Http\Controllers\Homework1\AttendanceController as Homework1AttendanceController;

// ========================================
// SHARED LOGIN AND LOGOUT
// ========================================

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/login', [AuthController::class, 'showLogin'])
    ->name('login');

Route::post('/login', [AuthController::class, 'login'])
    ->name('login.post');

Route::post('/logout', [AuthController::class, 'logout'])
    ->name('logout');


// ========================================
// HOMEWORK 1 - FAKE DATA
// ========================================

// Manager and Employee
Route::middleware('role:manager,employee')
    ->prefix('hw1')
    ->group(function () {

        Route::get('/lectures', [Homework1LectureController::class, 'index']);
        Route::get('/lectures/{id}', [Homework1LectureController::class, 'show']);
        Route::post('/lectures', [Homework1LectureController::class, 'store']);
        Route::put('/lectures/{id}', [Homework1LectureController::class, 'update']);

        Route::get('/attendances', [Homework1AttendanceController::class, 'index']);
        Route::get('/attendances/{id}', [Homework1AttendanceController::class, 'show']);
        Route::post('/attendances', [Homework1AttendanceController::class, 'store']);
        Route::put('/attendances/{id}', [Homework1AttendanceController::class, 'update']);
    });

// Manager Only
Route::middleware('role:manager')
    ->group(function () {

        Route::delete('/hw1/lectures/{id}', [Homework1LectureController::class, 'destroy']);
        Route::delete('/hw1/attendances/{id}', [Homework1AttendanceController::class, 'destroy']);
    });


// ========================================
// HOMEWORK 4 - SOFT DELETES
// ========================================

// Only authenticated managers can access the trash,
// restore records, or permanently delete records.

Route::middleware(['auth', 'verify.session', 'role:manager'])
    ->group(function () {

        // Lecture Trash
        Route::get('/lectures/trash', [LectureController::class, 'trash'])
            ->name('lectures.trash');

        Route::patch('/lectures/{id}/restore', [LectureController::class, 'restore'])
            ->whereNumber('id')
            ->name('lectures.restore');

        Route::delete('/lectures/{id}/force-delete', [LectureController::class, 'forceDelete'])
            ->whereNumber('id')
            ->name('lectures.forceDelete');

        // Attendance Trash
        Route::get('/attendances/trash', [AttendanceController::class, 'trash'])
            ->name('attendances.trash');

        Route::patch('/attendances/{id}/restore', [AttendanceController::class, 'restore'])
            ->whereNumber('id')
            ->name('attendances.restore');

        Route::delete('/attendances/{id}/force-delete', [AttendanceController::class, 'forceDelete'])
            ->whereNumber('id')
            ->name('attendances.forceDelete');
    });


// ========================================
// HOMEWORK 2 - MYSQL CRUD
// ========================================

// Database-authenticated managers and employees
Route::middleware(['auth', 'verify.session', 'role:manager,employee'])
    ->group(function () {

        // Lecture CRUD
        Route::resource('lectures', LectureController::class)
            ->except(['destroy']);

        // HW4 - Attendance Statistics (Advanced Query Builder)
        Route::get('/attendances/statistics', [AttendanceController::class, 'statistics'])
            ->name('attendances.statistics');

        // Attendance CRUD
        Route::resource('attendances', AttendanceController::class)
            ->except(['destroy']);
    });

// Only database-authenticated managers can delete
Route::middleware(['auth', 'verify.session', 'role:manager'])
    ->group(function () {

        Route::delete('/lectures/{id}', [LectureController::class, 'destroy'])
            ->name('lectures.destroy');

        Route::delete('/attendances/{id}', [AttendanceController::class, 'destroy'])
            ->name('attendances.destroy');
    });


// ========================================
// DASHBOARD
// ========================================

Route::get('/dashboard', function () {
    return view('dashboard', [
        'lectureCount' => \App\Models\Lecture::count(),
        'attendanceCount' => \App\Models\Attendance::count(),
        'studentCount' => \App\Models\Student::count(),
    ]);
})->middleware(['auth', 'verify.session', 'role:manager,employee'])
    ->name('dashboard');

    