<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\AgentAction;
use App\Enums\EscalationReason;
use App\Enums\RiskLevel;
use App\Enums\TradeType;
use App\Enums\Urgency;

final readonly class TriageResultDTO
{
    public function __construct(
        public AgentAction $action,
        public string $reason,
        public ?string $issueType = null,
        public ?TradeType $trade = null,
        public ?Urgency $urgency = null,
        public ?RiskLevel $riskLevel = null,
        public ?bool $requiresAccess = null,
        public ?string $tenantMessage = null,
        public ?int $recommendedVendorId = null,
        public ?EscalationReason $escalationReason = null,
    ) {}

    public static function fromAgentResponse(array $data): self
    {
        return new self(
            action: AgentAction::from($data['action']),
            reason: $data['reason'] ?? '',
            issueType: $data['issue_type'] ?? null,
            trade: isset($data['trade']) ? TradeType::tryFrom($data['trade']) : null,
            urgency: isset($data['urgency']) ? Urgency::tryFrom($data['urgency']) : null,
            riskLevel: isset($data['risk_level']) ? RiskLevel::tryFrom($data['risk_level']) : null,
            requiresAccess: $data['requires_access'] ?? null,
            tenantMessage: $data['tenant_message'] ?? null,
            recommendedVendorId: isset($data['recommended_vendor_id']) ? (int) $data['recommended_vendor_id'] : null,
            escalationReason: isset($data['escalation_reason']) ? EscalationReason::tryFrom($data['escalation_reason']) : null,
        );
    }

    public function toArray(): array
    {
        return [
            'action' => $this->action->value,
            'reason' => $this->reason,
            'issue_type' => $this->issueType,
            'trade' => $this->trade?->value,
            'urgency' => $this->urgency?->value,
            'risk_level' => $this->riskLevel?->value,
            'requires_access' => $this->requiresAccess,
            'tenant_message' => $this->tenantMessage,
            'recommended_vendor_id' => $this->recommendedVendorId,
            'escalation_reason' => $this->escalationReason?->value,
        ];
    }
}
