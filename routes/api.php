<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AccountTypeController;
use App\Http\Controllers\TransactionCategoryController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\TransactionTypeController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware(['auth:sanctum', 'role:owner'])->group(function (): void {
    Route::apiResource('account-types', AccountTypeController::class);
    Route::apiResource('accounts', AccountController::class);
    Route::apiResource('transaction-types', TransactionTypeController::class);
    Route::apiResource('transaction-categories', TransactionCategoryController::class);
    Route::apiResource('transactions', TransactionController::class)
        ->only(['index', 'store', 'show']);
});
