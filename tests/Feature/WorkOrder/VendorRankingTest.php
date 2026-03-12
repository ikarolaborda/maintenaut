<?php

declare(strict_types=1);

use App\Enums\TradeType;
use App\Models\Vendor;
use App\Models\VendorTrade;
use App\Models\WorkOrder;
use App\Services\Vendor\VendorRankingServiceImpl;

it('ranks vendors by trade match', function () {
    $workOrder = WorkOrder::factory()->plumbing()->create();

    $plumber = Vendor::factory()->highPerformance()->create();
    VendorTrade::factory()->create([
        'vendor_id' => $plumber->id,
        'trade' => TradeType::Plumbing->value,
        'is_primary' => true,
    ]);

    $electrician = Vendor::factory()->create();
    VendorTrade::factory()->create([
        'vendor_id' => $electrician->id,
        'trade' => TradeType::Electrical->value,
        'is_primary' => true,
    ]);

    $service = app(VendorRankingServiceImpl::class);
    $ranked = $service->rankVendors($workOrder);

    expect($ranked)->toHaveCount(1);
    expect($ranked->first()->vendorId)->toBe($plumber->id);
});

it('returns empty collection when no vendors match', function () {
    $workOrder = WorkOrder::factory()->hvac()->create();

    $service = app(VendorRankingServiceImpl::class);
    $ranked = $service->rankVendors($workOrder);

    expect($ranked)->toBeEmpty();
});

it('prioritizes emergency-available vendors for emergency work orders', function () {
    $workOrder = WorkOrder::factory()->plumbing()->emergency()->create();

    $emergencyVendor = Vendor::factory()->emergency()->highPerformance()->create();
    VendorTrade::factory()->create([
        'vendor_id' => $emergencyVendor->id,
        'trade' => TradeType::Plumbing->value,
        'is_primary' => true,
    ]);

    $regularVendor = Vendor::factory()->create(['emergency_available' => false]);
    VendorTrade::factory()->create([
        'vendor_id' => $regularVendor->id,
        'trade' => TradeType::Plumbing->value,
        'is_primary' => true,
    ]);

    $service = app(VendorRankingServiceImpl::class);
    $ranked = $service->rankVendors($workOrder);

    // Only emergency vendor should appear for emergency work orders
    expect($ranked)->toHaveCount(1);
    expect($ranked->first()->vendorId)->toBe($emergencyVendor->id);
});

it('penalizes vendors with high no-show rates', function () {
    $workOrder = WorkOrder::factory()->plumbing()->create();

    $reliableVendor = Vendor::factory()->create([
        'average_rating' => 4.5,
        'total_jobs_completed' => 100,
        'no_show_count' => 0,
        'sla_adherence_rate' => 98.0,
    ]);
    VendorTrade::factory()->create([
        'vendor_id' => $reliableVendor->id,
        'trade' => TradeType::Plumbing->value,
        'is_primary' => true,
    ]);

    $unreliableVendor = Vendor::factory()->create([
        'average_rating' => 4.5,
        'total_jobs_completed' => 50,
        'no_show_count' => 15,
        'sla_adherence_rate' => 70.0,
    ]);
    VendorTrade::factory()->create([
        'vendor_id' => $unreliableVendor->id,
        'trade' => TradeType::Plumbing->value,
        'is_primary' => true,
    ]);

    $service = app(VendorRankingServiceImpl::class);
    $ranked = $service->rankVendors($workOrder);

    expect($ranked->first()->vendorId)->toBe($reliableVendor->id);
});

it('respects the limit parameter', function () {
    $workOrder = WorkOrder::factory()->plumbing()->create();

    for ($i = 0; $i < 5; $i++) {
        $vendor = Vendor::factory()->create();
        VendorTrade::factory()->create([
            'vendor_id' => $vendor->id,
            'trade' => TradeType::Plumbing->value,
        ]);
    }

    $service = app(VendorRankingServiceImpl::class);
    $ranked = $service->rankVendors($workOrder, 2);

    expect($ranked)->toHaveCount(2);
});
