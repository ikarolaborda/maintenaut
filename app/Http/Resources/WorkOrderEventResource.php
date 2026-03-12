<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\WorkOrderEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin WorkOrderEvent */
class WorkOrderEventResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'actor_type' => $this->actor_type,
            'actor_id' => $this->actor_id,
            'previous_status' => $this->previous_status,
            'new_status' => $this->new_status,
            'notes' => $this->notes,
            'payload' => $this->payload,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
