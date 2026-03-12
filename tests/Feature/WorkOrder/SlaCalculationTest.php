<?php

declare(strict_types=1);

use App\Enums\Urgency;
use App\Models\WorkOrder;
use App\Services\WorkOrder\SlaCalculationService;

it('calculates sla based on urgency', function () {
    $workOrder = WorkOrder::factory()->create([
        'urgency' => Urgency::Emergency,
    ]);

    $service = app(SlaCalculationService::class);
    $dueDate = $service->calculateDueDate($workOrder);

    expect($dueDate->diffInHours(now(), true))->toBeLessThanOrEqual(5);
    expect($dueDate->diffInHours(now(), true))->toBeGreaterThanOrEqual(3);
});

it('detects sla breach', function () {
    $workOrder = WorkOrder::factory()->create([
        'sla_due_at' => now()->subHour(),
    ]);

    $service = app(SlaCalculationService::class);

    expect($service->isBreaching($workOrder))->toBeTrue();
});

it('detects approaching sla breach', function () {
    $workOrder = WorkOrder::factory()->create([
        'sla_due_at' => now()->addMinutes(30),
    ]);

    $service = app(SlaCalculationService::class);

    expect($service->isApproachingBreach($workOrder, 60))->toBeTrue();
    expect($service->isBreaching($workOrder))->toBeFalse();
});

it('returns null remaining minutes when no sla set', function () {
    $workOrder = WorkOrder::factory()->create([
        'sla_due_at' => null,
    ]);

    $service = app(SlaCalculationService::class);

    expect($service->remainingMinutes($workOrder))->toBeNull();
    expect($service->isBreaching($workOrder))->toBeFalse();
});
