<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\WorkOrderSubmitted;
use App\Jobs\GenerateWorkOrderEmbedding;
use App\Jobs\RunMaintenanceCoordinator;

class TriageNewWorkOrder
{
    public function handle(WorkOrderSubmitted $event): void
    {
        RunMaintenanceCoordinator::dispatch($event->workOrder);
        GenerateWorkOrderEmbedding::dispatch($event->workOrder);
    }
}
