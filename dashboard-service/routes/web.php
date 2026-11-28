<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReminderController;

Route::get('/', [DashboardController::class, 'coordinator']);
Route::get('/supervisor', [DashboardController::class, 'supervisor']);
Route::get('/student', [DashboardController::class, 'student']);
Route::post('/reminders', [ReminderController::class, 'send'])->name('reminders.send');