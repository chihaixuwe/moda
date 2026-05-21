<?php

namespace App\Runtime;

use Illuminate\Support\Facades\Log;

/**
 * ToolRouter - 统一的工具路由器
 *
 * 路由意图到正确的工具执行器
 */
class ToolRouter
{
    protected RuntimePublisher $publisher;

    public function __construct(RuntimePublisher $publisher)
    {
        $this->publisher = $publisher;
    }

    public function route(array $intent, string $message, array $meta = []): array
    {
        $name = $intent['intent'] ?? 'chat.general';
        $entities = $intent['entities'] ?? [];

        try {
            switch ($name) {
                case 'fashion.search':
                    return $this->handleFashionSearch($message, $entities);

                case 'workflow.start':
                    return $this->handleWorkflowStart($entities);

                default:
                    return [
                        'tool' => 'ChatFallback',
                        'result' => ['text' => 'No specific tool matched for intent: ' . $name],
                        'status' => 'fallback',
                    ];
            }
        } catch (\Throwable $e) {
            Log::error('[ToolRouter] Error routing intent', [
                'intent' => $name,
                'error' => $e->getMessage(),
            ]);
            return [
                'tool' => 'Error',
                'result' => ['error' => $e->getMessage()],
                'status' => 'error',
            ];
        }
    }

    protected function handleFashionSearch(string $query, array $filters): array
    {
        return [
            'tool' => 'FashionSearch',
            'result' => [
                'query' => $query,
                'filters' => $filters,
                'results' => [],
            ],
            'status' => 'success',
        ];
    }

    protected function handleWorkflowStart(array $entities): array
    {
        $workflow = $entities['workflow'] ?? 'default';
        $context = $entities['context'] ?? [];

        return [
            'tool' => 'WorkflowStarter',
            'result' => [
                'workflow' => $workflow,
                'context' => $context,
                'run_id' => uniqid('wf_', true),
            ],
            'status' => 'started',
        ];
    }
}
