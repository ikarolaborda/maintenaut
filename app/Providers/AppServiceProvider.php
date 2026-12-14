<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\AiDecisionEngine;
use App\Contracts\EmbeddingService;
use App\Contracts\VendorRankingService;
use App\Events\TenantRepliedToWorkOrder;
use App\Events\WorkOrderSubmitted;
use App\Listeners\ReTriageOnTenantReply;
use App\Listeners\TriageNewWorkOrder;
use App\Services\Ai\AzureResponsesDecisionEngine;
use App\Services\Ai\LaravelAiDecisionEngine;
use App\Services\Ai\NullDecisionEngine;
use App\Services\Embedding\AzureEmbeddingService;
use App\Services\Embedding\NullEmbeddingService;
use App\Services\Vendor\VendorRankingServiceImpl;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    private const PROVIDER_AZURE = 'azure';

    public function register(): void
    {
        $this->app->bind(AiDecisionEngine::class, $this->resolveDecisionEngine());
        $this->app->bind(EmbeddingService::class, $this->resolveEmbeddingService());
        $this->app->bind(VendorRankingService::class, VendorRankingServiceImpl::class);
    }

    public function boot(): void
    {
        Event::listen(WorkOrderSubmitted::class, TriageNewWorkOrder::class);
        Event::listen(TenantRepliedToWorkOrder::class, ReTriageOnTenantReply::class);
    }

    /**
     * AI_PROVIDER env var takes precedence when multiple credentials coexist.
     * Without it, auto-detects: the Azure client → Laravel AI → Null fallback.
     */
    private function resolveDecisionEngine(): string
    {
        $explicit = config('ai.default');

        if ($explicit === self::PROVIDER_AZURE && $this->hasAzureCredentials()) {
            return AzureResponsesDecisionEngine::class;
        }

        if (filled($explicit) && $explicit !== self::PROVIDER_AZURE && $this->hasLaravelAiCredentials()) {
            return LaravelAiDecisionEngine::class;
        }

        // Auto-detect when AI_PROVIDER is not set
        if ($this->hasAzureCredentials()) {
            return AzureResponsesDecisionEngine::class;
        }

        if ($this->hasLaravelAiCredentials()) {
            return LaravelAiDecisionEngine::class;
        }

        return NullDecisionEngine::class;
    }

    /**
     * Embedding provider follows the same explicit/auto-detect pattern.
     * Only the Azure client supports embeddings directly; others use NullEmbeddingService.
     */
    private function resolveEmbeddingService(): string
    {
        $explicit = config('ai.default');

        if ($explicit === self::PROVIDER_AZURE && $this->hasAzureCredentials()) {
            return AzureEmbeddingService::class;
        }

        if (filled($explicit) && $explicit !== self::PROVIDER_AZURE) {
            return NullEmbeddingService::class;
        }

        if ($this->hasAzureCredentials()) {
            return AzureEmbeddingService::class;
        }

        return NullEmbeddingService::class;
    }

    private function hasAzureCredentials(): bool
    {
        return filled(config('azure-openai.api_key'))
            && filled(config('azure-openai.endpoint'));
    }

    private function hasLaravelAiCredentials(): bool
    {
        $providers = config('ai.providers', []);

        foreach ($providers as $provider) {
            if (filled($provider['key'] ?? null)) {
                return true;
            }
        }

        return false;
    }
}
