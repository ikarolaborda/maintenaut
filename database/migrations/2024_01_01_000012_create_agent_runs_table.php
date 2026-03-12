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
        Schema::create('agent_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('work_order_id')->constrained()->cascadeOnDelete();
            $table->string('action');
            $table->text('reason')->nullable();
            $table->string('issue_type')->nullable();
            $table->string('trade')->nullable();
            $table->string('urgency')->nullable();
            $table->string('risk_level')->nullable();
            $table->boolean('requires_access')->nullable();
            $table->text('tenant_message')->nullable();
            $table->unsignedBigInteger('recommended_vendor_id')->nullable();
            $table->string('escalation_reason')->nullable();
            $table->json('raw_response')->nullable();
            $table->unsignedInteger('tokens_used')->nullable();
            $table->unsignedInteger('latency_ms')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();

            $table->index('work_order_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('agent_runs');
    }
};
