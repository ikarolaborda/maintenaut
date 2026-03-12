<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\TenantRepliedToWorkOrder;
use App\Jobs\RunMaintenanceCoordinator;

class ReTriageOnTenantReply
{
    public function handle(TenantRepliedToWorkOrder $event): void
    {
        RunMaintenanceCoordinator::dispatch(
            $event->workOrder,
            "Tenant replied: {$event->message}",
        );
    }
}
