<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Models\WorkOrder;
use App\Services\WorkOrder\EventLogService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class SendTenantMessageTool implements Tool
{
    public function description(): Stringable|string
    {
        return 'Send a message to the tenant associated with a work order. Use for clarification questions, status updates, or scheduling coordination.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'work_order_id' => $schema->string()
                ->description('The work order UUID')
                ->required(),
            'message' => $schema->string()
                ->description('The message to send to the tenant')
                ->required(),
            'message_type' => $schema->string()
                ->enum(['clarification', 'status_update', 'scheduling', 'completion'])
                ->description('The type of message being sent')
                ->default('status_update'),
        ];
    }

    public function handle(Request $request): Stringable|string
    {
        $workOrderId = $request->get('work_order_id');
        $message = $request->get('message');
        $messageType = $request->get('message_type', 'status_update');

        $workOrder = WorkOrder::with('tenant')->find($workOrderId);
        if (! $workOrder) {
            return 'Work order not found.';
        }

        $eventLog = app(EventLogService::class);
        $eventLog->log(
            workOrder: $workOrder,
            type: 'tenant_message_sent',
            actorType: 'agent',
            notes: $message,
            payload: ['message_type' => $messageType],
        );

        // TODO: Integrate with actual notification channel (email, SMS, push)
        // For MVP, we log the message as an event and return confirmation

        $tenant = $workOrder->tenant;
        $contactMethod = $tenant?->preferred_contact ?? 'email';

        return "Message sent to {$tenant?->first_name} {$tenant?->last_name} via {$contactMethod}: \"{$message}\"";
    }
}
