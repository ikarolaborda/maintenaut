<?php

declare(strict_types=1);

namespace App\Services\Ai;

use Illuminate\Support\Facades\Http;
use RuntimeException;

final class AzureOpenAiClient
{
    public function chat(array $payload): array
    {
        return $this->post(config('azure-openai.deployment'), 'chat/completions', $payload);
    }

    public function embed(string $deployment, string $text): array
    {
        $response = $this->post($deployment, 'embeddings', ['input' => $text, 'model' => $deployment]);

        return $response['data'][0]['embedding'] ?? throw new RuntimeException('Azure returned no embedding.');
    }

    private function post(?string $deployment, string $operation, array $payload): array
    {
        $endpoint = rtrim((string) config('azure-openai.endpoint'), '/');
        $apiKey = config('azure-openai.api_key');

        if (blank($deployment) || blank($apiKey) || ! str_starts_with($endpoint, 'https://')) {
            throw new RuntimeException('Configure an Azure deployment, API key and HTTPS endpoint.');
        }

        $url = $endpoint.'/openai/deployments/'.rawurlencode($deployment).'/'.$operation;

        $response = Http::acceptJson()
            ->withHeaders(['api-key' => $apiKey])
            ->withQueryParameters(['api-version' => config('azure-openai.api_version')])
            ->withoutRedirecting()
            ->timeout(60)
            ->post($url, $payload)
            ->throw();

        if (! $response->successful() || ! is_array($data = $response->json())) {
            throw new RuntimeException('Unexpected response from Azure.');
        }

        return $data;
    }
}
