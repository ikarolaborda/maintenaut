<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Contracts\VendorRankingService;
use App\Models\WorkOrder;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class FindBestVendorTool implements Tool
{
    public function description(): Stringable|string
    {
        return 'Find and rank the best available vendors for a work order based on trade, performance, cost, availability, and SLA adherence.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'work_order_id' => $schema->string()
                ->description('The work order UUID to find vendors for')
                ->required(),
            'limit' => $schema->integer()
                ->description('Maximum number of vendor candidates to return')
                ->default(3),
        ];
    }

    public function handle(Request $request): Stringable|string
    {
        $workOrderId = $request->get('work_order_id');
        $limit = $request->get('limit', 3);

        $workOrder = WorkOrder::find($workOrderId);
        if (! $workOrder) {
            return 'Work order not found.';
        }

        $rankingService = app(VendorRankingService::class);
        $ranked = $rankingService->rankVendors($workOrder, $limit);

        if ($ranked->isEmpty()) {
            return 'No available vendors found matching the work order requirements.';
        }

        $lines = $ranked->map(function ($dto, $index) {
            $rank = $index + 1;

            return "#{$rank} {$dto->companyName} (ID: {$dto->vendorId}) — Score: {$dto->score}/1.0"
                ."\n   Trade: {$dto->tradeMatchScore}, Performance: {$dto->performanceScore}, Cost: {$dto->costScore}, Availability: {$dto->availabilityScore}, SLA: {$dto->slaAdherenceScore}";
        });

        return "Top {$ranked->count()} vendor candidates:\n".$lines->implode("\n");
    }
}
