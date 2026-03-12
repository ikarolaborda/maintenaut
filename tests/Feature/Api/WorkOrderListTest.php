<?php

declare(strict_types=1);

use App\Enums\Urgency;
use App\Enums\WorkOrderStatus;
use App\Models\Property;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    Event::fake();
    Queue::fake();
});

it('lists work orders paginated', function () {
    $user = User::factory()->admin()->create();
    WorkOrder::factory()->count(3)->create();

    $response = $this->actingAs($user)->getJson('/api/work-orders');

    $response->assertOk();
    $response->assertJsonCount(3, 'data');
    $response->assertJsonStructure([
        'data' => [
            '*' => ['id', 'title', 'status', 'urgency'],
        ],
        'links',
        'meta',
    ]);
});

it('filters work orders by status', function () {
    $user = User::factory()->admin()->create();
    WorkOrder::factory()->create(['status' => WorkOrderStatus::New]);
    WorkOrder::factory()->create(['status' => WorkOrderStatus::Triaged]);

    $response = $this->actingAs($user)->getJson('/api/work-orders?status=new');

    $response->assertOk();
    $response->assertJsonCount(1, 'data');
    $response->assertJsonPath('data.0.status', 'new');
});

it('filters work orders by property_id', function () {
    $user = User::factory()->admin()->create();
    $property = Property::factory()->create();
    WorkOrder::factory()->create(['property_id' => $property->id]);
    WorkOrder::factory()->create();

    $response = $this->actingAs($user)->getJson("/api/work-orders?property_id={$property->id}");

    $response->assertOk();
    $response->assertJsonCount(1, 'data');
});

it('filters work orders by urgency', function () {
    $user = User::factory()->admin()->create();
    WorkOrder::factory()->create(['urgency' => Urgency::Emergency]);
    WorkOrder::factory()->create(['urgency' => Urgency::Standard]);

    $response = $this->actingAs($user)->getJson('/api/work-orders?urgency=emergency');

    $response->assertOk();
    $response->assertJsonCount(1, 'data');
    $response->assertJsonPath('data.0.urgency', 'emergency');
});
