<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\PropertyController;
use App\Http\Controllers\Api\VendorController;
use App\Http\Controllers\Api\WorkOrderController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Auth Routes (public)
|--------------------------------------------------------------------------
*/
Route::post('/login', [AuthController::class, 'login'])->name('auth.login');
Route::post('/register', [AuthController::class, 'register'])->name('auth.register');

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {
    // Auth
    Route::post('/logout', [AuthController::class, 'logout'])->name('auth.logout');
    Route::get('/user', [AuthController::class, 'user'])->name('auth.user');

    // Dashboard (admin, manager)
    Route::middleware('role:admin,manager')->group(function () {
        Route::get('/dashboard/stats', [DashboardController::class, 'stats'])->name('dashboard.stats');
    });

    // Properties (admin, manager)
    Route::middleware('role:admin,manager')->group(function () {
        Route::get('/properties', [PropertyController::class, 'index'])->name('properties.index');
        Route::get('/properties/{property}', [PropertyController::class, 'show'])->name('properties.show');
    });

    // Vendors (admin, manager)
    Route::middleware('role:admin,manager')->group(function () {
        Route::get('/vendors', [VendorController::class, 'index'])->name('vendors.index');
        Route::get('/vendors/{vendor}', [VendorController::class, 'show'])->name('vendors.show');
    });

    // Work orders
    Route::prefix('work-orders')->group(function () {
        Route::get('/', [WorkOrderController::class, 'index'])->name('work_orders.index');
        Route::post('/', [WorkOrderController::class, 'store'])->name('work_orders.store');
        Route::get('/{workOrder}', [WorkOrderController::class, 'show'])->name('work_orders.show');

        // Tenant actions
        Route::middleware('role:admin,manager,tenant')->group(function () {
            Route::post('/{workOrder}/tenant-reply', [WorkOrderController::class, 'tenantReply'])->name('work_orders.tenant_reply');
            Route::post('/{workOrder}/complete', [WorkOrderController::class, 'complete'])->name('work_orders.complete');
        });

        // Vendor actions
        Route::middleware('role:admin,manager,vendor')->group(function () {
            Route::post('/{workOrder}/vendor-update', [WorkOrderController::class, 'vendorUpdate'])->name('work_orders.vendor_update');
        });

        // Admin/manager actions
        Route::middleware('role:admin,manager')->group(function () {
            Route::post('/{workOrder}/re-run-agent', [WorkOrderController::class, 'reRunAgent'])->name('work_orders.re_run_agent');
        });
    });
});
