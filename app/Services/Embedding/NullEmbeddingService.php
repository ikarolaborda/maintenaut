<?php

declare(strict_types=1);

namespace App\Services\Embedding;

use App\Contracts\EmbeddingService;
use Illuminate\Support\Facades\Log;

/**
 * Fallback when no embedding provider credentials are configured.
 * Returns an empty vector — callers should handle gracefully.
 */
class NullEmbeddingService implements EmbeddingService
{
    public function generateEmbedding(string $text): array
    {
        Log::info('No embedding provider configured — skipping embedding generation');

        return [];
    }

    public function getModel(): string
    {
        return 'none';
    }

    public function getDimensions(): int
    {
        return 0;
    }
}
