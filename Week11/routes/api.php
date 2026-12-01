<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\KioskController;
use App\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - Cepatik Cloud Printing Kiosk (Week 11: JWT Authentication)
|--------------------------------------------------------------------------
| Task 01: Implement JWT Login
| - POST /api/login -> AuthController@login (Publik, menerbitkan JWT access_token)
|
| Task 02: Protect API dengan JWT Middleware (`jwt.auth`)
| - GET    /api/me            -> AuthController@me
| - GET    /api/orders        -> OrderController@index   (200 OK jika token valid, 401 jika tidak)
| - POST   /api/orders        -> OrderController@store   (201 Created / 422 / 401)
| - GET    /api/orders/{id}   -> OrderController@show    (200 OK / 404 / 401)
| - PUT    /api/orders/{id}   -> OrderController@update  (200 OK / 422 / 401)
| - DELETE /api/orders/{id}   -> OrderController@destroy (200 OK / 404 / 401)
| - GET/PUT /api/kiosks       -> KioskController
*/

// Endpoint Publik untuk Login & Mendapatkan Token JWT (Task 01)
Route::post('/login', [AuthController::class, 'login'])->name('api.login');

// Endpoint Terproteksi JWT Middleware (Task 02)
Route::middleware('jwt.auth')->group(function () {
    Route::get('/me', [AuthController::class, 'me'])->name('api.me');
    Route::apiResource('orders', OrderController::class);
    Route::apiResource('kiosks', KioskController::class)->only(['index', 'show', 'update']);
});
