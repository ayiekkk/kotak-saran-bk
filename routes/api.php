<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DivisionController;
use App\Http\Controllers\Api\RecapController;
use App\Http\Controllers\Api\ReportController;
use Illuminate\Support\Facades\Route;

// ==========================================
// PUBLIC ROUTES
// ==========================================

// Authentication
Route::post('/login', [AuthController::class, 'login']);

// Public report submission
Route::post('/reports', [ReportController::class, 'store']);

Route::get('/divisions', [DivisionController::class, 'index']);

// ==========================================
// PROTECTED ROUTES
// ==========================================

Route::middleware('auth:sanctum')->group(function () {

    // Authentication
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // Reports
    Route::get('/mailbox/reports', [ReportController::class, 'mailbox']);
    Route::get('/reports', [ReportController::class, 'index']);
    Route::get('/reports/{report}', [ReportController::class, 'show']);
    Route::patch(
    '/reports/{report}/division',
    [ReportController::class, 'updateDivision']
);

    Route::patch('/reports/{report}/accept', [ReportController::class, 'accept']);
    Route::delete('/reports/{report}/reject', [ReportController::class, 'reject']);

    // Divisions
    Route::post('/divisions', [DivisionController::class, 'store']);
    Route::patch('/divisions/{id}', [DivisionController::class, 'update']);
    Route::delete('/divisions/{id}', [DivisionController::class, 'destroy']);

    // Recaps
    Route::post('/recaps/export', [RecapController::class, 'export']);
    Route::get('/recaps', [RecapController::class, 'index']);
    Route::get('/recaps/{recap}', [RecapController::class, 'show']);

    Route::get('/recap-divisions/{recapDivision}/download', [RecapController::class, 'download']);
});