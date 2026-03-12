<?php

declare(strict_types=1);

namespace App\Services\WorkOrder;

use App\Models\WorkOrder;
use App\Models\WorkOrderEvent;

class EventLogService
{
    public function log(
        WorkOrder $workOrder,
        string $type,
        string $actorType = 'system',
        ?int $actorId = null,
        ?string $notes = null,
        ?array $payload = null,
    ): WorkOrderEvent {
        return WorkOrderEvent::query()->create([
            'work_order_id' => $workOrder->id,
            'type' => $type,
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'notes' => $notes,
            'payload' => $payload,
        ]);
    }

    public function logAgentAction(
        WorkOrder $workOrder,
        string $action,
        ?string $notes = null,
        ?array $payload = null,
    ): WorkOrderEvent {
        return $this->log(
            workOrder: $workOrder,
            type: 'agent_action',
            actorType: 'agent',
            notes: $notes ?? $action,
            payload: array_merge(['action' => $action], $payload ?? []),
        );
    }

    public function logTenantReply(WorkOrder $workOrder, string $message): WorkOrderEvent
    {
        return $this->log(
            workOrder: $workOrder,
            type: 'tenant_reply',
            actorType: 'tenant',
            actorId: $workOrder->tenant_id,
            notes: $message,
        );
    }

    public function logVendorUpdate(
        WorkOrder $workOrder,
        int $vendorId,
        string $updateType,
        ?string $notes = null,
        ?array $payload = null,
    ): WorkOrderEvent {
        return $this->log(
            workOrder: $workOrder,
            type: 'vendor_'.$updateType,
            actorType: 'vendor',
            actorId: $vendorId,
            notes: $notes,
            payload: $payload,
        );
    }
}
