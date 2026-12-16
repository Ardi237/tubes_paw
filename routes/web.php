<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ServiceVariantController;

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

});
