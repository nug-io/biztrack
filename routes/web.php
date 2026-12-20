<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SetupController;
use App\Http\Middleware\RedirectIfNoUser;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/setup', [SetupController::class, 'create'])->name('setup');
    Route::post('/setup', [SetupController::class, 'store']);
});

Route::middleware(['auth', RedirectIfNoUser::class])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
});