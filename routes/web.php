<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LectureController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Homework1\LectureController as Homework1LectureController;
use App\Http\Controllers\Homework1\AttendanceController as Homework1AttendanceController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/lectures', [LectureController::class, 'index']);
Route::get('/lectures/{id}', [LectureController::class, 'show']);
Route::post('/lectures', [LectureController::class, 'store']);
Route::put('/lectures/{id}', [LectureController::class, 'update']);
Route::delete('/lectures/{id}', [LectureController::class, 'destroy']);
Route::get('/attendances', [AttendanceController::class, 'index']);
Route::get('/attendances/{id}', [AttendanceController::class, 'show']);
Route::post('/attendances', [AttendanceController::class, 'store']);
Route::put('/attendances/{id}', [AttendanceController::class, 'update']);
Route::delete('/attendances/{id}', [AttendanceController::class, 'destroy']);
Route::get('/hw1/lectures', [Homework1LectureController::class, 'index']);
Route::get('/hw1/attendances', [Homework1AttendanceController::class, 'index']);
Route::get('/hw1/lectures/{id}', [Homework1LectureController::class, 'show']);
Route::post('/hw1/lectures', [Homework1LectureController::class, 'store']);
Route::put('/hw1/lectures/{id}', [Homework1LectureController::class, 'update']);
Route::delete('/hw1/lectures/{id}', [Homework1LectureController::class, 'destroy']);
Route::get('/hw1/attendances/{id}', [Homework1AttendanceController::class, 'show']);
Route::post('/hw1/attendances', [Homework1AttendanceController::class, 'store']);
Route::put('/hw1/attendances/{id}', [Homework1AttendanceController::class, 'update']);
Route::delete('/hw1/attendances/{id}', [Homework1AttendanceController::class, 'destroy']);