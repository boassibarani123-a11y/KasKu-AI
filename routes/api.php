<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\TransactionController;
use Illuminate\Support\Facades\Route;

// Semua rute di file ini berawalan /api dan selalu membalas JSON.

Route::middleware('throttle:auth-api')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->middleware('registration.open')->name('api.register');
    Route::post('/login', [AuthController::class, 'login'])->name('api.login');
});

Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');
    Route::get('/user', [AuthController::class, 'me'])->name('api.user');

    // Fitur utama: email terverifikasi.
    Route::middleware('verified')->group(function () {
        Route::apiResource('transactions', TransactionController::class)->names('api.transactions');
    });
});
