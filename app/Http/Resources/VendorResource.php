<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Vendor */
class VendorResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'company_name' => $this->company_name,
            'contact_name' => $this->contact_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'address' => $this->address,
            'is_active' => $this->is_active,
            'hourly_rate_cents' => $this->hourly_rate_cents,
            'emergency_available' => $this->emergency_available,
            'average_rating' => $this->average_rating,
            'total_jobs_completed' => $this->total_jobs_completed,
            'no_show_count' => $this->no_show_count,
            'sla_adherence_rate' => $this->sla_adherence_rate,
            'metadata' => $this->metadata,
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
            'trades' => $this->whenLoaded('trades', fn () => $this->trades->map(fn ($trade) => [
                'id' => $trade->id,
                'trade' => $trade->trade,
                'is_primary' => $trade->is_primary,
            ])),
        ];
    }
}
