<?php

use App\Http\Controllers\CompanyController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PlacementController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\SupervisorController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\App;

// The site root sends visitors to the login page
Route::redirect('/', '/login');

// Language switcher: remembers the choice in the session (only en and ar are allowed)
Route::get('/lang/{locale}', function ($locale) {
    abort_unless(in_array($locale, ['en', 'ar']), 400);
    session(['locale' => $locale]);
    App::setLocale($locale);

    return back();
});

// Login, logout and student sign up from laravel/ui; password reset and email verification are disabled
Auth::routes(['reset' => false, 'verify' => false]);

// Second logout route as GET: the other services (attendance, dashboard) cannot send
// a POST with our CSRF token, so they send the browser here with a normal link
Route::get('/logout', [\App\Http\Controllers\Auth\LoginController::class, 'logoutFromService'])->name('logout.get');

// Same logout under the name the attendance service calls (/sso/logout)
Route::get('/sso/logout', [\App\Http\Controllers\Auth\LoginController::class, 'logoutFromService']);

// Coordinator only. Defined first so /placements/create is not read as /placements/{placement}
Route::middleware(['auth', 'role:coordinator'])->group(function () {
    Route::resource('companies', CompanyController::class)->except('show');
    Route::resource('placements', PlacementController::class)->except(['index', 'show']);
    Route::resource('supervisors', SupervisorController::class)->only(['index', 'create', 'store']);
});

// Any logged-in user; the controller and policy filter what each role sees
Route::middleware('auth')->group(function () {
    Route::get('/home', [HomeController::class, 'index'])->name('home');
    // Coordinator sees all students; a supervisor is sent to their own students (see StudentController)
    Route::get('/students', [StudentController::class, 'index']);
    Route::resource('placements', PlacementController::class)->only(['index', 'show']);
});