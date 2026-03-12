<?php

declare(strict_types=1);

use App\Models\Property;
use App\Models\Unit;
use App\Models\User;

it('lists properties paginated', function () {
    $user = User::factory()->admin()->create();
    Property::factory()->count(3)->create();

    $response = $this->actingAs($user)->getJson('/api/properties');

    $response->assertOk();
    $response->assertJsonCount(3, 'data');
    $response->assertJsonStructure([
        'data' => [
            '*' => ['id', 'name', 'address_line_1', 'city', 'state', 'zip_code'],
        ],
        'links',
        'meta',
    ]);
});

it('shows a property with units', function () {
    $user = User::factory()->manager()->create();
    $property = Property::factory()->create();
    Unit::factory()->count(2)->create(['property_id' => $property->id]);

    $response = $this->actingAs($user)->getJson("/api/properties/{$property->id}");

    $response->assertOk();
    $response->assertJsonPath('data.id', $property->id);
    $response->assertJsonCount(2, 'data.units');
});

it('denies tenant access to properties', function () {
    $user = User::factory()->tenant()->create();

    $response = $this->actingAs($user)->getJson('/api/properties');

    $response->assertStatus(403);
});
