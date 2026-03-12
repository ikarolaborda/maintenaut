<?php

declare(strict_types=1);

use App\Enums\TradeType;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorTrade;

it('lists vendors paginated', function () {
    $user = User::factory()->admin()->create();
    Vendor::factory()->count(3)->create();

    $response = $this->actingAs($user)->getJson('/api/vendors');

    $response->assertOk();
    $response->assertJsonCount(3, 'data');
    $response->assertJsonStructure([
        'data' => [
            '*' => ['id', 'company_name', 'contact_name', 'email', 'is_active'],
        ],
        'links',
        'meta',
    ]);
});

it('shows a vendor with trades', function () {
    $user = User::factory()->manager()->create();
    $vendor = Vendor::factory()->create();
    VendorTrade::factory()->create([
        'vendor_id' => $vendor->id,
        'trade' => TradeType::Plumbing->value,
    ]);

    $response = $this->actingAs($user)->getJson("/api/vendors/{$vendor->id}");

    $response->assertOk();
    $response->assertJsonPath('data.id', $vendor->id);
    $response->assertJsonCount(1, 'data.trades');
});

it('denies tenant access to vendors', function () {
    $user = User::factory()->tenant()->create();

    $response = $this->actingAs($user)->getJson('/api/vendors');

    $response->assertStatus(403);
});
