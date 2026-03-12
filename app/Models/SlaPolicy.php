<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TradeType;
use App\Enums\Urgency;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SlaPolicy extends Model
{
    use HasFactory;

    protected $table = 'sla_policies';

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'trade' => TradeType::class,
            'urgency' => Urgency::class,
            'is_active' => 'boolean',
            'response_hours' => 'integer',
            'resolution_hours' => 'integer',
            'metadata' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Property, $this>
     */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}
