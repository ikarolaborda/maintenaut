<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\EscalationReason;
use App\Models\WorkOrder;
use App\Services\WorkOrder\EscalationService;
use App\Services\WorkOrder\SlaCalculationService;
use Illuminate\Console\Command;

class CheckSlaBreachesCommand extends Command
{
    protected $signature = 'work-orders:check-sla';

    protected $description = 'Check for SLA breaches and approaching breaches, escalate as needed';

    public function handle(
        SlaCalculationService $slaService,
        EscalationService $escalationService,
    ): int {
        $activeOrders = WorkOrder::query()
            ->active()
            ->whereNotNull('sla_due_at')
            ->get();

        $breached = 0;
        $approaching = 0;

        foreach ($activeOrders as $workOrder) {
            if ($slaService->isBreaching($workOrder)) {
                $escalationService->escalate(
                    $workOrder,
                    EscalationReason::SlaBreach,
                    'Automated SLA breach detection',
                );
                $breached++;
            } elseif ($slaService->isApproachingBreach($workOrder)) {
                $approaching++;
            }
        }

        $this->info("SLA check complete: {$breached} breached, {$approaching} approaching breach.");

        return self::SUCCESS;
    }
}
