<?php

declare(strict_types=1);

use App\Enums\EscalationReason;
use App\Enums\RiskLevel;
use App\Enums\WorkOrderStatus;
use App\Models\WorkOrder;
use App\Services\WorkOrder\EscalationService;

it('evaluates critical risk as safety concern', function () {
    $workOrder = WorkOrder::factory()->create([
        'risk_level' => RiskLevel::Critical,
    ]);

    $service = app(EscalationService::class);
    $reason = $service->evaluate($workOrder);

    expect($reason)->toBe(EscalationReason::SafetyConcern);
});

it('evaluates high risk as legal habitability', function () {
    $workOrder = WorkOrder::factory()->create([
        'risk_level' => RiskLevel::High,
    ]);

    $service = app(EscalationService::class);
    $reason = $service->evaluate($workOrder);

    expect($reason)->toBe(EscalationReason::LegalHabitability);
});

it('evaluates sla breach', function () {
    $workOrder = WorkOrder::factory()->create([
        'risk_level' => RiskLevel::Low,
        'sla_due_at' => now()->subHour(),
    ]);

    $service = app(EscalationService::class);
    $reason = $service->evaluate($workOrder);

    expect($reason)->toBe(EscalationReason::SlaBreach);
});

it('returns null when no escalation needed', function () {
    $workOrder = WorkOrder::factory()->create([
        'risk_level' => RiskLevel::Low,
        'sla_due_at' => now()->addDays(3),
    ]);

    $service = app(EscalationService::class);
    $reason = $service->evaluate($workOrder);

    expect($reason)->toBeNull();
});

it('escalates work order and transitions status', function () {
    $workOrder = WorkOrder::factory()->create([
        'status' => WorkOrderStatus::New,
    ]);

    $service = app(EscalationService::class);
    $result = $service->escalate($workOrder, EscalationReason::SafetyConcern, 'Gas leak reported');

    expect($result->status)->toBe(WorkOrderStatus::Escalated);
});

it('identifies auto-escalation scenarios', function () {
    $safetyWorkOrder = WorkOrder::factory()->create([
        'risk_level' => RiskLevel::Critical,
    ]);

    $service = app(EscalationService::class);

    expect($service->shouldAutoEscalate($safetyWorkOrder))->toBeTrue();
});

it('does not auto-escalate low risk work orders', function () {
    $normalWorkOrder = WorkOrder::factory()->create([
        'risk_level' => RiskLevel::Low,
        'sla_due_at' => now()->addDays(3),
    ]);

    $service = app(EscalationService::class);

    expect($service->shouldAutoEscalate($normalWorkOrder))->toBeFalse();
});
