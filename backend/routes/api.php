<?php

use App\Modules\Auth\Http\Controllers\AuthController;
use App\Modules\Auth\Http\Controllers\UserController;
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
    });
});
