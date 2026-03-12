<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\AgentRun;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin AgentRun */
class AgentRunResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'action' => $this->action->value,
            'action_label' => $this->action->label(),
            'reason' => $this->reason,
            'issue_type' => $this->issue_type,
            'trade' => $this->trade?->value,
            'urgency' => $this->urgency?->value,
            'risk_level' => $this->risk_level?->value,
            'requires_access' => $this->requires_access,
            'tenant_message' => $this->tenant_message,
            'recommended_vendor_id' => $this->recommended_vendor_id,
            'escalation_reason' => $this->escalation_reason?->value,
            'latency_ms' => $this->latency_ms,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
