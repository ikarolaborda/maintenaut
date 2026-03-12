<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\VendorAssignment;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class VendorAssignmentCreated
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly VendorAssignment $assignment,
    ) {}
}
