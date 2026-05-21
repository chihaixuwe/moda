<?php

namespace App\Runtime;

use App\Memory\MemoryEngine;

/**
 * RuntimeService - 统一的 Runtime 服务
 *
 * 整合了所有 Runtime 功能
 */
class RuntimeService
{
    protected EventBus $events;
    protected WorkflowEngine $workflow;
    protected AgentRuntime $agent;
    protected DecisionRuntime $decision;
    protected ReplayRuntime $replay;
    protected TraceRuntime $trace;
    protected EvolutionRuntime $evolution;
    protected StreamRuntime $stream;
    protected MemoryEngine $memory;
    protected IntentParser $intentParser;
    protected ToolRouter $toolRouter;
    protected RuntimePublisher $publisher;

    public function __construct(
        EventBus $events,
        WorkflowEngine $workflow,
        AgentRuntime $agent,
        DecisionRuntime $decision,
        ReplayRuntime $replay,
        TraceRuntime $trace,
        EvolutionRuntime $evolution,
        StreamRuntime $stream,
        MemoryEngine $memory,
        IntentParser $intentParser,
        ToolRouter $toolRouter,
        RuntimePublisher $publisher
    ) {
        $this->events = $events;
        $this->workflow = $workflow;
        $this->agent = $agent;
        $this->decision = $decision;
        $this->replay = $replay;
        $this->trace = $trace;
        $this->evolution = $evolution;
        $this->stream = $stream;
        $this->memory = $memory;
        $this->intentParser = $intentParser;
        $this->toolRouter = $toolRouter;
        $this->publisher = $publisher;
    }

    public function createTask(string $type, array $payload): array
    {
        $this->events->dispatch('TaskCreated', ['type' => $type, 'payload' => $payload]);

        return [
            'status' => 'pending',
            'type' => $type,
            'payload' => $payload,
        ];
    }

    public function executeWorkflow(array $definition): array
    {
        return $this->workflow->run($definition);
    }

    public function runAgent(string $name, string $goal): array
    {
        return $this->agent->run($name, $goal);
    }

    public function predictInventory(array $context): array
    {
        return $this->decision->forecast($context);
    }

    public function discoverTrend(string $prompt): array
    {
        $result = $this->agent->run('trend-agent', $prompt);
        $this->memory->remember('trend', ['prompt' => $prompt, 'result' => $result]);
        return $result;
    }

    public function generateStore(array $request): array
    {
        $this->events->dispatch('ProductGenerated', ['request' => $request]);

        return [
            'store_name' => $request['name'] ?? 'Deepay AI Store',
            'landing_page' => '/stores/' . \Illuminate\Support\Str::slug($request['name'] ?? 'deepay-ai-store'),
            'shopping_list' => [
                [
                    'sku' => 'DP-001',
                    'name' => 'AI Streetwear Capsule',
                    'price' => 199,
                ],
            ],
            'marketing' => [
                'seo' => 'AI潮牌店 - 时尚潮流制造机',
                'tiktok' => 'AI潮牌今日热点风格',
                'whatsapp' => '欢迎加入 AI 潮牌会员，获取独家新品推荐。',
            ],
        ];
    }

    /**
     * 处理 Copilot 聊天消息（来自 AiFashion）
     */
    public function handleCopilot(string $message, array $meta = []): array
    {
        $intent = $this->intentParser->parse($message, $meta);

        $this->publisher->publish([
            'type' => 'intent.detected',
            'message' => 'Intent detected',
            'payload' => $intent,
        ]);

        $toolResult = $this->toolRouter->route($intent, $message, $meta);

        if (!empty($intent['workflow'] ?? null)) {
            $wfResult = $this->workflow->start($intent['workflow'], [
                'intent' => $intent,
                'toolResult' => $toolResult,
            ]);
            $this->publisher->publish([
                'type' => 'workflow.started',
                'message' => 'Workflow started',
                'payload' => $wfResult,
            ]);
        }

        return [
            'reply' => 'copilot accepted',
            'intent' => $intent,
            'tool' => $toolResult,
        ];
    }
}
