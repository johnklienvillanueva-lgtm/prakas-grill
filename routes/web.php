<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\POSController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\MenuController;

Route::get('/', [POSController::class, 'index'])->name('pos');
Route::get('/pos', [POSController::class, 'index'])->name('pos');

Route::get('/menu/fetch', [MenuController::class, 'fetch'])->name('menu.fetch');
Route::post('/checkout', [POSController::class, 'checkout'])->name('checkout');

Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory');
Route::post('/inventory/update/{id}', [InventoryController::class, 'update']); // kung ito ang gamit mo

Route::get('/report', [ReportController::class, 'index'])->name('report');
Route::post('/report/clear', [ReportController::class,'clear'])->name('report.clear');
