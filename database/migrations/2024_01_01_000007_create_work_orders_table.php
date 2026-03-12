<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('work_orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('property_id')->constrained();
            $table->foreignId('unit_id')->constrained();
            $table->foreignId('tenant_id')->constrained();
            $table->string('source');
            $table->string('status')->default('new');
            $table->string('title');
            $table->text('description');
            $table->string('issue_type')->nullable();
            $table->string('trade')->nullable();
            $table->string('urgency')->default('standard');
            $table->string('risk_level')->default('low');
            $table->boolean('requires_access')->default(false);
            $table->unsignedInteger('budget_cap_cents')->nullable();
            $table->unsignedInteger('estimated_cost_min_cents')->nullable();
            $table->unsignedInteger('estimated_cost_max_cents')->nullable();
            $table->foreignId('assigned_vendor_id')->nullable()->constrained('vendors');
            $table->dateTime('scheduled_for')->nullable();
            $table->dateTime('sla_due_at')->nullable();
            $table->dateTime('last_agent_action_at')->nullable();
            $table->string('conversation_id')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index('property_id');
            $table->index('tenant_id');
            $table->index('assigned_vendor_id');
            $table->index('sla_due_at');
            $table->index(['status', 'sla_due_at']);
            $table->index(['property_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('work_orders');
    }
};
