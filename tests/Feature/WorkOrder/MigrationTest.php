<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;

it('has all required tables', function () {
    $tables = [
        'properties',
        'units',
        'tenants',
        'vendors',
        'vendor_trades',
        'vendor_service_areas',
        'work_orders',
        'work_order_events',
        'vendor_assignments',
        'maintenance_invoices',
        'sla_policies',
        'agent_runs',
        'work_order_embeddings',
    ];

    foreach ($tables as $table) {
        expect(Schema::hasTable($table))->toBeTrue("Table {$table} should exist");
    }
});

it('has required columns on work_orders table', function () {
    $requiredColumns = [
        'id', 'property_id', 'unit_id', 'tenant_id', 'source', 'status',
        'title', 'description', 'issue_type', 'trade', 'urgency', 'risk_level',
        'requires_access', 'budget_cap_cents', 'estimated_cost_min_cents',
        'estimated_cost_max_cents', 'assigned_vendor_id', 'scheduled_for',
        'sla_due_at', 'last_agent_action_at', 'conversation_id', 'metadata',
        'created_at', 'updated_at', 'deleted_at',
    ];

    foreach ($requiredColumns as $column) {
        expect(Schema::hasColumn('work_orders', $column))
            ->toBeTrue("work_orders table should have column: {$column}");
    }
});

it('has required columns on agent_runs table', function () {
    $columns = [
        'id', 'work_order_id', 'action', 'reason', 'issue_type', 'trade',
        'urgency', 'risk_level', 'requires_access', 'tenant_message',
        'recommended_vendor_id', 'escalation_reason', 'raw_response',
        'tokens_used', 'latency_ms', 'error', 'created_at', 'updated_at',
    ];

    foreach ($columns as $column) {
        expect(Schema::hasColumn('agent_runs', $column))
            ->toBeTrue("agent_runs table should have column: {$column}");
    }
});
