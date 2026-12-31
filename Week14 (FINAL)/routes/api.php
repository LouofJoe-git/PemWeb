<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\KioskController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->name('api.login');
Route::get('/orders/track/{ticketCode}', [OrderController::class, 'track'])->name('api.orders.track');

Route::post('/payments/create', [PaymentController::class, 'create'])->name('api.payments.create');
Route::get('/payments/{ticketCode}/status', [PaymentController::class, 'status'])->name('api.payments.status');
Route::post('/payments/{ticketCode}/confirm-demo', [PaymentController::class, 'confirmDemo'])->name('api.payments.confirm_demo');
Route::post('/payment/callback', [PaymentController::class, 'callback'])->name('api.payment.callback');

Route::get('/chat/messages', [ChatController::class, 'userMessages'])->name('api.chat.messages');
Route::post('/chat/messages', [ChatController::class, 'userSend'])->name('api.chat.send');

Route::get('/reviews', [ReviewController::class, 'index'])->name('api.reviews.index');
Route::post('/reviews', [ReviewController::class, 'store'])->name('api.reviews.store');

Route::middleware('jwt.auth')->group(function () {
    Route::middleware('jwt.role:super_admin,operator')->group(function () {
        Route::get('/me', [AuthController::class, 'me'])->name('api.me');
        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
        Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::match(['put', 'patch'], '/orders/{order}', [OrderController::class, 'update'])->name('orders.update');
        Route::get('/kiosks', [KioskController::class, 'index'])->name('kiosks.index');
        Route::get('/kiosks/{kiosk}', [KioskController::class, 'show'])->name('kiosks.show');
        Route::match(['put', 'patch'], '/kiosks/{kiosk}', [KioskController::class, 'update'])->name('kiosks.update');
        Route::get('/admin/chats', [ChatController::class, 'adminThreads'])->name('api.admin.chats');
        Route::get('/admin/chats/{sessionId}', [ChatController::class, 'adminThreadMessages'])->name('api.admin.chats.show');
        Route::post('/admin/chats/{sessionId}/reply', [ChatController::class, 'adminReply'])->name('api.admin.chats.reply');
    });

    Route::middleware('jwt.role:super_admin')->group(function () {
        Route::delete('/orders/{order}', [OrderController::class, 'destroy'])->name('orders.destroy');
        Route::delete('/reviews/{id}', [ReviewController::class, 'destroy'])->name('api.reviews.destroy');
    });
});
