<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SectionController;
use App\Http\Controllers\StudentController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Sections
    Route::apiResource('sections', SectionController::class);

    // Students (nested under section)
    Route::get('/sections/{section}/students', [StudentController::class, 'index']);
    Route::post('/sections/{section}/students', [StudentController::class, 'store']);
    Route::put('/sections/{section}/students/{student}', [StudentController::class, 'update']);
    Route::delete('/sections/{section}/students/{student}', [StudentController::class, 'destroy']);
    Route::post('/sections/{section}/students/import', [StudentController::class, 'importExcel']);

    // Attendance
    Route::get('/sections/{section}/attendance', [AttendanceController::class, 'getByDate']);
    Route::post('/sections/{section}/attendance', [AttendanceController::class, 'saveBulk']);
    Route::get('/sections/{section}/attendance/summary', [AttendanceController::class, 'summary']);
    Route::get('/sections/{section}/attendance/dates', [AttendanceController::class, 'dates']);
    Route::get('/sections/{section}/attendance/export', [AttendanceController::class, 'export']);
});
