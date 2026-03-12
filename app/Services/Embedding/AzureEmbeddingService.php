<?php

declare(strict_types=1);

namespace App\Services\Embedding;

use App\Contracts\EmbeddingService;
use IkaroLaborda\AzureOpenAI\AzureOpenAI;

class AzureEmbeddingService implements EmbeddingService
{
    private const DEFAULT_MODEL = 'text-embedding-ada-002';

    private const DEFAULT_DIMENSIONS = 1536;

    public function generateEmbedding(string $text): array
    {
        $client = AzureOpenAI::client(deployment: $this->getModel());

        $response = $client->embeddings()->create([
            'input' => $text,
            'model' => $this->getModel(),
        ]);

        return $response->toArray()['data'][0]['embedding'] ?? [];
    }

    public function getModel(): string
    {
        return config('services.azure.embedding_deployment', self::DEFAULT_MODEL);
    }

    public function getDimensions(): int
    {
        return (int) config('services.azure.embedding_dimensions', self::DEFAULT_DIMENSIONS);
    }
}
