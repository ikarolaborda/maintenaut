<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\DTOs\WorkOrderIntakeDTO;
use App\Enums\Urgency;
use App\Enums\VendorAssignmentStatus;
use App\Enums\WorkOrderStatus;
use App\Events\TenantRepliedToWorkOrder;
use App\Http\Controllers\Controller;
use App\Http\Requests\CompleteWorkOrderRequest;
use App\Http\Requests\StoreWorkOrderRequest;
use App\Http\Requests\TenantReplyRequest;
use App\Http\Requests\VendorUpdateRequest;
use App\Http\Resources\WorkOrderResource;
use App\Jobs\RunMaintenanceCoordinator;
use App\Models\WorkOrder;
use App\Services\Intake\IntakeService;
use App\Services\WorkOrder\CompletionService;
use App\Services\WorkOrder\EventLogService;
use App\Services\WorkOrder\WorkOrderStateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class WorkOrderController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = WorkOrder::query()
            ->with(['property', 'unit', 'tenant']);

        if ($request->has('status')) {
            $status = WorkOrderStatus::tryFrom($request->input('status'));
            if ($status) {
                $query->where('status', $status);
            }
        }

        if ($request->has('property_id')) {
            $query->where('property_id', $request->input('property_id'));
        }

        if ($request->has('urgency')) {
            $urgency = Urgency::tryFrom($request->input('urgency'));
            if ($urgency) {
                $query->where('urgency', $urgency);
            }
        }

        return WorkOrderResource::collection(
            $query->latest()->paginate(15),
        );
    }

    public function store(
        StoreWorkOrderRequest $request,
        IntakeService $intakeService,
    ): JsonResponse {
        $validated = $request->validated();

        // Auto-resolve tenant info for authenticated tenant users
        if ($request->user()?->isTenant() && $request->user()->tenant) {
            $tenant = $request->user()->tenant;
            $validated['tenant_id'] ??= $tenant->id;
            $validated['unit_id'] ??= $tenant->unit_id;
            $validated['property_id'] ??= $tenant->unit?->property_id;
        }

        $dto = WorkOrderIntakeDTO::fromRequest($validated);
        $workOrder = $intakeService->createWorkOrder($dto);

        return (new WorkOrderResource($workOrder->load(['property', 'unit', 'tenant'])))
            ->response()
            ->setStatusCode(201);
    }

    public function show(WorkOrder $workOrder): WorkOrderResource
    {
        return new WorkOrderResource(
            $workOrder->load(['property', 'unit', 'tenant', 'events', 'agentRuns'])
        );
    }

    public function tenantReply(
        TenantReplyRequest $request,
        WorkOrder $workOrder,
        EventLogService $eventLog,
    ): JsonResponse {
        if ($workOrder->status->isTerminal()) {
            return response()->json(['message' => 'Work order is closed.'], 422);
        }

        $message = $request->validated()['message'];

        $eventLog->logTenantReply($workOrder, $message);

        if ($workOrder->status === WorkOrderStatus::AwaitingTenant) {
            $stateService = app(WorkOrderStateService::class);
            $stateService->transition(
                workOrder: $workOrder,
                newStatus: WorkOrderStatus::Triaged,
                actorType: 'tenant',
                actorId: $workOrder->tenant_id,
                notes: 'Tenant replied',
            );
        }

        TenantRepliedToWorkOrder::dispatch($workOrder, $message);

        return response()->json([
            'message' => 'Reply received. The coordinator will process your response.',
            'work_order' => new WorkOrderResource($workOrder->fresh()->load(['property', 'unit', 'tenant'])),
        ]);
    }

    public function vendorUpdate(
        VendorUpdateRequest $request,
        WorkOrder $workOrder,
        EventLogService $eventLog,
        WorkOrderStateService $stateService,
    ): JsonResponse {
        $validated = $request->validated();
        $newStatus = VendorAssignmentStatus::from($validated['status']);

        $assignment = $workOrder->assignments()
            ->where('vendor_id', $validated['vendor_id'])
            ->whereIn('status', [
                VendorAssignmentStatus::Dispatched->value,
                VendorAssignmentStatus::Accepted->value,
                VendorAssignmentStatus::Scheduled->value,
                VendorAssignmentStatus::InProgress->value,
            ])
            ->latest()
            ->first();

        if (! $assignment) {
            return response()->json(['message' => 'No active assignment found for this vendor.'], 404);
        }

        $assignment->status = $newStatus;

        if ($newStatus === VendorAssignmentStatus::Accepted) {
            $assignment->accepted_at = now();
        }
        if (isset($validated['scheduled_for'])) {
            $assignment->scheduled_for = $validated['scheduled_for'];
            $workOrder->scheduled_for = $validated['scheduled_for'];
            $workOrder->save();
        }
        if (isset($validated['cost_cents'])) {
            $assignment->cost_cents = $validated['cost_cents'];
        }
        if (isset($validated['notes'])) {
            $assignment->notes = $validated['notes'];
        }

        $assignment->save();

        $eventLog->logVendorUpdate(
            workOrder: $workOrder,
            vendorId: (int) $validated['vendor_id'],
            updateType: $newStatus->value,
            notes: $validated['notes'] ?? null,
        );

        // Transition work order status based on vendor update
        $workOrderTransition = match ($newStatus) {
            VendorAssignmentStatus::Accepted => WorkOrderStatus::AwaitingVendor,
            VendorAssignmentStatus::Scheduled => WorkOrderStatus::Scheduled,
            VendorAssignmentStatus::InProgress => WorkOrderStatus::InProgress,
            VendorAssignmentStatus::NoShow => WorkOrderStatus::Escalated,
            default => null,
        };

        if ($workOrderTransition && $stateService->canTransition($workOrder, $workOrderTransition)) {
            $stateService->transition(
                workOrder: $workOrder,
                newStatus: $workOrderTransition,
                actorType: 'vendor',
                actorId: (int) $validated['vendor_id'],
                notes: "Vendor status: {$newStatus->label()}",
            );
        }

        return response()->json([
            'message' => 'Vendor update recorded.',
            'work_order' => new WorkOrderResource($workOrder->fresh()->load(['property', 'unit', 'tenant'])),
        ]);
    }

    public function complete(
        CompleteWorkOrderRequest $request,
        WorkOrder $workOrder,
        CompletionService $completionService,
    ): JsonResponse {
        $validated = $request->validated();

        $workOrder = $completionService->markCompleted(
            workOrder: $workOrder,
            completionNotes: $validated['completion_notes'] ?? null,
            costCents: isset($validated['cost_cents']) ? (int) $validated['cost_cents'] : null,
        );

        if (isset($validated['tenant_feedback'])) {
            $completionService->confirmAndClose($workOrder, $validated['tenant_feedback']);
        }

        return response()->json([
            'message' => 'Work order marked as completed.',
            'work_order' => new WorkOrderResource($workOrder->fresh()->load(['property', 'unit', 'tenant'])),
        ]);
    }

    public function reRunAgent(WorkOrder $workOrder): JsonResponse
    {
        if ($workOrder->status->isTerminal()) {
            return response()->json(['message' => 'Cannot re-run agent on a closed work order.'], 422);
        }

        RunMaintenanceCoordinator::dispatch($workOrder);

        return response()->json([
            'message' => 'Agent re-run queued.',
            'work_order_id' => $workOrder->id,
        ]);
    }
}
