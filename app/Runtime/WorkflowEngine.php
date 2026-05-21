<?php

namespace App\Runtime;

/**
 * WorkflowEngine - 统一的工作流引擎
 *
 * 整合了两个 WorkflowEngine 的功能
 */
class WorkflowEngine
{
    protected EventBus $events;

    public function __construct(EventBus $events)
    {
        $this->events = $events;
    }

    /**
     * 运行工作流定义
     */
    public function run(array $definition): array
    {
        $this->events->dispatch('WorkflowTriggered', ['definition' => $definition]);

        $steps = $definition['steps'] ?? [];
        $executed = [];

        foreach ($steps as $step) {
            $executed[] = $step;
            $this->events->dispatch('WorkflowStepExecuted', ['step' => $step]);
        }

        return [
            'status' => 'completed',
            'steps' => $executed,
            'result' => [
                'summary' => 'Workflow executed successfully',
            ],
        ];
    }

    /**
     * 按名称启动工作流（来自 AiFashion）
     */
    public function start(string $workflowName, array $context = []): array
    {
        $this->events->dispatch('WorkflowStarted', [
            'workflow' => $workflowName,
            'context' => $context,
        ]);

        return [
            'workflow' => $workflowName,
            'status' => 'started',
            'run_id' => uniqid('wf_', true),
            'context' => $context,
        ];
    }
}
