<?php

declare(strict_types=1);

namespace App\Services\Embedding;

use App\Contracts\EmbeddingService;
use App\Services\Ai\AzureOpenAiClient;

class AzureEmbeddingService implements EmbeddingService
{
    private const DEFAULT_MODEL = 'text-embedding-ada-002';

    private const DEFAULT_DIMENSIONS = 1536;

    public function __construct(private readonly AzureOpenAiClient $client) {}

    public function generateEmbedding(string $text): array
    {
        return $this->client->embed($this->getModel(), $text);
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
