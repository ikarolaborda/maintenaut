<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RiskLevel;
use App\Enums\SourceChannel;
use App\Enums\TradeType;
use App\Enums\Urgency;
use App\Enums\VendorAssignmentStatus;
use App\Enums\WorkOrderStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkOrder extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $table = 'work_orders';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => WorkOrderStatus::class,
            'source' => SourceChannel::class,
            'trade' => TradeType::class,
            'urgency' => Urgency::class,
            'risk_level' => RiskLevel::class,
            'requires_access' => 'boolean',
            'metadata' => 'array',
            'scheduled_for' => 'datetime',
            'sla_due_at' => 'datetime',
            'last_agent_action_at' => 'datetime',
            'budget_cap_cents' => 'integer',
            'estimated_cost_min_cents' => 'integer',
            'estimated_cost_max_cents' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Property, $this>
     */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * @return BelongsTo<Vendor, $this>
     */
    public function assignedVendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'assigned_vendor_id');
    }

    /**
     * @return HasMany<WorkOrderEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(WorkOrderEvent::class);
    }

    /**
     * @return HasMany<VendorAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(VendorAssignment::class);
    }

    /**
     * @return HasMany<MaintenanceInvoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(MaintenanceInvoice::class);
    }

    /**
     * @return HasMany<AgentRun, $this>
     */
    public function agentRuns(): HasMany
    {
        return $this->hasMany(AgentRun::class);
    }

    /**
     * @return HasOne<WorkOrderEmbedding, $this>
     */
    public function embedding(): HasOne
    {
        return $this->hasOne(WorkOrderEmbedding::class);
    }

    /**
     * Scope to active (non-terminal) work orders.
     *
     * @param  Builder<WorkOrder>  $query
     * @return Builder<WorkOrder>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNotIn('status', [
            WorkOrderStatus::Closed,
            WorkOrderStatus::Cancelled,
        ]);
    }

    /**
     * Scope to work orders needing attention (SLA approaching or breached and still active).
     *
     * @param  Builder<WorkOrder>  $query
     * @return Builder<WorkOrder>
     */
    public function scopeNeedingAttention(Builder $query): Builder
    {
        return $query->active()
            ->whereNotNull('sla_due_at')
            ->where('sla_due_at', '<=', now()->addHours(4));
    }

    public function latestAgentRun(): ?AgentRun
    {
        return $this->agentRuns()->latest()->first();
    }

    public function activeAssignment(): ?VendorAssignment
    {
        return $this->assignments()
            ->whereIn('status', [
                VendorAssignmentStatus::Proposed,
                VendorAssignmentStatus::Dispatched,
                VendorAssignmentStatus::Accepted,
                VendorAssignmentStatus::Scheduled,
                VendorAssignmentStatus::InProgress,
            ])
            ->latest()
            ->first();
    }
}
