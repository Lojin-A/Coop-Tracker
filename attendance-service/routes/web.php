<?php

use App\Http\Controllers\AttendanceController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;

// 1) Login: send the visitor to login page
Route::get('/login', function () {
    // if there too many login requests, stop redirecting to auth and show a plain error
    if (session('login_attempts', 0) >= 3) {
        return response()->view('errors.login-failed', [], 503);
    }

    return redirect(config('services.auth_placements.url') . '/login?redirect=' . url('/auth/callback'));
})->name('login');

// Resets the loop guard above and tries again.
Route::get('/login/retry', function () {
    session()->forget('login_attempts');
    return redirect('/login');
})->name('login.retry');

// 2) redirects back with token afterlogin.
Route::get('/auth/callback', function (Request $request) {
    $token = $request->query('token');

    $response = Http::withToken($token)
        ->acceptJson()
        ->timeout(30)
        ->get(config('services.auth_placements.url') . '/api/me');

    if ($response->failed()) {
        // Count this failure so /login's guard above can stop the loop
        session(['login_attempts' => session('login_attempts', 0) + 1]);
        return redirect('/login');
    }

    // A real login succeeded so clear any failure count from earlier tries.
    session()->forget('login_attempts');

    // Company name for the page header /api/placements 
    $placements = Http::withToken($token)
        ->acceptJson()
        ->timeout(30)
        ->get(config('services.auth_placements.url') . '/api/placements');

    $companies = collect($placements->json('data') ?? $placements->json())
        ->pluck('company_name')
        ->unique()
        ->values();

    $companyName = $companies->count() === 1 ? $companies->first() : null;

    session([
        'token' => $token,
        'user' => array_merge($response->json(), ['company_name' => $companyName]),
    ]);

    return match ($response->json('role')) {
        'student' => redirect('/attendance/student'),
        'supervisor' => redirect('/attendance/supervisor'),
        default => redirect('/'),
    };
});

// 3) Logout
Route::get('/logout', function () {
    session()->flush();

    return redirect(
        config('services.auth_placements.url') . '/logout?redirect=' . url('/auth/callback')
    );
});

// Local logout: clear only this service's session, then continue to the next service
Route::get('/logout-local', function (\Illuminate\Http\Request $request) {
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->away($request->query('next'));
});

Route::get('/', function () {
    if (! session('token')) {
        return redirect('/login');
    }

    return match (session('user')['role'] ?? null) {
        'student' => redirect('/attendance/student'),
        'supervisor' => redirect('/attendance/supervisor'),
        default => redirect('/login'),
    };
});

// Language switcher 
Route::get('/lang/{locale}', function ($locale) {
    abort_unless(in_array($locale, ['en', 'ar']), 400);
    session(['locale' => $locale]);
    $previous = url()->previous();
    $parts = parse_url($previous);
    parse_str($parts['query'] ?? '', $query);
    unset($query['lang']);
    $clean = ($parts['path'] ?? '/') . (count($query) ? '?' . http_build_query($query) : '');

    return redirect($clean);
})->name('lang.switch');

// Everything below here requires a real, verified session 
Route::middleware('web.session')->group(function () {
    Route::get('/attendance/supervisor', [AttendanceController::class, 'supervisorView']);
    Route::get('/attendance/student', [AttendanceController::class, 'studentView']);

    // Supervisor's decision forms
    Route::post('/attendance/{id}/status', [AttendanceController::class, 'webUpdateStatus']);

    // Student's excuse submission form.
    Route::post('/attendance/{id}/excuse', [AttendanceController::class, 'submitExcuse']);

    // Student's check-in / check-out buttons.
    Route::post('/attendance/check-in', [AttendanceController::class, 'webCheckIn']);
    Route::post('/attendance/check-out', [AttendanceController::class, 'webCheckOut']);
});
