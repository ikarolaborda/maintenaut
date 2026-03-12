<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Enums\VendorAssignmentStatus;
use App\Enums\WorkOrderStatus;
use App\Events\VendorAssignmentCreated;
use App\Models\Vendor;
use App\Models\VendorAssignment;
use App\Models\WorkOrder;
use App\Services\WorkOrder\EventLogService;
use App\Services\WorkOrder\WorkOrderStateService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class ScheduleVendorTool implements Tool
{
    public function description(): Stringable|string
    {
        return 'Dispatch and schedule a vendor for a work order. Creates a vendor assignment and updates the work order status.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'work_order_id' => $schema->string()
                ->description('The work order UUID')
                ->required(),
            'vendor_id' => $schema->integer()
                ->description('The vendor ID to dispatch')
                ->required(),
            'notes' => $schema->string()
                ->description('Notes for the vendor about the job'),
        ];
    }

    public function handle(Request $request): Stringable|string
    {
        $workOrderId = $request->get('work_order_id');
        $vendorId = $request->get('vendor_id');
        $notes = $request->get('notes');

        $workOrder = WorkOrder::find($workOrderId);
        if (! $workOrder) {
            return 'Work order not found.';
        }

        $vendor = Vendor::find($vendorId);
        if (! $vendor) {
            return 'Vendor not found.';
        }

        if (! $vendor->is_active) {
            return 'Vendor is not currently active.';
        }

        // Budget guard
        if ($workOrder->budget_cap_cents && $vendor->hourly_rate_cents) {
            $estimatedCost = $vendor->hourly_rate_cents * 2;
            if ($estimatedCost > $workOrder->budget_cap_cents) {
                return "Cannot dispatch: vendor estimated cost (\${$this->formatCents($estimatedCost)}) exceeds budget cap (\${$this->formatCents($workOrder->budget_cap_cents)}).";
            }
        }

        $assignment = new VendorAssignment;
        $assignment->work_order_id = $workOrder->id;
        $assignment->vendor_id = $vendor->id;
        $assignment->status = VendorAssignmentStatus::Dispatched;
        $assignment->assigned_at = now();
        $assignment->notes = $notes;
        $assignment->save();

        $workOrder->assigned_vendor_id = $vendor->id;
        $workOrder->save();

        $stateService = app(WorkOrderStateService::class);
        if ($workOrder->status->canTransitionTo(WorkOrderStatus::Dispatching)) {
            $stateService->transition(
                workOrder: $workOrder,
                newStatus: WorkOrderStatus::Dispatching,
                actorType: 'agent',
                notes: "Dispatched to {$vendor->company_name}",
            );
        }

        $eventLog = app(EventLogService::class);
        $eventLog->log(
            workOrder: $workOrder,
            type: 'vendor_dispatched',
            actorType: 'agent',
            payload: [
                'vendor_id' => $vendor->id,
                'vendor_name' => $vendor->company_name,
                'assignment_id' => $assignment->id,
            ],
        );

        VendorAssignmentCreated::dispatch($assignment);

        return "Vendor {$vendor->company_name} (ID: {$vendor->id}) dispatched for work order {$workOrder->id}. Assignment ID: {$assignment->id}.";
    }

    private function formatCents(int $cents): string
    {
        return number_format($cents / 100, 2);
    }
}
