<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\WorkOrder;
use App\Services\Embedding\WorkOrderEmbeddingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class GenerateWorkOrderEmbedding implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(
        public readonly WorkOrder $workOrder,
    ) {}

    public function handle(WorkOrderEmbeddingService $embeddingService): void
    {
        try {
            $embeddingService->generateAndStore($this->workOrder);
        } catch (\Throwable $e) {
            Log::warning('Failed to generate embedding for work order', [
                'work_order_id' => $this->workOrder->id,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
