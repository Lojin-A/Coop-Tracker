<?php

use App\Http\Controllers\AttendanceController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;

// 1) Login: send the visitor to Jana's real login page, telling it to come
// back to our own /auth/callback once they're signed in.
Route::get('/login', function () {
    // Loop guard: if we've already bounced back from a failed callback a
    // few times in a row, stop redirecting to auth and show a plain error
    // instead of letting the browser spin forever (ERR_TOO_MANY_REDIRECTS).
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

// 2) Jana's page redirects back here with ?token=... after a real login.
// We verify it's genuine via her own /api/me (never trust a token blindly),
// store it in our session, then send the user straight to their own page.
Route::get('/auth/callback', function (Request $request) {
    $token = $request->query('token');

    $response = Http::withToken($token)
        ->acceptJson()
        ->timeout(30)
        ->get(config('services.auth_placements.url') . '/api/me');

    if ($response->failed()) {
        // Count this failure so /login's guard above can stop the loop
        // after a few tries instead of bouncing forever.
        session(['login_attempts' => session('login_attempts', 0) + 1]);
        return redirect('/login');
    }

    // A real login succeeded — clear any failure count from earlier tries.
    session()->forget('login_attempts');

    session([
        'token' => $token,
        'user' => $response->json(),
    ]);

    return match ($response->json('role')) {
        'student' => redirect('/attendance/student'),
        'supervisor' => redirect('/attendance/supervisor'),
        default => redirect('/'),
    };
});

// 3) Logout. Clearing our own session isn't enough on its own — Jana's
// login page re-authenticates anyone whose browser still holds her live
// session cookie, so without this, "logout" looked like it did nothing.
// Her new GET /sso/logout clears her side too (session + Sanctum tokens),
// then sends the browser to her real login form. We forward our own
// callback URL as ?redirect=, so if the person logs back in, Jana sends
// them straight back into this app with a fresh token.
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

// Language switcher — from the slides' localization pattern.
Route::get('/lang/{locale}', function ($locale) {
    abort_unless(in_array($locale, ['en', 'ar']), 400);
    session(['locale' => $locale]);

    // Strip any leftover ?lang= from the page we're bouncing back to.
    // Without this, if that page was reached via a cross-service link
    // carrying its own ?lang=, SetLocale would reread that stale value
    // on this very next request and immediately undo the toggle.
    $previous = url()->previous();
    $parts = parse_url($previous);
    parse_str($parts['query'] ?? '', $query);
    unset($query['lang']);
    $clean = ($parts['path'] ?? '/') . (count($query) ? '?' . http_build_query($query) : '');

    return redirect($clean);
})->name('lang.switch');

// Everything below here requires a real, verified session (see
// RequireWebSession) — no more dummy placement_id/token query strings.
Route::middleware('web.session')->group(function () {
    Route::get('/attendance/supervisor', [AttendanceController::class, 'supervisorView']);
    Route::get('/attendance/student', [AttendanceController::class, 'studentView']);

    // Supervisor's decision forms (approve / mark absent / edit a previous decision).
    Route::post('/attendance/{id}/status', [AttendanceController::class, 'webUpdateStatus']);

    // Student's excuse submission form.
    Route::post('/attendance/{id}/excuse', [AttendanceController::class, 'submitExcuse']);

    // Student's check-in / check-out buttons.
    Route::post('/attendance/check-in', [AttendanceController::class, 'webCheckIn']);
    Route::post('/attendance/check-out', [AttendanceController::class, 'webCheckOut']);
});
