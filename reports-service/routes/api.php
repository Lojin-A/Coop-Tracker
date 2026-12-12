<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CertificateSoapController;
use App\Http\Controllers\ReportApiController;
use App\Http\Controllers\EvaluationApiController;

Route::get('/ping', function () {
    return response()->json(['message' => 'API is alive']);
});

// SOAP certificate (Ch07): the token travels inside the SOAP Header, so no auth.token here
Route::post('/soap/certificate', [CertificateSoapController::class, 'handle']);

// Reports & Evaluation API (request #7) — every call needs a valid token from Jana's service
Route::middleware('auth.token')->group(function () {
    Route::get('/reports/late', [ReportApiController::class, 'late']);
    Route::get('/reports', [ReportApiController::class, 'index']);
    Route::get('/placements/{id}/reports', [ReportApiController::class, 'byPlacement']);
    Route::get('/placements/{id}/evaluation', [EvaluationApiController::class, 'byPlacement']);
});
