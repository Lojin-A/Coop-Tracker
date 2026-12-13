<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\App;
use Illuminate\Http\Request;
use App\Http\Controllers\WeeklyReportController;
use App\Http\Controllers\EvaluationController;
use App\Services\AuthServiceClient;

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

    // Ask Jana's auth-service who this token belongs to (GET /api/me)
    $client = AuthServiceClient::withToken($token);
    $me = $client->me();

    if (! $me) {
        abort(503, 'Could not verify login with auth-service.');
    }

    // Company name: only when all the user's placements are in ONE company
    $companies = array_values(array_unique(array_column($client->placements(), 'company_name')));
    $companyName = count($companies) === 1 ? $companies[0] : null;

    $request->session()->regenerate();

    session([
        'token' => $token,
        'user'  => [
            'id'           => $me['id'],
            'name'         => $me['name'],
            'role'         => $me['role'],
            'placement_id' => $me['placement_id'] ?? null,
            'company_name' => $companyName,
        ],
    ]);
    // Keep the language the user chose in the teammate's service
    if (in_array($request->query('lang'), ['en', 'ar'])) {
        session(['locale' => $request->query('lang')]);
    }

    return redirect()->intended('/reports');
});

// 3) Logout: clear my session, then log out of Jana's service too (her /sso/logout),
//    otherwise her open session logs the user straight back in.
Route::post('/logout', function (Request $request) {
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    $callback = url('/auth/callback');

    return redirect()->away(
        config('services.auth_service.url') . '/sso/logout?redirect=' . urlencode($callback)
    );
});

// Local logout: clear only this service's session, then
// continue to the next service
Route::get('/logout-local', function (\Illuminate\Http\Request $request) {
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->away($request->query('next'));
});

// All my pages (logged-in users only)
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
