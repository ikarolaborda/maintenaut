<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\WorkOrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\WorkOrderResource;
use App\Models\WorkOrder;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function stats(): JsonResponse
    {
        $statusCounts = [];
        foreach (WorkOrderStatus::cases() as $status) {
            $statusCounts[$status->value] = WorkOrder::query()
                ->where('status', $status)
                ->count();
        }

        $overdueSlaCount = WorkOrder::query()
            ->active()
            ->whereNotNull('sla_due_at')
            ->where('sla_due_at', '<', now())
            ->count();

        $recentWorkOrders = WorkOrder::query()
            ->with(['property', 'unit', 'tenant'])
            ->latest()
            ->limit(10)
            ->get();

        return response()->json([
            'status_counts' => $statusCounts,
            'overdue_sla_count' => $overdueSlaCount,
            'recent_work_orders' => WorkOrderResource::collection($recentWorkOrders),
        ]);
    }
}
