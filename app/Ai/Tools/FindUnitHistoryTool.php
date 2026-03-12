<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Models\WorkOrder;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class FindUnitHistoryTool implements Tool
{
    public function description(): Stringable|string
    {
        return 'Look up past work orders for a specific unit to identify recurring issues or relevant history.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'unit_id' => $schema->integer()
                ->description('The unit ID to look up history for')
                ->required(),
            'limit' => $schema->integer()
                ->description('Maximum number of historical work orders to return')
                ->default(10),
        ];
    }

    public function handle(Request $request): Stringable|string
    {
        $unitId = $request->get('unit_id');
        $limit = $request->get('limit', 10);

        $history = WorkOrder::query()
            ->where('unit_id', $unitId)
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get(['id', 'title', 'description', 'trade', 'urgency', 'status', 'created_at', 'issue_type']);

        if ($history->isEmpty()) {
            return 'No previous work orders found for this unit.';
        }

        $lines = $history->map(function (WorkOrder $wo) {
            $trade = $wo->trade?->label() ?? 'Unknown';
            $date = $wo->created_at->format('Y-m-d');

            return "- [{$date}] {$wo->title} (Trade: {$trade}, Status: {$wo->status->value}, Urgency: {$wo->urgency->value})";
        });

        $recurringTrades = $history->groupBy(fn (WorkOrder $wo) => $wo->trade?->value ?? 'unknown')
            ->map->count()
            ->filter(fn (int $count) => $count > 1);

        $summary = "Found {$history->count()} previous work orders for unit #{$unitId}:\n"
            .$lines->implode("\n");

        if ($recurringTrades->isNotEmpty()) {
            $recurring = $recurringTrades->map(fn (int $count, string $trade) => "{$trade}: {$count} times")->implode(', ');
            $summary .= "\n\nRecurring trades: {$recurring}";
        }

        return $summary;
    }
}
