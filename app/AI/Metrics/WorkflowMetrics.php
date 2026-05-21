<?php

namespace App\AI\Metrics;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class WorkflowMetrics
{
    protected array $workflowMetrics = [];
    protected array $history = [];

    public function __construct()
    {
        $this->loadMetrics();
    }

    public function collect(): array
    {
        $collected = [];

        foreach ($this->workflowMetrics as $workflowId => $metrics) {
            $collected[$workflowId] = array_merge($metrics, [
                'conversion_rate' => $this->calculateWorkflowConversion($workflowId),
                'failure_rate' => $this->calculateWorkflowFailureRate($workflowId),
                'avg_latency' => $this->calculateWorkflowLatency($workflowId),
                'throughput' => $this->calculateWorkflowThroughput($workflowId),
            ]);
        }

        $this->recordToHistory($collected);
        $this->saveMetrics();

        return $collected;
    }

    public function recordWorkflowExecution(string $workflowId, bool $success = true, float $latency = 0): void
    {
        $this->incrementWorkflowMetric($workflowId, 'total_executions', 1);

        if ($success) {
            $this->incrementWorkflowMetric($workflowId, 'success_count', 1);
        } else {
            $this->incrementWorkflowMetric($workflowId, 'failure_count', 1);
        }

        $this->addToWorkflowMetric($workflowId, 'total_latency', $latency);

        Log::info('[WorkflowMetrics] Workflow execution recorded', [
            'workflow_id' => $workflowId,
            'success' => $success,
            'latency' => $latency,
        ]);
    }

    public function recordWorkflowConversion(string $workflowId, float $value = 1): void
    {
        $this->incrementWorkflowMetric($workflowId, 'conversions', $value);
        Log::info('[WorkflowMetrics] Workflow conversion recorded', ['workflow_id' => $workflowId, 'value' => $value]);
    }

    public function getTopPerforming(int $limit = 10): array
    {
        $workflows = $this->workflowMetrics;

        foreach ($workflows as $workflowId => &$metrics) {
            $metrics['conversion_rate'] = $this->calculateWorkflowConversion($workflowId);
            $metrics['failure_rate'] = $this->calculateWorkflowFailureRate($workflowId);
            $metrics['avg_latency'] = $this->calculateWorkflowLatency($workflowId);
            $metrics['fitness_score'] = $this->calculateFitnessScore($metrics);
        }

        usort($workflows, fn($a, $b) => $b['fitness_score'] <=> $a['fitness_score']);

        return array_slice($workflows, 0, $limit);
    }

    protected function calculateWorkflowConversion(string $workflowId): float
    {
        $executions = $this->getWorkflowMetric($workflowId, 'total_executions', 0);
        if ($executions === 0) {
            return 0.0;
        }

        $conversions = $this->getWorkflowMetric($workflowId, 'conversions', 0);
        return round($conversions / $executions, 4);
    }

    protected function calculateWorkflowFailureRate(string $workflowId): float
    {
        $executions = $this->getWorkflowMetric($workflowId, 'total_executions', 0);
        if ($executions === 0) {
            return 0.0;
        }

        $failures = $this->getWorkflowMetric($workflowId, 'failure_count', 0);
        return round($failures / $executions, 4);
    }

    protected function calculateWorkflowLatency(string $workflowId): float
    {
        $executions = $this->getWorkflowMetric($workflowId, 'success_count', 0);
        if ($executions === 0) {
            return 0.0;
        }

        $totalLatency = $this->getWorkflowMetric($workflowId, 'total_latency', 0);
        return round($totalLatency / $executions, 2);
    }

    protected function calculateWorkflowThroughput(string $workflowId): float
    {
        $executions = $this->getWorkflowMetric($workflowId, 'total_executions', 0);
        $timeWindow = 3600;
        return round($executions / $timeWindow, 4);
    }

    protected function calculateFitnessScore(array $metrics): float
    {
        $conversionRate = $metrics['conversion_rate'] ?? 0;
        $failureRate = $metrics['failure_rate'] ?? 0;
        $avgLatency = $metrics['avg_latency'] ?? 10;

        $latencyScore = max(0.0, 1.0 - ($avgLatency / 60));
        $failurePenalty = $failureRate * 2;

        $fitness = (
            ($conversionRate * 0.6) +
            ($latencyScore * 0.4)
        ) - $failurePenalty;

        return min(1.0, max(0.0, $fitness));
    }

    public function registerWorkflow(string $workflowId, array $steps, array $metadata = []): void
    {
        $this->workflowMetrics[$workflowId] = [
            'id' => $workflowId,
            'steps' => $steps,
            'metadata' => $metadata,
            'total_executions' => 0,
            'success_count' => 0,
            'failure_count' => 0,
            'conversions' => 0,
            'total_latency' => 0,
            'created_at' => now()->toDateTimeString(),
        ];

        $this->saveMetrics();
        Log::info('[WorkflowMetrics] Workflow registered', ['workflow_id' => $workflowId]);
    }

    protected function getWorkflowMetric(string $workflowId, string $key, $default = 0)
    {
        return $this->workflowMetrics[$workflowId][$key] ?? Cache::get('metrics:workflow:' . $workflowId . ':' . $key, $default);
    }

    protected function setWorkflowMetric(string $workflowId, string $key, $value): void
    {
        if (!isset($this->workflowMetrics[$workflowId])) {
            $this->workflowMetrics[$workflowId] = ['id' => $workflowId];
        }
        $this->workflowMetrics[$workflowId][$key] = $value;
        Cache::put('metrics:workflow:' . $workflowId . ':' . $key, $value, 86400 * 7);
    }

    protected function incrementWorkflowMetric(string $workflowId, string $key, $amount = 1): void
    {
        $current = $this->getWorkflowMetric($workflowId, $key, 0);
        $this->setWorkflowMetric($workflowId, $key, $current + $amount);
    }

    protected function addToWorkflowMetric(string $workflowId, string $key, $amount = 0): void
    {
        $current = $this->getWorkflowMetric($workflowId, $key, 0);
        $this->setWorkflowMetric($workflowId, $key, $current + $amount);
    }

    protected function recordToHistory(array $data): void
    {
        $this->history[] = array_merge($data, [
            'recorded_at' => now()->toDateTimeString(),
        ]);

        if (count($this->history) > 100) {
            array_shift($this->history);
        }
    }

    protected function loadMetrics(): void
    {
        $this->workflowMetrics = Cache::get('metrics:workflow:all', []);
        $this->history = Cache::get('metrics:workflow:history', []);
    }

    protected function saveMetrics(): void
    {
        Cache::put('metrics:workflow:all', $this->workflowMetrics, 86400 * 7);
        Cache::put('metrics:workflow:history', $this->history, 86400 * 30);
    }

    public function reset(): void
    {
        $this->workflowMetrics = [];
        $this->history = [];
        Cache::forget('metrics:workflow:all');
        Cache::forget('metrics:workflow:history');
        Log::info('[WorkflowMetrics] Reset');
    }

    public function getDashboardData(): array
    {
        return [
            'workflow_count' => count($this->workflowMetrics),
            'top_performers' => $this->getTopPerforming(5),
            'history_count' => count($this->history),
        ];
    }
}
