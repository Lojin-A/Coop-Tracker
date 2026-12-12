<?php

use App\Http\Controllers\AttendanceController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth.token')->group(function () {

    // Student-only: a student acts on their own placement, taken from their
    // own verified token (see AttendanceController).
    Route::middleware('role:student')->group(function () {
        Route::post('/check-in', [AttendanceController::class, 'checkIn']);
        Route::post('/check-out', [AttendanceController::class, 'checkOut']);
        Route::get('/attendance', [AttendanceController::class, 'myAttendance']);
    });

    // Supervisor-only: approving/marking absent a student's day.
    Route::middleware('role:supervisor')->group(function () {
        Route::put('/attendance/{id}', [AttendanceController::class, 'updateStatus']);
    });

    // Supervisor + coordinator: read access to a placement's records,
    // and overall pending/weekly stats.
    Route::middleware('role:supervisor,coordinator')->group(function () {
        Route::get('/placements/{id}/attendance', [AttendanceController::class, 'forPlacement']);
        Route::get('/stats/attendance', [AttendanceController::class, 'stats']);
    });

    // Student + supervisor + coordinator: a placement's hours summary. The
    // PWA needs this for a student to see their own hours, so students are
    // allowed too — hoursForPlacement() itself checks a student can only
    // ever request their own placement_id, not anyone else's.
    Route::middleware('role:student,supervisor,coordinator')->group(function () {
        Route::get('/placements/{id}/hours', [AttendanceController::class, 'hoursForPlacement']);
    });

    // Coordinator-only: batch hours summary for Shahad's dashboard, so it
    // doesn't have to call hours-for-placement once per student.
    Route::middleware('role:coordinator')->group(function () {
        Route::get('/stats/hours', [AttendanceController::class, 'hoursSummary']);
    });
});
