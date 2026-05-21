<?php

namespace App\Runtime;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

/**
 * RuntimeGateway - 唯一的 Runtime 统一网关
 *
 * 架构：
 * Open WebUI (Frontend)
 *     ↓ API
 * RuntimeGateway
 *     ↓
 * Runtime Core (app/Runtime/)
 *     ↓
 * Laravel ERP
 *
 * 职责：
 * - 统一入口：所有 AI 操作必须经过此处
 * - 权限检查
 * - Hook 处理
 * - Workflow 编排
 * - Queue 调度
 * - ERP API 调用
 * - 日志记录
 */
class RuntimeGateway
{
    protected EventBus $events;
    protected WorkflowEngine $workflow;
    protected AgentRuntime $agent;
    protected DecisionRuntime $decision;
    protected ReplayRuntime $replay;
    protected TraceRuntime $trace;
    protected EvolutionRuntime $evolution;
    protected StreamRuntime $stream;
    protected RuntimeService $runtimeService;

    protected array $config;

    public function __construct(
        EventBus $events,
        WorkflowEngine $workflow,
        AgentRuntime $agent,
        DecisionRuntime $decision,
        ReplayRuntime $replay,
        TraceRuntime $trace,
        EvolutionRuntime $evolution,
        StreamRuntime $stream,
        RuntimeService $runtimeService
    ) {
        $this->events = $events;
        $this->workflow = $workflow;
        $this->agent = $agent;
        $this->decision = $decision;
        $this->replay = $replay;
        $this->trace = $trace;
        $this->evolution = $evolution;
        $this->stream = $stream;
        $this->runtimeService = $runtimeService;

        $this->config = config('runtime', [
            'enabled' => true,
            'log_level' => 'info',
            'event_ttl' => 300,
        ]);
    }

    /**
     * 统一的 Runtime 入口 - 处理来自 Open WebUI 的请求
     *
     * @param array $request [intent, payload, meta]
     * @return array
     */
    public function handle(array $request): array
    {
        $startTime = microtime(true);
        $requestId = uniqid('rt_', true);

        try {
            $this->log('info', "RuntimeGateway.handle', [
                'request_id' => $requestId,
                'intent' => $request['intent'] ?? 'unknown',
            ]);

            $this->events->dispatch('GatewayRequest', [
                'request_id' => $requestId,
                'request' => $request,
            ]);

            $intent = $request['intent'] ?? 'chat.general';
            $payload = $request['payload'] ?? [];
            $meta = $request['meta'] ?? [];

            $result = $this->routeIntent($intent, $payload, $meta);

            $duration = round((microtime(true) - $startTime) * 1000, 2);

            $this->events->dispatch('GatewayResponse', [
                'request_id' => $requestId,
                'intent' => $intent,
                'duration_ms' => $duration,
                'success' => true,
            ]);

            return [
                'request_id' => $requestId,
                'status' => 'success',
                'intent' => $intent,
                'result' => $result,
                'duration_ms' => $duration,
            ];

        } catch (\Throwable $e) {
            $duration = round((microtime(true) - $startTime) * 1000, 2);

            $this->log('error', "RuntimeGateway.error", [
                'request_id' => $requestId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            $this->events->dispatch('GatewayError', [
                'request_id' => $requestId,
                'error' => $e->getMessage(),
            ]);

            return [
                'request_id' => $requestId,
                'status' => 'error',
                'error' => $e->getMessage(),
                'duration_ms' => $duration,
            ];
        }
    }

    /**
     * 路由 Intent 到对应的处理器
     */
    protected function routeIntent(string $intent, array $payload, array $meta): array
    {
        switch ($intent) {
            case 'chat.general':
                return $this->handleChat($payload, $meta);

            case 'workflow.run':
                return $this->handleWorkflow($payload, $meta);

            case 'agent.run':
                return $this->handleAgent($payload, $meta);

            case 'inventory.forecast':
                return $this->handleForecast($payload, $meta);

            case 'trend.discover':
                return $this->handleTrendDiscovery($payload, $meta);

            case 'store.generate':
                return $this->handleStoreGeneration($payload, $meta);

            case 'task.create':
                return $this->handleTaskCreation($payload, $meta);

            default:
                return $this->handleFallback($intent, $payload, $meta);
        }
    }

    /**
     * 处理通用聊天
     */
    protected function handleChat(array $payload, array $meta): array
    {
        $message = $payload['message'] ?? 'Hello';

        return [
            'type' => 'chat',
            'reply' => "Received: {$message}",
            'timestamp' => now()->toIso8601String(),
        ];
    }

    /**
     * 处理 Workflow
     */
    protected function handleWorkflow(array $payload, array $meta): array
    {
        $definition = $payload['definition'] ?? [];
        return $this->runtimeService->executeWorkflow($definition);
    }

    /**
     * 处理 Agent
     */
    protected function handleAgent(array $payload, array $meta): array
    {
        $name = $payload['name'] ?? 'default-agent';
        $goal = $payload['goal'] ?? '';
        return $this->runtimeService->runAgent($name, $goal);
    }

    /**
     * 处理库存预测
     */
    protected function handleForecast(array $payload, array $meta): array
    {
        return $this->runtimeService->predictInventory($payload);
    }

    /**
     * 处理趋势发现
     */
    protected function handleTrendDiscovery(array $payload, array $meta): array
    {
        $prompt = $payload['prompt'] ?? '';
        return $this->runtimeService->discoverTrend($prompt);
    }

    /**
     * 处理 Store 生成
     */
    protected function handleStoreGeneration(array $payload, array $meta): array
    {
        return $this->runtimeService->generateStore($payload);
    }

    /**
     * 处理任务创建
     */
    protected function handleTaskCreation(array $payload, array $meta): array
    {
        $type = $payload['type'] ?? 'default';
        return $this->runtimeService->createTask($type, $payload);
    }

    /**
     * Fallback 处理
     */
    protected function handleFallback(string $intent, array $payload, array $meta): array
    {
        return [
            'type' => 'fallback',
            'message' => "Unknown intent: {$intent}",
            'available_intents' => [
                'chat.general',
                'workflow.run',
                'agent.run',
                'inventory.forecast',
                'trend.discover',
                'store.generate',
                'task.create',
            ],
        ];
    }

    /**
     * 获取 Runtime 事件流 (SSE)
     */
    public function getEventStream(string $conversationId, int $lastId = 0): array
    {
        $queue = Cache::get('runtime_events', []);

        if ($lastId === 0) {
            return $queue;
        }

        return array_slice($queue, $lastId);
    }

    /**
     * 推送事件到 Runtime
     */
    public function publishEvent(array $event): void
    {
        $queue = Cache::get('runtime_events', []);
        $queue[] = array_merge($event, [
            'timestamp' => now()->toIso8601String(),
            'id' => count($queue),
        ]);

        $queue = array_slice($queue, -100);
        Cache::put('runtime_events', $queue, $this->config['event_ttl'] ?? 300);

        $this->events->dispatch('EventPublished', $event);
    }

    /**
     * 获取 Runtime 状态
     */
    public function getStatus(): array
    {
        return [
            'runtime' => 'active',
            'version' => '1.0.0',
            'timestamp' => now()->toIso8601String(),
            'events_queued' => count(Cache::get('runtime_events', [])),
            'modules' => [
                'workflow' => true,
                'agent' => true,
                'decision' => true,
                'stream' => true,
            ],
        ];
    }

    /**
     * 日志记录
     */
    protected function log(string $level, string $message, array $context = []): void
    {
        $logLevel = $this->config['log_level'] ?? 'info';
        $levels = ['debug', 'info', 'warning', 'error'];

        if (array_search($level, $levels) >= array_search($logLevel, $levels)) {
            Log::log($level, "[RuntimeGateway] {$message}", $context);
        }
    }
}
