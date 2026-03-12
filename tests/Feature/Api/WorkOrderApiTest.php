<?php

declare(strict_types=1);

use App\Enums\VendorAssignmentStatus;
use App\Enums\WorkOrderStatus;
use App\Events\TenantRepliedToWorkOrder;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorAssignment;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    Event::fake();
    Queue::fake();
});

it('shows a work order', function () {
    $user = User::factory()->admin()->create();
    $workOrder = WorkOrder::factory()->create();

    $response = $this->actingAs($user)->getJson("/api/work-orders/{$workOrder->id}");

    $response->assertOk();
    $response->assertJsonPath('data.id', $workOrder->id);
    $response->assertJsonPath('data.status', 'new');
});

it('accepts tenant reply', function () {
    $user = User::factory()->tenant()->create();
    $workOrder = WorkOrder::factory()->create([
        'status' => WorkOrderStatus::AwaitingTenant,
    ]);

    $response = $this->actingAs($user)->postJson("/api/work-orders/{$workOrder->id}/tenant-reply", [
        'message' => 'The leak is under the kitchen sink, left side.',
    ]);

    $response->assertOk();
    $response->assertJsonPath('message', 'Reply received. The coordinator will process your response.');

    $workOrder->refresh();
    expect($workOrder->status)->toBe(WorkOrderStatus::Triaged);

    Event::assertDispatched(TenantRepliedToWorkOrder::class);
});

it('rejects tenant reply on closed work order', function () {
    $user = User::factory()->tenant()->create();
    $workOrder = WorkOrder::factory()->create([
        'status' => WorkOrderStatus::Closed,
    ]);

    $response = $this->actingAs($user)->postJson("/api/work-orders/{$workOrder->id}/tenant-reply", [
        'message' => 'Hello?',
    ]);

    $response->assertStatus(422);
});

it('processes vendor update', function () {
    $user = User::factory()->vendor()->create();
    $workOrder = WorkOrder::factory()->create([
        'status' => WorkOrderStatus::Dispatching,
    ]);

    $vendor = Vendor::factory()->create();
    $assignment = VendorAssignment::create([
        'work_order_id' => $workOrder->id,
        'vendor_id' => $vendor->id,
        'status' => VendorAssignmentStatus::Dispatched,
        'assigned_at' => now(),
    ]);

    $response = $this->actingAs($user)->postJson("/api/work-orders/{$workOrder->id}/vendor-update", [
        'vendor_id' => $vendor->id,
        'status' => 'accepted',
    ]);

    $response->assertOk();

    $assignment->refresh();
    expect($assignment->status)->toBe(VendorAssignmentStatus::Accepted);
    expect($assignment->accepted_at)->not->toBeNull();
});

it('completes a work order', function () {
    $user = User::factory()->admin()->create();
    $workOrder = WorkOrder::factory()->create([
        'status' => WorkOrderStatus::InProgress,
    ]);

    $response = $this->actingAs($user)->postJson("/api/work-orders/{$workOrder->id}/complete", [
        'completion_notes' => 'Faucet replaced successfully.',
        'cost_cents' => 15000,
    ]);

    $response->assertOk();

    $workOrder->refresh();
    expect($workOrder->status)->toBe(WorkOrderStatus::Completed);
});

it('queues agent re-run', function () {
    $user = User::factory()->admin()->create();
    $workOrder = WorkOrder::factory()->create([
        'status' => WorkOrderStatus::Triaged,
    ]);

    $response = $this->actingAs($user)->postJson("/api/work-orders/{$workOrder->id}/re-run-agent");

    $response->assertOk();
    $response->assertJsonPath('message', 'Agent re-run queued.');
});

it('rejects re-run on closed work order', function () {
    $user = User::factory()->admin()->create();
    $workOrder = WorkOrder::factory()->create([
        'status' => WorkOrderStatus::Closed,
    ]);

    $response = $this->actingAs($user)->postJson("/api/work-orders/{$workOrder->id}/re-run-agent");

    $response->assertStatus(422);
});
