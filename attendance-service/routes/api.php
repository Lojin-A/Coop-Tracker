<?php

use App\Http\Controllers\AttendanceController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth.token')->group(function () {

    // Student-only: a student acts on their own placement
    Route::middleware('role:student')->group(function () {
        Route::post('/check-in', [AttendanceController::class, 'checkIn']);
        Route::post('/check-out', [AttendanceController::class, 'checkOut']);
        Route::get('/attendance', [AttendanceController::class, 'myAttendance']);
    });

    // Supervisor-only: approving/marking absent a student's day.
    Route::middleware('role:supervisor')->group(function () {
        Route::put('/attendance/{id}', [AttendanceController::class, 'updateStatus']);
    });

    // Supervisor + coordinator: read access to a placement's records
    Route::middleware('role:supervisor,coordinator')->group(function () {
        Route::get('/placements/{id}/attendance', [AttendanceController::class, 'forPlacement']);
        Route::get('/stats/attendance', [AttendanceController::class, 'stats']);
    });

    // Student + supervisor + coordinator: a placement's hours summary
    Route::middleware('role:student,supervisor,coordinator')->group(function () {
        Route::get('/placements/{id}/hours', [AttendanceController::class, 'hoursForPlacement']);
    });

    // Coordinator-only: batch hours summary for dashboard, so it
    // doesn't have to call hours-for-placement once per student.
    Route::middleware('role:coordinator')->group(function () {
        Route::get('/stats/hours', [AttendanceController::class, 'hoursSummary']);
    });
});
