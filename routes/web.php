<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::middleware('guest')->group(function () {

    Route::get('/login', [
        AuthController::class, 'showLogin',
    ])->name('login');

    Route::post('/login', [
        AuthController::class, 'login',
    ])->middleware('throttle:5,1')->name('login.process');

});

Route::middleware('auth')->group(function () {

    Route::post('/logout', [
        AuthController::class, 'logout',
    ])->name('logout');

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
        ->group(function () {

            Route::get('/dashboard', function () {
                return view('dashboard.owner');
            })->name('dashboard');

        });

    Route::middleware('role:karywan')
        ->prefix('karyawan')
        ->name('karyawan.')
        ->group(function () {

            Route::get('/dashboard', function () {
                return view('dashboard.karyawan');
            })->name('dashboard');

        });

});
