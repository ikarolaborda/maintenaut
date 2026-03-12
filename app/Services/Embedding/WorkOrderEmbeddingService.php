<?php

declare(strict_types=1);

namespace App\Services\Embedding;

use App\Contracts\EmbeddingService;
use App\Models\WorkOrder;
use App\Models\WorkOrderEmbedding;

class WorkOrderEmbeddingService
{
    public function __construct(
        private readonly EmbeddingService $embeddingService,
    ) {}

    public function generateAndStore(WorkOrder $workOrder): WorkOrderEmbedding
    {
        $inputText = $this->buildInputText($workOrder);
        $hash = hash('sha256', $inputText);

        $existing = $workOrder->embedding;
        if ($existing && $existing->input_text_hash === $hash) {
            return $existing;
        }

        $embedding = $this->embeddingService->generateEmbedding($inputText);

        return WorkOrderEmbedding::query()->updateOrCreate(
            ['work_order_id' => $workOrder->id],
            [
                'embedding' => $embedding,
                'model' => $this->embeddingService->getModel(),
                'input_text_hash' => $hash,
                'dimensions' => $this->embeddingService->getDimensions(),
            ],
        );
    }

    /**
     * Placeholder for future pgvector-based similarity search.
     *
     * @return array<int, array{work_order_id: string, similarity: float}>
     */
    public function findSimilar(WorkOrder $workOrder, int $limit = 5): array
    {
        // TODO: Implement with pgvector when available
        // For now, return empty — architecture is ready for vector search
        return [];
    }

    private function buildInputText(WorkOrder $workOrder): string
    {
        $parts = [
            $workOrder->title,
            $workOrder->description,
        ];

        if ($workOrder->issue_type) {
            $parts[] = 'Issue type: '.$workOrder->issue_type;
        }

        if ($workOrder->trade) {
            $parts[] = 'Trade: '.$workOrder->trade->label();
        }

        return implode('. ', array_filter($parts));
    }
}
