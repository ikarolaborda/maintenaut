<?php

declare(strict_types=1);

use App\Enums\SourceChannel;
use App\Enums\WorkOrderStatus;
use App\Events\WorkOrderSubmitted;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    Event::fake();
    $this->user = User::factory()->admin()->create();
});

it('creates a work order via api', function () {
    $property = Property::factory()->create();
    $unit = Unit::factory()->create(['property_id' => $property->id]);
    $tenant = Tenant::factory()->create(['property_id' => $property->id, 'unit_id' => $unit->id]);

    $response = $this->actingAs($this->user)->postJson('/api/work-orders', [
        'property_id' => $property->id,
        'unit_id' => $unit->id,
        'tenant_id' => $tenant->id,
        'title' => 'Kitchen faucet leaking',
        'description' => 'The kitchen faucet has been dripping steadily for 2 days. Water is pooling under the sink.',
        'source' => 'api',
        'requires_access' => true,
    ]);

    $response->assertStatus(201);
    $response->assertJsonPath('data.title', 'Kitchen faucet leaking');
    $response->assertJsonPath('data.status', 'new');
    $response->assertJsonPath('data.requires_access', true);

    expect(WorkOrder::count())->toBe(1);

    Event::assertDispatched(WorkOrderSubmitted::class);
});

it('validates required fields', function () {
    $response = $this->actingAs($this->user)->postJson('/api/work-orders', []);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['property_id', 'unit_id', 'tenant_id', 'title', 'description']);
});

it('validates property exists', function () {
    $response = $this->actingAs($this->user)->postJson('/api/work-orders', [
        'property_id' => 99999,
        'unit_id' => 1,
        'tenant_id' => 1,
        'title' => 'Test',
        'description' => 'Test description',
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['property_id']);
});

it('sets default values on creation', function () {
    $property = Property::factory()->create();
    $unit = Unit::factory()->create(['property_id' => $property->id]);
    $tenant = Tenant::factory()->create(['property_id' => $property->id, 'unit_id' => $unit->id]);

    $this->actingAs($this->user)->postJson('/api/work-orders', [
        'property_id' => $property->id,
        'unit_id' => $unit->id,
        'tenant_id' => $tenant->id,
        'title' => 'Test issue',
        'description' => 'Test description for the issue.',
    ]);

    $workOrder = WorkOrder::first();

    expect($workOrder->status)->toBe(WorkOrderStatus::New);
    expect($workOrder->source)->toBe(SourceChannel::Api);
    expect($workOrder->sla_due_at)->not->toBeNull();
});

it('creates a work order event on creation', function () {
    $property = Property::factory()->create();
    $unit = Unit::factory()->create(['property_id' => $property->id]);
    $tenant = Tenant::factory()->create(['property_id' => $property->id, 'unit_id' => $unit->id]);

    $this->actingAs($this->user)->postJson('/api/work-orders', [
        'property_id' => $property->id,
        'unit_id' => $unit->id,
        'tenant_id' => $tenant->id,
        'title' => 'Test issue',
        'description' => 'Test description.',
    ]);

    $workOrder = WorkOrder::first();

    expect($workOrder->events)->toHaveCount(1);
    expect($workOrder->events->first()->type)->toBe('created');
});
