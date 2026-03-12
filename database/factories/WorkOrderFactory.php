<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\RiskLevel;
use App\Enums\SourceChannel;
use App\Enums\TradeType;
use App\Enums\Urgency;
use App\Enums\WorkOrderStatus;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\WorkOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WorkOrder> */
class WorkOrderFactory extends Factory
{
    protected $model = WorkOrder::class;

    public function definition(): array
    {
        $property = Property::factory()->create();
        $unit = Unit::factory()->create(['property_id' => $property->id]);
        $tenant = Tenant::factory()->create(['property_id' => $property->id, 'unit_id' => $unit->id]);

        return [
            'property_id' => $property->id,
            'unit_id' => $unit->id,
            'tenant_id' => $tenant->id,
            'source' => SourceChannel::Api,
            'status' => WorkOrderStatus::New,
            'title' => fake()->sentence(6),
            'description' => fake()->paragraph(3),
            'urgency' => Urgency::Standard,
            'risk_level' => RiskLevel::Low,
            'requires_access' => fake()->boolean(40),
            'budget_cap_cents' => fake()->optional(0.5)->numberBetween(10000, 100000),
            'sla_due_at' => now()->addHours(72),
        ];
    }

    public function emergency(): static
    {
        return $this->state(fn (array $attributes) => [
            'urgency' => Urgency::Emergency,
            'risk_level' => RiskLevel::High,
            'sla_due_at' => now()->addHours(4),
        ]);
    }

    public function hvac(): static
    {
        return $this->state(fn (array $attributes) => [
            'trade' => TradeType::Hvac,
            'title' => 'AC not working',
            'description' => 'The air conditioning unit is not turning on. Temperature in apartment is above 85°F.',
        ]);
    }

    public function plumbing(): static
    {
        return $this->state(fn (array $attributes) => [
            'trade' => TradeType::Plumbing,
            'title' => 'Kitchen sink leaking',
            'description' => 'There is a steady drip from the kitchen sink faucet. Water is pooling under the sink cabinet.',
        ]);
    }

    public function electrical(): static
    {
        return $this->state(fn (array $attributes) => [
            'trade' => TradeType::Electrical,
            'title' => 'Outlets not working in bedroom',
            'description' => 'Multiple outlets in the master bedroom have stopped working. No breakers appear tripped.',
        ]);
    }

    public function triaged(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => WorkOrderStatus::Triaged,
        ]);
    }

    public function escalated(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => WorkOrderStatus::Escalated,
            'risk_level' => RiskLevel::High,
        ]);
    }
}
