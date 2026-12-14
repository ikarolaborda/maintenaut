<?php

declare(strict_types=1);

use App\Ai\Agents\MaintenanceCoordinatorAgent;
use App\Enums\AgentAction;
use App\Models\AgentRun;
use App\Models\WorkOrder;
use App\Services\Ai\AzureResponsesDecisionEngine;
use App\Services\Embedding\AzureEmbeddingService;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Http::preventStrayRequests();
    config([
        'azure-openai.endpoint' => 'https://inference.example.test/',
        'azure-openai.deployment' => 'triage',
        'azure-openai.api_key' => 'test-only',
        'azure-openai.api_version' => '2024-10-21',
        'services.azure.embedding_deployment' => 'vectors',
    ]);
});

it('records the triage decision from the chat deployment', function () {
    $order = WorkOrder::factory()->create();
    $reply = ['choices' => [['message' => ['content' => '{"action":"escalate","reason":"Leak near wiring"}']]]];
    Http::fake(['inference.example.test/*' => Http::response($reply)]);

    $result = app(AzureResponsesDecisionEngine::class)->triage($order, 'Water near outlet');

    expect($result->action)->toBe(AgentAction::Escalate)
        ->and($result->reason)->toBe('Leak near wiring')
        ->and(AgentRun::where('work_order_id', $order->id)->sole()->raw_response)->toEqual($reply)
        ->and($order->refresh()->last_agent_action_at)->not->toBeNull();

    Http::assertSent(fn (Request $request) => $request->method() === 'POST'
        && $request->url() === 'https://inference.example.test/openai/deployments/triage/chat/completions?api-version=2024-10-21'
        && $request->hasHeader('api-key', 'test-only')
        && str_contains($request['messages'][1]['content'], 'Water near outlet')
        && $request['response_format']['type'] === 'json_object');
});

it('escalates an unusable triage answer for human review', function (string $content) {
    Http::fake(['*' => Http::response(['choices' => [['message' => ['content' => $content]]]])]);

    $result = app(AzureResponsesDecisionEngine::class)->triage(WorkOrder::factory()->create());

    expect($result->action)->toBe(AgentAction::Escalate)
        ->and(AgentRun::sole()->action)->toBe(AgentAction::Escalate);
})->with(['not json', '{"action":"unknown"}']);

it('uses the separate deployment for embeddings', function () {
    Http::fake(['*' => Http::response(['data' => [['embedding' => [0.1, 0.2]]]])]);

    expect(app(AzureEmbeddingService::class)->generateEmbedding('Leak'))->toBe([0.1, 0.2]);
    Http::assertSent(fn (Request $request) => $request->url() === 'https://inference.example.test/openai/deployments/vectors/embeddings?api-version=2024-10-21'
        && $request['input'] === 'Leak');
});

it('surfaces rate limits without recording a false decision', function () {
    Http::fake(['*' => Http::response([], 429)]);

    expect(fn () => app(AzureResponsesDecisionEngine::class)->triage(WorkOrder::factory()->create()))
        ->toThrow(RequestException::class);
    expect(AgentRun::count())->toBe(0);
});

it('loads the maintenance agent and its tools with the installed AI package', function () {
    $agent = new MaintenanceCoordinatorAgent(WorkOrder::factory()->create());

    expect($agent->tools())->toHaveCount(5);
});
