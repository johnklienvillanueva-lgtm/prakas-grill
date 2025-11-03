<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\POSController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\ReportController;

Route::get('/', [POSController::class, 'index'])->name('pos');
Route::get('/pos', [POSController::class, 'index'])->name('pos');
Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory');
Route::get('/report', [ReportController::class, 'index'])->name('report');
Route::get('/menu/fetch', [MenuController::class, 'fetch'])->name('menu.fetch');

// 🔹 ADD THIS LINE:
Route::post('/checkout', [POSController::class, 'checkout'])->name('checkout');
