<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\TransactionController;
use App\Http\Middleware\RedirectIfNoUser;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/setup', [SetupController::class, 'create'])->name('setup');
    Route::post('/setup', [SetupController::class, 'store']);

    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login');
});

Route::middleware(['auth', RedirectIfNoUser::class])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/sale/create', [TransactionController::class, 'createSale'])->name('transactions.sale.create');
    Route::post('/transactions/sale', [TransactionController::class, 'storeSale'])->name('transactions.sale.store');
    Route::get('/transactions/expense/create', [TransactionController::class, 'createExpense'])->name('transactions.expense.create');
    Route::post('/transactions/expense', [TransactionController::class, 'storeExpense'])->name('transactions.expense.store');

    Route::get('/transactions/{transaction}/edit', [TransactionController::class, 'edit'])->name('transactions.edit');
    Route::put('/transactions/{transaction}/sale', [TransactionController::class, 'updateSale'])->name('transactions.sale.update');
    Route::put('/transactions/{transaction}/expense', [TransactionController::class, 'updateExpense'])->name('transactions.expense.update');
    Route::delete('/transactions/{transaction}', [TransactionController::class, 'destroy'])->name('transactions.destroy');

    Route::get('/export/csv', [ExportController::class, 'csv'])->name('export.csv');
});