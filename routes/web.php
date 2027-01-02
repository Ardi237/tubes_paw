
<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FinanceCategoryController;
use App\Http\Controllers\FinanceOverviewController;
use App\Http\Controllers\FinanceTransactionController;
use App\Http\Controllers\InventoryReportController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductSalesReportController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\PurchasePriceHistoryController;
use App\Http\Controllers\PurchaseReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\ServiceVariantController;
use App\Http\Controllers\SupplierController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login.process');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');

    Route::get('/dashboard', function () {
        if (auth()->user()->hak_akses === 'owner') {
            return redirect()->route('owner.dashboard');
        }

        return redirect()->route('karyawan.dashboard');
    })->middleware('role:owner,karywan')
        ->name('dashboard');

    Route::middleware('role:owner')
        ->prefix('owner')
        ->name('owner.')
        ->group(function (): void {
            Route::get('/dashboard', [DashboardController::class, 'owner'])
                ->name('dashboard');
        });

    Route::middleware('role:karywan')
        ->prefix('karyawan')
        ->name('karyawan.')
        ->group(function (): void {
            Route::get('/dashboard', function () {
                return view('dashboard.karyawan');
            })->name('dashboard');
        });

    Route::middleware('role:owner')->group(function (): void {
        Route::get('/finance', [FinanceOverviewController::class, 'index'])
            ->name('finance.index');
        Route::get('/finance/export', [FinanceOverviewController::class, 'export'])
            ->name('finance.export');
        Route::get('/finance/transactions/create', [FinanceTransactionController::class, 'create'])
            ->name('finance.transactions.create');
        Route::post('/finance/transactions', [FinanceTransactionController::class, 'store'])
            ->name('finance.transactions.store');
        Route::get('/finance/transactions/{transaction}', [FinanceTransactionController::class, 'show'])
            ->name('finance.transactions.show');
        Route::post('/finance/transactions/{transaction}/reverse', [FinanceTransactionController::class, 'reverse'])
            ->name('finance.transactions.reverse');
        Route::get('/finance/categories', [FinanceCategoryController::class, 'index'])
            ->name('finance.categories.index');
        Route::post('/finance/categories', [FinanceCategoryController::class, 'store'])
            ->name('finance.categories.store');
        Route::put('/finance/categories/{transactionCategory}', [FinanceCategoryController::class, 'update'])
            ->name('finance.categories.update');
        Route::post('/finance/categories/{transactionCategory}/deactivate', [FinanceCategoryController::class, 'deactivate'])
            ->name('finance.categories.deactivate');

        Route::get('/products/purchase-history', [PurchasePriceHistoryController::class, 'index'])
            ->name('products.purchase-history');
        Route::get('/products/suggestions', [ProductController::class, 'suggestions'])
            ->name('products.suggestions');
        Route::resource('products', ProductController::class);

        Route::post('/products/{product}/variants', [ServiceVariantController::class, 'store'])
            ->name('products.variants.store');
        Route::put('/products/{product}/variants/{variantId}', [ServiceVariantController::class, 'update'])
            ->name('products.variants.update');
        Route::delete('/products/{product}/variants/{variantId}', [ServiceVariantController::class, 'destroy'])
            ->name('products.variants.destroy');

        Route::resource('suppliers', SupplierController::class);
        Route::post('/suppliers/{supplier}/goods', [SupplierController::class, 'storeGood'])
            ->name('suppliers.goods.store');
        Route::delete('/suppliers/{supplier}/goods/{goodsSupplier}', [SupplierController::class, 'destroyGood'])
            ->name('suppliers.goods.destroy');

        Route::get('/purchases', [PurchaseController::class, 'index'])
            ->name('purchases.index');
        Route::get('/purchases/create', [PurchaseController::class, 'create'])
            ->name('purchases.create');
        Route::get('/purchases/report', [PurchaseReportController::class, 'index'])
            ->name('purchases.report');
        Route::get('/purchases/report/export', [PurchaseReportController::class, 'export'])
            ->name('purchases.report-export');
        Route::post('/purchases', [PurchaseController::class, 'store'])
            ->name('purchases.store');
        Route::get('/purchases/groups/{groupNumber}', [PurchaseController::class, 'group'])
            ->name('purchases.group');
        Route::get('/purchases/{purchase}/po', [PurchaseController::class, 'po'])
            ->name('purchases.po');
        Route::get('/purchases/{purchase}/receipt', [PurchaseController::class, 'receipt'])
            ->name('purchases.receipt');
        Route::get('/purchases/{purchase}', [PurchaseController::class, 'show'])
            ->name('purchases.show');
        Route::post('/purchases/{purchase}/submit', [PurchaseController::class, 'submit'])
            ->name('purchases.submit');
        Route::post('/purchases/{purchase}/cancel', [PurchaseController::class, 'cancel'])
            ->name('purchases.cancel');
    });
    Route::middleware('role:owner,karywan')->group(function (): void {
        Route::get('/sales/titip', [SaleController::class, 'titipIndex'])
            ->name('sales.titip.index');
        Route::post('/sales/titip', [SaleController::class, 'storeTitip'])
            ->name('sales.titip.store');
        Route::get('/sales/{sale}/invoice', [SaleController::class, 'invoice'])
            ->name('sales.invoice');
        Route::get('/sales/{sale}/receipt', [SaleController::class, 'receipt'])
            ->name('sales.receipt');
        Route::resource('sales', SaleController::class)
            ->except(['destroy']);
        Route::post('/sales/{sale}/submit', [SaleController::class, 'submit'])
            ->name('sales.submit');
        Route::post('/sales/{sale}/cancel', [SaleController::class, 'cancel'])
            ->name('sales.cancel');
    });
    Route::middleware('role:owner,karywan')
        ->prefix('inventory')
        ->name('inventory.')
        ->group(function (): void {
            Route::get('/dashboard', [InventoryReportController::class, 'dashboard'])
                ->name('dashboard');
            Route::get('/stock-card', [InventoryReportController::class, 'stockCard'])
                ->name('stock-card');
            Route::get('/stock-card/export', [InventoryReportController::class, 'exportStock'])
                ->name('stock-export');
            Route::get('/low-stock', [InventoryReportController::class, 'lowStock'])
                ->name('low-stock');

            // REV-07: laporan penjualan hanya untuk owner.
            Route::middleware('role:owner')->group(function (): void {
                Route::get('/sales-report', [InventoryReportController::class, 'salesReport'])
                    ->name('sales-report');
                Route::get('/sales-report/export', [InventoryReportController::class, 'exportSales'])
                    ->name('sales-export');
                Route::get('/product-sales-report', [ProductSalesReportController::class, 'index'])
                    ->name('product-sales-report');
            });
        });
});
