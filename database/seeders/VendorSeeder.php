<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\TradeType;
use App\Models\Vendor;
use App\Models\VendorServiceArea;
use App\Models\VendorTrade;
use Illuminate\Database\Seeder;

class VendorSeeder extends Seeder
{
    public function run(): void
    {
        // HVAC Vendor — high performance
        $hvacPro = Vendor::create([
            'company_name' => 'Austin Climate Control',
            'contact_name' => 'Mike Johnson',
            'email' => 'dispatch@austinclimate.test',
            'phone' => '512-555-0101',
            'address' => '800 Industrial Blvd, Austin, TX 78701',
            'is_active' => true,
            'hourly_rate_cents' => 9500,
            'emergency_available' => true,
            'average_rating' => 4.7,
            'total_jobs_completed' => 145,
            'no_show_count' => 1,
            'sla_adherence_rate' => 96.50,
        ]);

        VendorTrade::create(['vendor_id' => $hvacPro->id, 'trade' => TradeType::Hvac->value, 'is_primary' => true]);
        VendorServiceArea::create(['vendor_id' => $hvacPro->id, 'zip_code' => '78701', 'city' => 'Austin', 'state' => 'TX', 'radius_miles' => 20]);
        VendorServiceArea::create(['vendor_id' => $hvacPro->id, 'zip_code' => '78704', 'city' => 'Austin', 'state' => 'TX', 'radius_miles' => 20]);

        // Plumbing Vendor — reliable mid-range
        $plumber = Vendor::create([
            'company_name' => 'Lone Star Plumbing',
            'contact_name' => 'Sarah Martinez',
            'email' => 'jobs@lonestarplumbing.test',
            'phone' => '512-555-0202',
            'address' => '1500 Commerce St, Austin, TX 78704',
            'is_active' => true,
            'hourly_rate_cents' => 8500,
            'emergency_available' => true,
            'average_rating' => 4.5,
            'total_jobs_completed' => 230,
            'no_show_count' => 3,
            'sla_adherence_rate' => 93.00,
        ]);

        VendorTrade::create(['vendor_id' => $plumber->id, 'trade' => TradeType::Plumbing->value, 'is_primary' => true]);
        VendorServiceArea::create(['vendor_id' => $plumber->id, 'zip_code' => '78701', 'city' => 'Austin', 'state' => 'TX', 'radius_miles' => 15]);
        VendorServiceArea::create(['vendor_id' => $plumber->id, 'zip_code' => '78704', 'city' => 'Austin', 'state' => 'TX', 'radius_miles' => 15]);

        // Electrical Vendor — budget-friendly
        $electrician = Vendor::create([
            'company_name' => 'Sparks Electric Co',
            'contact_name' => 'David Chen',
            'email' => 'service@sparkselectric.test',
            'phone' => '512-555-0303',
            'address' => '2200 Tech Ridge Blvd, Austin, TX 78728',
            'is_active' => true,
            'hourly_rate_cents' => 7500,
            'emergency_available' => false,
            'average_rating' => 4.3,
            'total_jobs_completed' => 89,
            'no_show_count' => 2,
            'sla_adherence_rate' => 91.00,
        ]);

        VendorTrade::create(['vendor_id' => $electrician->id, 'trade' => TradeType::Electrical->value, 'is_primary' => true]);
        VendorServiceArea::create(['vendor_id' => $electrician->id, 'zip_code' => '78701', 'city' => 'Austin', 'state' => 'TX', 'radius_miles' => 25]);
        VendorServiceArea::create(['vendor_id' => $electrician->id, 'zip_code' => '78704', 'city' => 'Austin', 'state' => 'TX', 'radius_miles' => 25]);

        // General/multi-trade vendor
        $generalVendor = Vendor::create([
            'company_name' => 'FixIt All Services',
            'contact_name' => 'Tom Williams',
            'email' => 'dispatch@fixitall.test',
            'phone' => '512-555-0404',
            'address' => '300 S Lamar Blvd, Austin, TX 78704',
            'is_active' => true,
            'hourly_rate_cents' => 7000,
            'emergency_available' => false,
            'average_rating' => 3.9,
            'total_jobs_completed' => 312,
            'no_show_count' => 8,
            'sla_adherence_rate' => 85.00,
        ]);

        VendorTrade::create(['vendor_id' => $generalVendor->id, 'trade' => TradeType::Plumbing->value, 'is_primary' => false]);
        VendorTrade::create(['vendor_id' => $generalVendor->id, 'trade' => TradeType::Electrical->value, 'is_primary' => false]);
        VendorTrade::create(['vendor_id' => $generalVendor->id, 'trade' => TradeType::Hvac->value, 'is_primary' => false]);
        VendorServiceArea::create(['vendor_id' => $generalVendor->id, 'zip_code' => '78701', 'city' => 'Austin', 'state' => 'TX', 'radius_miles' => 30]);
        VendorServiceArea::create(['vendor_id' => $generalVendor->id, 'zip_code' => '78704', 'city' => 'Austin', 'state' => 'TX', 'radius_miles' => 30]);
    }
}
