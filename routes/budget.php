<?php

declare(strict_types=1);

use App\Http\Controllers\Budget\AllocationTemplateController;
use App\Http\Controllers\Budget\BalanceCheckController;
use App\Http\Controllers\Budget\BillPaymentController;
use App\Http\Controllers\Budget\CategoryController;
use App\Http\Controllers\Budget\DashboardController;
use App\Http\Controllers\Budget\PeriodController;
use App\Http\Controllers\Budget\TransactionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('dashboard', [DashboardController::class, 'show'])->name('dashboard');

    Route::get('templates', [AllocationTemplateController::class, 'index'])->name('templates.index');
    Route::post('templates/seed-defaults', [AllocationTemplateController::class, 'seedDefaults'])->name('templates.seed-defaults');
    Route::post('templates', [AllocationTemplateController::class, 'store'])->name('templates.store');
    Route::patch('templates/{template}', [AllocationTemplateController::class, 'update'])->name('templates.update');
    Route::patch('templates/{template}/deactivate', [AllocationTemplateController::class, 'deactivate'])->name('templates.deactivate');

    Route::post('categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::patch('categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::patch('categories/{category}/deactivate', [CategoryController::class, 'deactivate'])->name('categories.deactivate');

    Route::get('periods', [PeriodController::class, 'index'])->name('periods.index');
    Route::get('periods/create', [PeriodController::class, 'create'])->name('periods.create');
    Route::post('periods', [PeriodController::class, 'store'])->name('periods.store');
    Route::get('periods/{period}', [PeriodController::class, 'show'])->name('periods.show');

    Route::post('allocations/{allocation}/pay', [BillPaymentController::class, 'store'])->name('allocations.pay');

    Route::get('transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::post('transactions', [TransactionController::class, 'store'])->name('transactions.store');
    Route::patch('transactions/{transaction}', [TransactionController::class, 'update'])->name('transactions.update');
    Route::delete('transactions/{transaction}', [TransactionController::class, 'destroy'])->name('transactions.destroy');

    Route::get('balance-checks', [BalanceCheckController::class, 'index'])->name('balance-checks.index');
    Route::post('balance-checks', [BalanceCheckController::class, 'store'])->name('balance-checks.store');
});
