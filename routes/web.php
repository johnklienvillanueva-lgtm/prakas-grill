<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\POSController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\MenuController;

Route::middleware('auth')->group(function () {
    Route::redirect('/', '/pos');

    Route::get('/pos', [POSController::class, 'index'])->name('pos');

    Route::get('/menu/fetch', [MenuController::class, 'fetch'])->name('menu.fetch');
    Route::post('/checkout', [POSController::class, 'checkout'])->name('checkout');
    Route::get('/receipt/last', [POSController::class, 'lastReceipt'])->name('receipt.last');

    Route::middleware('admin')->group(function () {
        Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory');
        Route::post('/inventory', [InventoryController::class, 'store'])->name('inventory.store');
        Route::post('/inventory/update/{menu}', [InventoryController::class, 'update'])->name('inventory.update');
        Route::delete('/inventory/{menu}', [InventoryController::class, 'destroy'])->name('inventory.destroy');
        Route::post('/inventory/upload', [InventoryController::class, 'upload'])->name('inventory.upload');

        Route::get('/report', [ReportController::class, 'index'])->name('report');
        Route::get('/report/export', [ReportController::class, 'export'])->name('report.export');
        Route::post('/report/clear', [ReportController::class,'clear'])->name('report.clear');
    });
});

require __DIR__.'/auth.php';
