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
    return redirect('/login');
});


Route::middleware([\App\Http\Middleware\EnsureLoggedIn::class])->group(function () {

    Route::get('/',           [DashboardController::class, 'coordinator']);
    Route::get('/supervisor', [DashboardController::class, 'supervisor']);
    Route::get('/student',    [DashboardController::class, 'student']);
    Route::post('/reminders', [ReminderController::class, 'send'])->name('reminders.send');

});