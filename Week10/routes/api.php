<?php

use App\Http\Controllers\KioskController;
use App\Http\Controllers\OrderController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - Cepatik Cloud Printing Kiosk (Week 10: RESTful API)
|--------------------------------------------------------------------------
| Implementasi Pertemuan 10 - Task 03: Build RESTful API
| Endpoint yang disediakan oleh Route::apiResource('orders', OrderController::class):
| - GET    /api/orders          -> OrderController@index   (200 OK)
| - POST   /api/orders          -> OrderController@store   (201 Created / 422 Validation Error)
| - GET    /api/orders/{order}  -> OrderController@show    (200 OK / 404 Not Found)
| - PUT    /api/orders/{order}  -> OrderController@update  (200 OK / 422 Validation Error)
| - PATCH  /api/orders/{order}  -> OrderController@update  (200 OK / 422 Validation Error)
| - DELETE /api/orders/{order}  -> OrderController@destroy (200 OK)
*/

Route::apiResource('orders', OrderController::class);
Route::apiResource('kiosks', KioskController::class)->only(['index', 'show', 'update']);
