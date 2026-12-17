<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ServiceVariantController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\PurchaseController;

Route::get('/', function () {
    return redirect()->route('products.index');
});

Route::middleware('auth')->group(function () {

    Route::resource('products', ProductController::class)
        ->except(['show']);

    Route::post(
        '/products/{product}/variants',
        [ServiceVariantController::class, 'store']
    )->name('products.variants.store');

    Route::put(
        '/products/{product}/variants/{variantId}',
        [ServiceVariantController::class, 'update']
    )->name('products.variants.update');

    Route::delete(
        '/products/{product}/variants/{variantId}',
        [ServiceVariantController::class, 'destroy']
    )->name('products.variants.destroy');


    Route::resource('suppliers', SupplierController::class)
    ->except(['show']);

    Route::post(
    '/suppliers/{supplier}/goods',
    [SupplierController::class, 'storeGood']
    )->name('suppliers.goods.store');

    Route::delete(
    '/suppliers/{supplier}/goods/{goodsSupplier}',
    [SupplierController::class, 'destroyGood']
    )->name('suppliers.goods.destroy');


    Route::get('/purchases', [PurchaseController::class, 'index'])
    ->name('purchases.index');

    Route::get('/purchases/create', [PurchaseController::class, 'create'])
    ->name('purchases.create');

    Route::post('/purchases', [PurchaseController::class, 'store'])
    ->name('purchases.store');

    Route::get('/purchases/{purchase}', [PurchaseController::class, 'show'])
    ->name('purchases.show');

    Route::post('/purchases/{purchase}/submit', [PurchaseController::class, 'submit'])
    ->name('purchases.submit');

    Route::post('/purchases/{purchase}/cancel', [PurchaseController::class, 'cancel'])
    ->name('purchases.cancel');



});
