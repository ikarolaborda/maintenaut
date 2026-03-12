<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vendor extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'vendors';

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'is_active' => 'boolean',
            'emergency_available' => 'boolean',
            'average_rating' => 'decimal:2',
            'hourly_rate_cents' => 'integer',
            'sla_adherence_rate' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<VendorTrade, $this>
     */
    public function trades(): HasMany
    {
        return $this->hasMany(VendorTrade::class);
    }

    /**
     * @return HasMany<VendorServiceArea, $this>
     */
    public function serviceAreas(): HasMany
    {
        return $this->hasMany(VendorServiceArea::class);
    }

    /**
     * @return HasMany<VendorAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(VendorAssignment::class);
    }

    /**
     * @return HasManyThrough<WorkOrder, VendorAssignment, $this>
     */
    public function workOrders(): HasManyThrough
    {
        return $this->hasManyThrough(WorkOrder::class, VendorAssignment::class, 'vendor_id', 'id', 'id', 'work_order_id');
    }
}
