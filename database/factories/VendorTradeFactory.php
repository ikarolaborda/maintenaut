<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\TradeType;
use App\Models\Vendor;
use App\Models\VendorTrade;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<VendorTrade> */
class VendorTradeFactory extends Factory
{
    protected $model = VendorTrade::class;

    public function definition(): array
    {
        return [
            'vendor_id' => Vendor::factory(),
            'trade' => fake()->randomElement(TradeType::cases())->value,
            'is_primary' => true,
        ];
    }
}
