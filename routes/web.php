
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InventoryReportController;

Route::get('/', function () {
    return view('welcome');
});

// MODUL SYAH RADITYA
Route::prefix('inventory')->name('inventory.')->group(function () {

    // Dashboard
    Route::get('/dashboard',
        [InventoryReportController::class, 'dashboard']
    )->name('dashboard');

    // Kartu stok
    Route::get('/stock-card',
        [InventoryReportController::class, 'stockCard']
    )->name('stock-card');

    // Stok minimum
    Route::get('/low-stock',
        [InventoryReportController::class, 'lowStock']
    )->name('low-stock');

    // Laporan penjualan
    Route::get('/sales-report',
        [InventoryReportController::class, 'salesReport']
    )->name('sales-report');

    // Ekspor CSV
    Route::get('/sales-report/export',
        [InventoryReportController::class, 'exportSales']
    )->name('sales-export');
});
