<?php

declare(strict_types=1);

use App\DTOs\TriageResultDTO;
use App\Enums\AgentAction;
use App\Enums\EscalationReason;
use App\Enums\RiskLevel;
use App\Enums\TradeType;
use App\Enums\Urgency;

it('creates from agent response with all fields', function () {
    $data = [
        'action' => 'dispatch_vendor',
        'reason' => 'Standard plumbing issue, dispatching vendor.',
        'issue_type' => 'leak',
        'trade' => 'plumbing',
        'urgency' => 'standard',
        'risk_level' => 'low',
        'requires_access' => true,
        'tenant_message' => null,
        'recommended_vendor_id' => 42,
        'escalation_reason' => null,
    ];

    $dto = TriageResultDTO::fromAgentResponse($data);

    expect($dto->action)->toBe(AgentAction::DispatchVendor);
    expect($dto->reason)->toBe('Standard plumbing issue, dispatching vendor.');
    expect($dto->issueType)->toBe('leak');
    expect($dto->trade)->toBe(TradeType::Plumbing);
    expect($dto->urgency)->toBe(Urgency::Standard);
    expect($dto->riskLevel)->toBe(RiskLevel::Low);
    expect($dto->requiresAccess)->toBeTrue();
    expect($dto->recommendedVendorId)->toBe(42);
    expect($dto->escalationReason)->toBeNull();
});

it('creates from agent response with minimal fields', function () {
    $data = [
        'action' => 'ask_tenant_question',
        'reason' => 'Need more info.',
        'tenant_message' => 'Can you describe the issue more?',
    ];

    $dto = TriageResultDTO::fromAgentResponse($data);

    expect($dto->action)->toBe(AgentAction::AskTenantQuestion);
    expect($dto->trade)->toBeNull();
    expect($dto->urgency)->toBeNull();
    expect($dto->tenantMessage)->toBe('Can you describe the issue more?');
});

it('creates from escalation response', function () {
    $data = [
        'action' => 'escalate',
        'reason' => 'Gas leak detected - safety concern.',
        'risk_level' => 'critical',
        'escalation_reason' => 'safety_concern',
    ];

    $dto = TriageResultDTO::fromAgentResponse($data);

    expect($dto->action)->toBe(AgentAction::Escalate);
    expect($dto->riskLevel)->toBe(RiskLevel::Critical);
    expect($dto->escalationReason)->toBe(EscalationReason::SafetyConcern);
});

it('converts to array', function () {
    $dto = new TriageResultDTO(
        action: AgentAction::DispatchVendor,
        reason: 'test',
        trade: TradeType::Hvac,
        urgency: Urgency::Urgent,
    );

    $array = $dto->toArray();

    expect($array['action'])->toBe('dispatch_vendor');
    expect($array['trade'])->toBe('hvac');
    expect($array['urgency'])->toBe('urgent');
    expect($array['escalation_reason'])->toBeNull();
});
