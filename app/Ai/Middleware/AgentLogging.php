<?php

declare(strict_types=1);

namespace App\Ai\Middleware;

use Closure;
use Illuminate\Support\Facades\Log;
use Laravel\Ai\Prompts\AgentPrompt;

class AgentLogging
{
    public function handle(AgentPrompt $prompt, Closure $next)
    {
        $startTime = microtime(true);

        Log::info('Agent prompt initiated', [
            'prompt' => mb_substr($prompt->prompt, 0, 500),
        ]);

        $response = $next($prompt);

        $latencyMs = (int) ((microtime(true) - $startTime) * 1000);

        Log::info('Agent response received', [
            'latency_ms' => $latencyMs,
            'has_tool_calls' => ! empty($response->toolCalls),
        ]);

        return $response;
    }
}
