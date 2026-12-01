<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\CetakController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KioskController;
use App\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Cepatik Cloud Printing Kiosk (Week 10: Controller CRUD, Validation & API)
|--------------------------------------------------------------------------
| Kontrak Route antara Developer Backend (Orang Pertama) & Developer Frontend (Orang Kedua):
| - Resource CRUD Controller: OrderController (index, create, store, show, edit, update, destroy)
| - Resource Kiosk Controller: KioskController (index, show, update)
*/

// 1. Halaman Beranda & Wizard Cetak
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/index.php', [HomeController::class, 'index']);

Route::get('/cetak', [CetakController::class, 'index'])->name('cetak');
Route::get('/cetak.php', [CetakController::class, 'index']);
Route::post('/cetak', [OrderController::class, 'store'])->name('orders.store');
Route::post('/cetak.php', [OrderController::class, 'store']);

// 2. Halaman Login & Dashboard Admin CRUD (Task 01 & Task 02)
Route::get('/login', [AdminController::class, 'login'])->name('login');
Route::get('/login.php', [AdminController::class, 'login']);

Route::get('/admin', [OrderController::class, 'index'])->name('admin');
Route::get('/admin.php', [OrderController::class, 'index']);
Route::post('/admin', [AdminController::class, 'handleAction'])->name('admin.action');
Route::post('/admin.php', [AdminController::class, 'handleAction']);

// 3. Route Resource OrderController (Task 01: Move CRUD into Controller)
Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
Route::get('/orders/create', [OrderController::class, 'create'])->name('orders.create');
Route::post('/orders', [OrderController::class, 'store']);
Route::get('/orders/{id}', [OrderController::class, 'show'])->name('orders.show');
Route::get('/orders/{id}/edit', [OrderController::class, 'edit'])->name('orders.edit');
Route::match(['put', 'patch', 'post'], '/orders/{id}', [OrderController::class, 'update'])->name('orders.update');
Route::match(['delete', 'post'], '/orders/{id}/delete', [OrderController::class, 'destroy'])->name('orders.destroy');

// Alias Route Admin CRUD
Route::post('/admin/orders', [OrderController::class, 'store'])->name('admin.orders.store');
Route::post('/admin/orders/purge', [AdminController::class, 'purgeCompleted'])->name('admin.orders.purge');
Route::post('/admin/orders/{id}/update', [OrderController::class, 'update'])->name('admin.orders.update');
Route::post('/admin/orders/{id}/delete', [OrderController::class, 'destroy'])->name('admin.orders.delete');
Route::post('/admin/kiosks/{id}/update', [KioskController::class, 'update'])->name('admin.kiosks.update');
