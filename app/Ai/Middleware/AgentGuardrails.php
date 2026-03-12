<?php

declare(strict_types=1);

namespace App\Ai\Middleware;

use Closure;
use Illuminate\Support\Facades\Log;
use Laravel\Ai\Prompts\AgentPrompt;

class AgentGuardrails
{
    public function handle(AgentPrompt $prompt, Closure $next)
    {
        $response = $next($prompt);

        // If structured output indicates an escalation for safety/legal, log it prominently
        if (isset($response['action']) && $response['action'] === 'escalate') {
            $reason = $response['escalation_reason'] ?? 'unknown';

            if (in_array($reason, ['safety_concern', 'legal_habitability'])) {
                Log::warning('Agent escalated for safety/legal concern', [
                    'reason' => $reason,
                    'notes' => $response['reason'] ?? '',
                ]);
            }
        }

        return $response;
    }
}
