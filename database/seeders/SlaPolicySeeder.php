<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Urgency;
use App\Models\SlaPolicy;
use Illuminate\Database\Seeder;

class SlaPolicySeeder extends Seeder
{
    public function run(): void
    {
        // Global SLA policies (property_id = null)
        $policies = [
            ['urgency' => Urgency::Emergency->value, 'response_hours' => 1, 'resolution_hours' => 4],
            ['urgency' => Urgency::Urgent->value, 'response_hours' => 4, 'resolution_hours' => 24],
            ['urgency' => Urgency::Standard->value, 'response_hours' => 24, 'resolution_hours' => 72],
            ['urgency' => Urgency::Low->value, 'response_hours' => 48, 'resolution_hours' => 168],
        ];

        foreach ($policies as $policy) {
            SlaPolicy::create(array_merge($policy, [
                'property_id' => null,
                'trade' => null,
                'is_active' => true,
            ]));
        }
    }
}
