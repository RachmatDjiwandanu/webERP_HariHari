<?php

use App\Modules\Auth\Http\Controllers\AuthController;
use App\Modules\Auth\Http\Controllers\UserController;
use App\Modules\Inventory\Http\Controllers\CategoryController;
use App\Modules\Inventory\Http\Controllers\ItemController;
use App\Modules\Inventory\Http\Controllers\StockMutationController;
use App\Modules\Inventory\Http\Controllers\SupplierOptionController;
use App\Modules\Reporting\Http\Controllers\DashboardController;
use App\Modules\Reporting\Http\Controllers\ReportController;
use App\Modules\Reporting\Http\Controllers\ReportExportController;
use App\Modules\SCM\Http\Controllers\SupplierController;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', function (): JsonResponse {
        return response()->json([
            'data' => ['status' => 'ok'],
            'message' => 'WebERP Hari Hari API is running',
            'meta' => null,
        ]);
    });

    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::middleware(['auth:sanctum', 'active'])->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/auth/me', [AuthController::class, 'me']);

        Route::middleware('role:Admin')->group(function (): void {
            Route::get('/users', [UserController::class, 'index']);
            Route::patch('/users/{user}/status', [UserController::class, 'updateStatus']);
        });

        Route::middleware('role:Admin,Staff Gudang,Staff Pembelian,Manajer')->group(function (): void {
            Route::get('/categories', [CategoryController::class, 'index']);

            Route::get('/items', [ItemController::class, 'index']);
            Route::get('/items/summary', [ItemController::class, 'summary']);
            Route::get('/items/low-stock', [ItemController::class, 'lowStock']);
            Route::get('/items/barcode/{kodeBarcode}', [ItemController::class, 'showByBarcode']);
            Route::get('/items/{item}', [ItemController::class, 'show'])->whereNumber('item');

            Route::get('/suppliers/options', [SupplierOptionController::class, 'index']);

            Route::get('/stock-mutations', [StockMutationController::class, 'index']);
            Route::get('/stock-mutations/summary', [StockMutationController::class, 'summary']);
        });

        Route::middleware('role:Admin,Staff Gudang')->group(function (): void {
            Route::post('/categories', [CategoryController::class, 'store']);
            Route::put('/categories/{category}', [CategoryController::class, 'update'])->whereNumber('category');
            Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->whereNumber('category');

            Route::post('/items', [ItemController::class, 'store']);
            Route::put('/items/{item}', [ItemController::class, 'update'])->whereNumber('item');
            Route::delete('/items/{item}', [ItemController::class, 'destroy'])->whereNumber('item');

            Route::post('/stock-mutations', [StockMutationController::class, 'store']);
        });

        Route::middleware('role:Admin,Staff Pembelian,Manajer')->group(function (): void {
            Route::get('/suppliers', [SupplierController::class, 'index']);
            Route::get('/suppliers/{supplier}', [SupplierController::class, 'show']);
        });

        Route::middleware('role:Admin,Staff Pembelian')->group(function (): void {
            Route::post('/suppliers', [SupplierController::class, 'store']);
            Route::put('/suppliers/{supplier}', [SupplierController::class, 'update']);
            Route::patch('/suppliers/{supplier}/status', [SupplierController::class, 'updateStatus']);
            Route::delete('/suppliers/{supplier}', [SupplierController::class, 'destroy']);
        });

        Route::middleware('role:Admin,Staff Gudang,Staff Pembelian,Manajer')->group(function (): void {
            Route::get('/dashboard/summary', [DashboardController::class, 'summary']);
        });

        Route::middleware('role:Admin,Manajer')->group(function (): void {
            Route::get('/reports/overview', [ReportController::class, 'overview']);
            Route::get('/reports/sales', [ReportController::class, 'sales']);
            Route::get('/reports/best-sellers', [ReportController::class, 'bestSellers']);
            Route::get('/reports/customers', [ReportController::class, 'customers']);
            Route::get('/reports/promotions', [ReportController::class, 'promotions']);
        });

        Route::middleware('role:Admin,Staff Gudang,Manajer')->group(function (): void {
            Route::get('/reports/inventory', [ReportController::class, 'inventory']);
            Route::get('/reports/stock-mutations', [ReportController::class, 'stockMutations']);
        });

        Route::middleware('role:Admin,Staff Pembelian,Manajer')->group(function (): void {
            Route::get('/reports/purchases', [ReportController::class, 'purchases']);
        });

        Route::get('/reports/{jenis}/export', ReportExportController::class)
            ->middleware(['role:Admin,Staff Gudang,Staff Pembelian,Manajer', 'throttle:reports-export'])
            ->whereIn('jenis', [
                'sales', 'purchases', 'inventory', 'stock-mutations',
                'best-sellers', 'customers', 'promotions',
            ]);
    });
});
