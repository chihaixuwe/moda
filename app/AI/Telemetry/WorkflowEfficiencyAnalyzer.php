<?php

namespace App\AI\Telemetry;

use Illuminate\Support\Facades\Log;

class WorkflowEfficiencyAnalyzer
{
    protected array $executions = [];

    public function recordWorkflowExecution(string $workflowId, float $duration, bool $success, array $metadata = []): void
    {
        $this->executions[] = [
            'workflow_id' => $workflowId,
            'duration' => $duration,
            'success' => $success,
            'metadata' => $metadata,
            'timestamp' => now()->toDateTimeString(),
        ];

        Log::debug('[WorkflowEfficiencyAnalyzer] Workflow execution recorded', [
            'workflow_id' => $workflowId,
            'duration' => $duration,
            'success' => $success,
        ]);
    }

    public function getWorkflowSummary(string $workflowId): array
    {
        $records = array_filter($this->executions, fn($execution) => $execution['workflow_id'] === $workflowId);
        $count = count($records);
        $successCount = count(array_filter($records, fn($execution) => $execution['success']));
        $averageDuration = $count ? array_sum(array_column($records, 'duration')) / $count : 0.0;

        return [
            'workflow_id' => $workflowId,
            'executions' => $count,
            'success_rate' => $count ? $successCount / $count : 0.0,
            'average_duration' => $averageDuration,
            'last_run' => $records[$count - 1]['timestamp'] ?? null,
        ];
    }

    public function getInefficientWorkflows(float $durationThreshold): array
    {
        $summary = [];

        foreach ($this->executions as $execution) {
            if ($execution['duration'] > $durationThreshold) {
                $summary[$execution['workflow_id']][] = $execution;
            }
        }

        return $summary;
    }
}
