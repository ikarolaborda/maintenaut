<?php

declare(strict_types=1);

use App\Enums\WorkOrderStatus;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    Event::fake();
    Queue::fake();
});

it('returns dashboard stats', function () {
    $user = User::factory()->admin()->create();

    WorkOrder::factory()->count(2)->create(['status' => WorkOrderStatus::New]);
    WorkOrder::factory()->create(['status' => WorkOrderStatus::InProgress]);

    $response = $this->actingAs($user)->getJson('/api/dashboard/stats');

    $response->assertOk();
    $response->assertJsonStructure([
        'status_counts',
        'overdue_sla_count',
        'recent_work_orders',
    ]);
    $response->assertJsonPath('status_counts.new', 2);
    $response->assertJsonPath('status_counts.in_progress', 1);
});

it('counts overdue sla work orders', function () {
    $user = User::factory()->admin()->create();

    WorkOrder::factory()->create([
        'status' => WorkOrderStatus::New,
        'sla_due_at' => now()->subHour(),
    ]);

    WorkOrder::factory()->create([
        'status' => WorkOrderStatus::New,
        'sla_due_at' => now()->addDay(),
    ]);

    $response = $this->actingAs($user)->getJson('/api/dashboard/stats');

    $response->assertOk();
    $response->assertJsonPath('overdue_sla_count', 1);
});

it('returns recent work orders', function () {
    $user = User::factory()->manager()->create();

    WorkOrder::factory()->count(3)->create();

    $response = $this->actingAs($user)->getJson('/api/dashboard/stats');

    $response->assertOk();
    $response->assertJsonCount(3, 'recent_work_orders');
});
