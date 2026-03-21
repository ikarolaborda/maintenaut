<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\VendorResource;
use App\Models\Vendor;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class VendorController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $vendors = Vendor::query()
            ->with('trades')
            ->where('is_active', true)
            ->latest()
            ->paginate(15);

        return VendorResource::collection($vendors);
    }

    public function show(Vendor $vendor): VendorResource
    {
        return new VendorResource(
            $vendor->load('trades'),
        );
    }
}
