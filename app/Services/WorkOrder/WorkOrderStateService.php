<?php

declare(strict_types=1);

namespace App\Services\WorkOrder;

use App\Enums\WorkOrderStatus;
use App\Models\WorkOrder;
use App\Models\WorkOrderEvent;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class WorkOrderStateService
{
    public function transition(
        WorkOrder $workOrder,
        WorkOrderStatus $newStatus,
        string $actorType = 'system',
        ?int $actorId = null,
        ?string $notes = null,
        ?array $payload = null,
    ): WorkOrder {
        $currentStatus = $workOrder->status;

        if (! $currentStatus->canTransitionTo($newStatus)) {
            throw new InvalidArgumentException(
                "Cannot transition work order from [{$currentStatus->value}] to [{$newStatus->value}]."
            );
        }

        return DB::transaction(function () use ($workOrder, $currentStatus, $newStatus, $actorType, $actorId, $notes, $payload) {
            $workOrder->status = $newStatus;
            $workOrder->save();

            WorkOrderEvent::query()->create([
                'work_order_id' => $workOrder->id,
                'type' => 'status_change',
                'actor_type' => $actorType,
                'actor_id' => $actorId,
                'previous_status' => $currentStatus->value,
                'new_status' => $newStatus->value,
                'notes' => $notes,
                'payload' => $payload,
            ]);

            return $workOrder;
        });
    }

    public function canTransition(WorkOrder $workOrder, WorkOrderStatus $target): bool
    {
        return $workOrder->status->canTransitionTo($target);
    }
}
