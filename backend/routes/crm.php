<?php

use App\Modules\CRM\Http\Controllers\CustomerController;
use App\Modules\CRM\Http\Controllers\PromotionController;
use App\Modules\CRM\Http\Middleware\EnsureCrmRole;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function (): void {
    // Pelanggan — Read-only (Admin, Kasir, Manajer)
    Route::middleware(EnsureCrmRole::class.':Admin,Kasir,Manajer')->group(function (): void {
        Route::get('/customers', [CustomerController::class, 'index']);
        Route::get('/customers/{customer}', [CustomerController::class, 'show'])->whereNumber('customer');
        Route::get('/customers/{customer}/transactions', [CustomerController::class, 'transactions'])->whereNumber('customer');
    });

    // Pelanggan — Daftar member & kelola poin (Admin, Kasir)
    Route::middleware(EnsureCrmRole::class.':Admin,Kasir')->group(function (): void {
        Route::post('/customers', [CustomerController::class, 'store']);
        Route::patch('/customers/{customer}/upgrade-member', [CustomerController::class, 'upgradeMember'])->whereNumber('customer');
        Route::post('/customers/{customer}/points', [CustomerController::class, 'adjustPoints'])->whereNumber('customer');
    });

    // Pelanggan — Edit & Hapus (Admin only)
    Route::middleware(EnsureCrmRole::class.':Admin')->group(function (): void {
        Route::put('/customers/{customer}', [CustomerController::class, 'update'])->whereNumber('customer');
        Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->whereNumber('customer');
    });

    // Promosi — Read, Eligible & Calculate (Admin, Kasir, Manajer)
    Route::middleware(EnsureCrmRole::class.':Admin,Kasir,Manajer')->group(function (): void {
        Route::get('/promotions', [PromotionController::class, 'index']);
        Route::get('/promotions/eligible', [PromotionController::class, 'eligible']);
        Route::post('/promotions/calculate', [PromotionController::class, 'calculate']);
        Route::get('/promotions/{promotion}', [PromotionController::class, 'show'])->whereNumber('promotion');
    });

    // Promosi — Kelola penuh (Admin only)
    Route::middleware(EnsureCrmRole::class.':Admin')->group(function (): void {
        Route::post('/promotions', [PromotionController::class, 'store']);
        Route::put('/promotions/{promotion}', [PromotionController::class, 'update'])->whereNumber('promotion');
        Route::patch('/promotions/{promotion}/status', [PromotionController::class, 'updateStatus'])->whereNumber('promotion');
        Route::delete('/promotions/{promotion}', [PromotionController::class, 'destroy'])->whereNumber('promotion');
    });
});
