<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Property;
use App\Models\Tenant;
use App\Models\Unit;
use Illuminate\Database\Seeder;

class PropertySeeder extends Seeder
{
    public function run(): void
    {
        // Property 1: Riverside Apartments (medium complex)
        $riverside = Property::create([
            'name' => 'Riverside Apartments',
            'address_line_1' => '1200 River Road',
            'city' => 'Austin',
            'state' => 'TX',
            'zip_code' => '78701',
            'timezone' => 'America/Chicago',
            'total_units' => 48,
        ]);

        // Create 6 units for Riverside
        $units = collect([
            ['unit_number' => '101', 'floor' => 1, 'bedrooms' => 1, 'bathrooms' => 1.0, 'square_feet' => 650],
            ['unit_number' => '102', 'floor' => 1, 'bedrooms' => 2, 'bathrooms' => 1.0, 'square_feet' => 900],
            ['unit_number' => '201', 'floor' => 2, 'bedrooms' => 1, 'bathrooms' => 1.0, 'square_feet' => 650],
            ['unit_number' => '202', 'floor' => 2, 'bedrooms' => 2, 'bathrooms' => 2.0, 'square_feet' => 1100],
            ['unit_number' => '301', 'floor' => 3, 'bedrooms' => 3, 'bathrooms' => 2.0, 'square_feet' => 1400],
            ['unit_number' => '302', 'floor' => 3, 'bedrooms' => 2, 'bathrooms' => 1.5, 'square_feet' => 1050],
        ]);

        $units->each(function (array $unitData) use ($riverside) {
            $unit = Unit::create(array_merge($unitData, [
                'property_id' => $riverside->id,
                'status' => 'active',
            ]));

            Tenant::create([
                'unit_id' => $unit->id,
                'property_id' => $riverside->id,
                'first_name' => fake()->firstName(),
                'last_name' => fake()->lastName(),
                'email' => fake()->unique()->safeEmail(),
                'phone' => fake()->phoneNumber(),
                'preferred_contact' => 'email',
                'lease_start' => now()->subMonths(rand(1, 11)),
                'lease_end' => now()->addMonths(rand(1, 12)),
                'is_active' => true,
            ]);
        });

        // Property 2: Oak Park Village
        $oakPark = Property::create([
            'name' => 'Oak Park Village',
            'address_line_1' => '450 Oak Park Drive',
            'city' => 'Austin',
            'state' => 'TX',
            'zip_code' => '78704',
            'timezone' => 'America/Chicago',
            'total_units' => 96,
        ]);

        $units2 = collect([
            ['unit_number' => 'A1', 'floor' => 1, 'bedrooms' => 1, 'bathrooms' => 1.0, 'square_feet' => 600],
            ['unit_number' => 'A2', 'floor' => 1, 'bedrooms' => 2, 'bathrooms' => 1.0, 'square_feet' => 850],
            ['unit_number' => 'B1', 'floor' => 2, 'bedrooms' => 2, 'bathrooms' => 2.0, 'square_feet' => 1000],
            ['unit_number' => 'B2', 'floor' => 2, 'bedrooms' => 3, 'bathrooms' => 2.0, 'square_feet' => 1300],
        ]);

        $units2->each(function (array $unitData) use ($oakPark) {
            $unit = Unit::create(array_merge($unitData, [
                'property_id' => $oakPark->id,
                'status' => 'active',
            ]));

            Tenant::create([
                'unit_id' => $unit->id,
                'property_id' => $oakPark->id,
                'first_name' => fake()->firstName(),
                'last_name' => fake()->lastName(),
                'email' => fake()->unique()->safeEmail(),
                'phone' => fake()->phoneNumber(),
                'preferred_contact' => fake()->randomElement(['email', 'phone']),
                'lease_start' => now()->subMonths(rand(1, 11)),
                'lease_end' => now()->addMonths(rand(1, 12)),
                'is_active' => true,
            ]);
        });
    }
}
