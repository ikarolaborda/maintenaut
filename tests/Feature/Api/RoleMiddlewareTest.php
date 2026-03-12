<?php

declare(strict_types=1);

use App\Enums\WorkOrderStatus;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\Event;

it('allows admin to access admin routes', function () {
    $user = User::factory()->admin()->create();

    $response = $this->actingAs($user)->getJson('/api/dashboard/stats');

    $response->assertOk();
});

it('allows manager to access admin routes', function () {
    $user = User::factory()->manager()->create();

    $response = $this->actingAs($user)->getJson('/api/dashboard/stats');

    $response->assertOk();
});

it('denies tenant access to admin routes', function () {
    $user = User::factory()->tenant()->create();

    $response = $this->actingAs($user)->getJson('/api/dashboard/stats');

    $response->assertStatus(403);
});

it('denies vendor access to admin routes', function () {
    $user = User::factory()->vendor()->create();

    $response = $this->actingAs($user)->getJson('/api/dashboard/stats');

    $response->assertStatus(403);
});

it('denies unauthenticated access to protected routes', function () {
    $response = $this->getJson('/api/dashboard/stats');

    $response->assertStatus(401);
});

it('allows tenant to submit tenant reply', function () {
    Event::fake();

    $user = User::factory()->tenant()->create();
    $workOrder = WorkOrder::factory()->create([
        'status' => WorkOrderStatus::AwaitingTenant,
    ]);

    $response = $this->actingAs($user)->postJson("/api/work-orders/{$workOrder->id}/tenant-reply", [
        'message' => 'Test reply from tenant.',
    ]);

    $response->assertOk();
});

it('denies vendor from submitting tenant reply', function () {
    Event::fake();

    $user = User::factory()->vendor()->create();
    $workOrder = WorkOrder::factory()->create([
        'status' => WorkOrderStatus::AwaitingTenant,
    ]);

    $response = $this->actingAs($user)->postJson("/api/work-orders/{$workOrder->id}/tenant-reply", [
        'message' => 'Test reply from vendor.',
    ]);

    $response->assertStatus(403);
});
