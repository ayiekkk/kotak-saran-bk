<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\DivisionController;
use App\Http\Controllers\RecapController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Halaman publik
Route::get('/panel-admin-akses', [AuthController::class, 'login'])
    ->name('login');

Route::get('/', function () {
    return Inertia::render('Public/Report/Create');
})->name('public.report.create');

// Halaman khusus admin
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [AuthController::class, 'dashboard'])
        ->name('dashboard');

    Route::prefix('division')->group(function () {
        Route::get('/', [DivisionController::class, 'index'])->name('index');
    });

    Route::prefix('recap')->group(function () {
        Route::get('/', [RecapController::class, 'index']);
    });

    Route::prefix('report')->group(function () {
        Route::get('/', [ReportController::class, 'index']);
        Route::get('/mailbox', [ReportController::class, 'mailbox']);
    });
});
