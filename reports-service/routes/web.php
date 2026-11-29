<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\App;
use App\Http\Controllers\WeeklyReportController;
use App\Http\Controllers\EvaluationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\ConnectionException;


Route::get('/', function () {
    return view('welcome');
});

// Language switch
Route::get('/lang/{locale}', function ($locale) {
    abort_unless(in_array($locale, ['en', 'ar']), 400);
    session(['locale' => $locale]);
    App::setLocale($locale);
    return back();
});

// TEMPORARY for testing only — delete before submission
Route::get('/dev-login/{role}', function ($role) {
    abort_unless(in_array($role, ['student', 'supervisor', 'coordinator']), 400);
    session(['user' => [
        'id' => 1,
        'name' => 'Test '.$role,
        'role' => $role,
        'placement_id' => 1,
    ]]);
    return redirect('/reports');
});

// TEMPORARY for testing only — delete before submission
Route::get('/dev-logout', function () {
    session()->forget('user');
    return redirect('/reports');
});

// ===== Login through Jana's auth-service (Phase 7) =====

// 1) Send the user to Jana's login page, telling it where to come back
Route::get('/login', function () {
    $callback = url('/auth/callback');

    return redirect()->away(
        config('services.auth_service.url') . '/login?redirect=' . urlencode($callback)
    );
})->name('login');

// 2) Jana sends the user back here with ?token=...
Route::get('/auth/callback', function (Request $request) {
    $token = $request->query('token');

    if (! $token) {
        return redirect('/login');
    }

    try {
        $response = Http::withToken($token)
            ->acceptJson()
            ->timeout(5)
            ->get(config('services.auth_service.url') . '/api/me');
    } catch (ConnectionException $e) {
        abort(503, 'Auth service is not running.');
    }

    if ($response->failed()) {
        return redirect('/login');
    }

    // Works whether /api/me is wrapped in "data" or not
    $me = $response->json('data') ?? $response->json();

    $request->session()->regenerate();

    session([
        'token' => $token,
        'user'  => [
            'id'           => $me['id'],
            'name'         => $me['name'],
            'role'         => $me['role'],
            'placement_id' => $me['placement_id'] ?? null,
        ],
    ]);

    return redirect()->intended('/reports');
});

// 3) Logout
Route::get('/logout', function (Request $request) {
    $request->session()->flush();

    return redirect('/login');
});

// All my pages go here (Phase 4)
Route::middleware(['locale', 'logged.in'])->group(function () {

    // Weekly reports
    Route::get('/reports', [WeeklyReportController::class, 'index']);        // list (by role)
    Route::post('/reports', [WeeklyReportController::class, 'store']);       // student submits
    Route::get('/reports/{id}', [WeeklyReportController::class, 'show']);    // review page
    Route::put('/reports/{id}', [WeeklyReportController::class, 'update']);  // supervisor feedback

    // Final evaluation
    Route::get('/evaluations', [EvaluationController::class, 'index']);
    Route::get('/evaluations/create/{placement}', [EvaluationController::class, 'create']);
    Route::post('/evaluations', [EvaluationController::class, 'store']);
    Route::get('/evaluations/{id}', [EvaluationController::class, 'show']);
    Route::get('/evaluations/{id}/edit', [EvaluationController::class, 'edit']);
    Route::put('/evaluations/{id}', [EvaluationController::class, 'update']);

});

