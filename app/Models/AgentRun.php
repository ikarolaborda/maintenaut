<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AgentAction;
use App\Enums\EscalationReason;
use App\Enums\RiskLevel;
use App\Enums\TradeType;
use App\Enums\Urgency;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgentRun extends Model
{
    use HasFactory;

    protected $table = 'agent_runs';

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'action' => AgentAction::class,
            'urgency' => Urgency::class,
            'risk_level' => RiskLevel::class,
            'trade' => TradeType::class,
            'escalation_reason' => EscalationReason::class,
            'requires_access' => 'boolean',
            'raw_response' => 'array',
            'tokens_used' => 'integer',
            'latency_ms' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<WorkOrder, $this>
     */
    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }
}
