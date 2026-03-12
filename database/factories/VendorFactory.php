<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Vendor> */
class VendorFactory extends Factory
{
    protected $model = Vendor::class;

    public function definition(): array
    {
        return [
            'company_name' => fake()->company().' '.fake()->randomElement(['Services', 'Repairs', 'Solutions', 'Maintenance']),
            'contact_name' => fake()->name(),
            'email' => fake()->unique()->companyEmail(),
            'phone' => fake()->phoneNumber(),
            'address' => fake()->address(),
            'is_active' => true,
            'hourly_rate_cents' => fake()->numberBetween(5000, 15000),
            'emergency_available' => fake()->boolean(30),
            'average_rating' => fake()->randomFloat(2, 3.0, 5.0),
            'total_jobs_completed' => fake()->numberBetween(0, 200),
            'no_show_count' => fake()->numberBetween(0, 5),
            'sla_adherence_rate' => fake()->randomFloat(2, 80.0, 100.0),
        ];
    }

    public function emergency(): static
    {
        return $this->state(fn (array $attributes) => [
            'emergency_available' => true,
        ]);
    }

    public function highPerformance(): static
    {
        return $this->state(fn (array $attributes) => [
            'average_rating' => fake()->randomFloat(2, 4.5, 5.0),
            'no_show_count' => 0,
            'sla_adherence_rate' => fake()->randomFloat(2, 95.0, 100.0),
            'total_jobs_completed' => fake()->numberBetween(50, 200),
        ]);
    }
}
