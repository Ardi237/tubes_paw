<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AccountController;
use App\Http\Controllers\TransactionCategoryController;
use App\Http\Controllers\TransactionController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Route Finance
Route::apiResource('accounts', AccountController::class);
Route::apiResource('transaction-categories', TransactionCategoryController::class);
Route::apiResource('transactions', TransactionController::class);