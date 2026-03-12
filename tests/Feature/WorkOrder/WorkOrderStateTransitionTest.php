<?php

declare(strict_types=1);

use App\Enums\WorkOrderStatus;
use App\Models\WorkOrder;
use App\Services\WorkOrder\WorkOrderStateService;

it('transitions work order from new to triaged', function () {
    $workOrder = WorkOrder::factory()->create(['status' => WorkOrderStatus::New]);
    $service = app(WorkOrderStateService::class);

    $result = $service->transition($workOrder, WorkOrderStatus::Triaged, 'agent', notes: 'Triaged by AI');

    expect($result->status)->toBe(WorkOrderStatus::Triaged);
    expect($result->events)->toHaveCount(1);
    expect($result->events->first()->previous_status)->toBe('new');
    expect($result->events->first()->new_status)->toBe('triaged');
});

it('throws on invalid transition', function () {
    $workOrder = WorkOrder::factory()->create(['status' => WorkOrderStatus::New]);
    $service = app(WorkOrderStateService::class);

    $service->transition($workOrder, WorkOrderStatus::Completed);
})->throws(InvalidArgumentException::class);

it('prevents transition from closed status', function () {
    $workOrder = WorkOrder::factory()->create(['status' => WorkOrderStatus::Closed]);
    $service = app(WorkOrderStateService::class);

    $service->transition($workOrder, WorkOrderStatus::Triaged);
})->throws(InvalidArgumentException::class);

it('records event with actor info', function () {
    $workOrder = WorkOrder::factory()->create(['status' => WorkOrderStatus::New]);
    $service = app(WorkOrderStateService::class);

    $service->transition(
        workOrder: $workOrder,
        newStatus: WorkOrderStatus::Triaged,
        actorType: 'agent',
        actorId: null,
        notes: 'AI classified as plumbing issue',
        payload: ['trade' => 'plumbing'],
    );

    $event = $workOrder->events->first();

    expect($event->actor_type)->toBe('agent');
    expect($event->notes)->toBe('AI classified as plumbing issue');
    expect($event->payload)->toBe(['trade' => 'plumbing']);
});

it('can check if transition is valid', function () {
    $workOrder = WorkOrder::factory()->create(['status' => WorkOrderStatus::New]);
    $service = app(WorkOrderStateService::class);

    expect($service->canTransition($workOrder, WorkOrderStatus::Triaged))->toBeTrue();
    expect($service->canTransition($workOrder, WorkOrderStatus::Completed))->toBeFalse();
});
