<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\POSController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\CheckoutController;
Route::middleware('auth')->group(function () {
    Route::redirect('/', '/pos');

    Route::get('/pos', [POSController::class, 'index'])->name('pos');

    Route::get('/menu/fetch', [MenuController::class, 'fetch'])->name('menu.fetch');
    Route::get('/checkout', function () {
        return redirect()->route('pos');
    })->name('checkout');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store'); // ✅ this one only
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
Route::get('/ping', fn() => response()->json(['message' => 'Server is alive!']));

require __DIR__.'/auth.php';
