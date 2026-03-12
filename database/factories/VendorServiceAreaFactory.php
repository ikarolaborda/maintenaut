<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Vendor;
use App\Models\VendorServiceArea;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<VendorServiceArea> */
class VendorServiceAreaFactory extends Factory
{
    protected $model = VendorServiceArea::class;

    public function definition(): array
    {
        return [
            'vendor_id' => Vendor::factory(),
            'zip_code' => fake()->postcode(),
            'city' => fake()->city(),
            'state' => fake()->stateAbbr(),
            'radius_miles' => fake()->numberBetween(5, 30),
        ];
    }
}
