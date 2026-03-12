<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\WorkOrder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin WorkOrder */
class WorkOrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'property_id' => $this->property_id,
            'unit_id' => $this->unit_id,
            'tenant_id' => $this->tenant_id,
            'source' => $this->source->value,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'title' => $this->title,
            'description' => $this->description,
            'issue_type' => $this->issue_type,
            'trade' => $this->trade?->value,
            'trade_label' => $this->trade?->label(),
            'urgency' => $this->urgency->value,
            'urgency_label' => $this->urgency->label(),
            'risk_level' => $this->risk_level->value,
            'requires_access' => $this->requires_access,
            'budget_cap_cents' => $this->budget_cap_cents,
            'estimated_cost_min_cents' => $this->estimated_cost_min_cents,
            'estimated_cost_max_cents' => $this->estimated_cost_max_cents,
            'assigned_vendor_id' => $this->assigned_vendor_id,
            'scheduled_for' => $this->scheduled_for?->toIso8601String(),
            'sla_due_at' => $this->sla_due_at?->toIso8601String(),
            'last_agent_action_at' => $this->last_agent_action_at?->toIso8601String(),
            'conversation_id' => $this->conversation_id,
            'metadata' => $this->metadata,
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
            'property' => $this->whenLoaded('property', fn () => [
                'id' => $this->property->id,
                'name' => $this->property->name,
            ]),
            'unit' => $this->whenLoaded('unit', fn () => [
                'id' => $this->unit->id,
                'unit_number' => $this->unit->unit_number,
            ]),
            'tenant' => $this->whenLoaded('tenant', fn () => [
                'id' => $this->tenant->id,
                'first_name' => $this->tenant->first_name,
                'last_name' => $this->tenant->last_name,
            ]),
            'events' => WorkOrderEventResource::collection($this->whenLoaded('events')),
            'latest_agent_run' => $this->when(
                $this->relationLoaded('agentRuns'),
                fn () => $this->latestAgentRun() ? new AgentRunResource($this->latestAgentRun()) : null,
            ),
        ];
    }
}
