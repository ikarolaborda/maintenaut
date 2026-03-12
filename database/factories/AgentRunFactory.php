<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AgentAction;
use App\Enums\RiskLevel;
use App\Enums\TradeType;
use App\Enums\Urgency;
use App\Models\AgentRun;
use App\Models\WorkOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AgentRun> */
class AgentRunFactory extends Factory
{
    protected $model = AgentRun::class;

    public function definition(): array
    {
        return [
            'work_order_id' => WorkOrder::factory(),
            'action' => AgentAction::DispatchVendor,
            'reason' => fake()->sentence(),
            'issue_type' => 'general_repair',
            'trade' => TradeType::Plumbing->value,
            'urgency' => Urgency::Standard->value,
            'risk_level' => RiskLevel::Low->value,
            'requires_access' => false,
            'latency_ms' => fake()->numberBetween(500, 5000),
        ];
    }
}
