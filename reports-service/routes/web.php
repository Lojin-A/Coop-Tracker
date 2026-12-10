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

        // Ask Jana's auth-service who this token belongs to (GET /api/me)
        $client = \App\Services\AuthServiceClient::withToken($token);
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

    // TEMP - delete after testing step 46
    Route::get('/test-auth-client', function (\App\Services\AuthServiceClient $auth) {
        return [
            'me'              => $auth->me(),
            'placement_ids'   => $auth->placementIds(),
            'count'           => count($auth->placements()),
            'first_placement' => $auth->placements()[0] ?? null,
            'session_user'    => session('user'),
        ];
    });

});

