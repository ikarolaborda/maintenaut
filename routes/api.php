<?php

use App\Http\Controllers\Api\WorkOrderController;
use Illuminate\Support\Facades\Route;

Route::prefix('work-orders')->group(function () {
    Route::post('/', [WorkOrderController::class, 'store'])->name('work_orders.store');
    Route::get('/{workOrder}', [WorkOrderController::class, 'show'])->name('work_orders.show');
    Route::post('/{workOrder}/tenant-reply', [WorkOrderController::class, 'tenantReply'])->name('work_orders.tenant_reply');
    Route::post('/{workOrder}/vendor-update', [WorkOrderController::class, 'vendorUpdate'])->name('work_orders.vendor_update');
    Route::post('/{workOrder}/complete', [WorkOrderController::class, 'complete'])->name('work_orders.complete');
    Route::post('/{workOrder}/re-run-agent', [WorkOrderController::class, 'reRunAgent'])->name('work_orders.re_run_agent');
});
