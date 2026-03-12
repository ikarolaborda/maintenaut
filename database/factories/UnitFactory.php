<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Property;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Unit> */
class UnitFactory extends Factory
{
    protected $model = Unit::class;

    public function definition(): array
    {
        return [
            'property_id' => Property::factory(),
            'unit_number' => fake()->numerify('###'),
            'floor' => fake()->numberBetween(1, 10),
            'bedrooms' => fake()->numberBetween(0, 4),
            'bathrooms' => fake()->randomFloat(1, 1, 3),
            'square_feet' => fake()->numberBetween(400, 2000),
            'status' => 'active',
        ];
    }
}
