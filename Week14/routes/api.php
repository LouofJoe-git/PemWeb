<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\KioskController;
use App\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

// Endpoint Publik untuk Login & Mendapatkan Token JWT (Task 01)
Route::post('/login', [AuthController::class, 'login'])->name('api.login');

// Endpoint Terproteksi JWT Middleware (Task 02)
Route::middleware('jwt.auth')->group(function () {
    Route::get('/me', [AuthController::class, 'me'])->name('api.me');
    Route::apiResource('orders', OrderController::class);
    Route::apiResource('kiosks', KioskController::class)->only(['index', 'show', 'update']);
});
