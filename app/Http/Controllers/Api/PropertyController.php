<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PropertyResource;
use App\Models\Property;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PropertyController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $properties = Property::query()
            ->latest()
            ->paginate(15);

        return PropertyResource::collection($properties);
    }

    public function show(Property $property): PropertyResource
    {
        return new PropertyResource(
            $property->load('units'),
        );
    }
}
