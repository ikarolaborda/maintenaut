<?php

declare(strict_types=1);

namespace App\Contracts;

interface EmbeddingService
{
    /**
     * Generate an embedding vector for the given text.
     *
     * @return array<int, float>
     */
    public function generateEmbedding(string $text): array;

    /**
     * Get the model name used for embedding generation.
     */
    public function getModel(): string;

    /**
     * Get the dimensionality of the embedding vectors.
     */
    public function getDimensions(): int;
}
