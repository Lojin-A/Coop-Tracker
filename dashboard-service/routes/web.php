<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReminderController;

// ---------- Login (handled by the auth service) ----------

Route::get('/login', function () {
    return redirect(config('services.auth.url') . '/login?redirect=' . url('/auth/callback'));
})->name('login');

Route::get('/auth/callback', function (Request $request) {
    $response = Http::timeout(30)
        ->withToken($request->token)
        ->acceptJson()
        ->get(config('services.auth.url') . '/api/me');

    if ($response->failed()) {
        return redirect('/login');
    }

    session([
        'token' => $request->token,
        'user'  => $response->json(),
    ]);

    return redirect('/');
});

Route::get('/logout', function () {
    session()->flush();

    return redirect(config('services.auth.url') . '/logout?redirect=' . urlencode(url('/login')));
});

// ---------- Language switch ----------

Route::get('/lang/{locale}', function ($locale) {
    if (in_array($locale, ['en', 'ar'])) {
        session(['locale' => $locale]);
    }

    return back();
})->name('lang');

// ---------- Dashboards (need a logged-in user) ----------

Route::middleware([
    \App\Http\Middleware\EnsureLoggedIn::class,
    \App\Http\Middleware\SetLocale::class,
])->group(function () {

    // the front door: send each user to their own dashboard
    Route::get('/', function () {
        $role = session('user')['role'] ?? 'coordinator';

        return redirect('/' . $role);
    });

    Route::get('/coordinator', [DashboardController::class, 'coordinator'])
        ->middleware(\App\Http\Middleware\EnsureRole::class . ':coordinator');

    Route::get('/supervisor', [DashboardController::class, 'supervisor'])
        ->middleware(\App\Http\Middleware\EnsureRole::class . ':supervisor');

    Route::get('/student', [DashboardController::class, 'student'])
        ->middleware(\App\Http\Middleware\EnsureRole::class . ':student');

    Route::post('/reminders', [ReminderController::class, 'send'])->name('reminders.send');
            
            Route::get('/debug', function () {
        $t = session('token');

        return [
            'list'   => Http::withToken($t)->acceptJson()
                ->get(config('services.auth.url') . '/api/placements')->json('data', [])[0] ?? null,
            'single' => Http::withToken($t)->acceptJson()
                ->get(config('services.auth.url') . '/api/placements/1')->json(),
            'me'     => Http::withToken($t)->acceptJson()
                ->get(config('services.auth.url') . '/api/me')->json(),
        ];
    });
});