<?php

namespace App\AI\Telemetry;

use Illuminate\Support\Facades\Log;

class AgentPerformanceTracker
{
    protected array $performance = [];

    public function recordAgentResult(string $agentId, string $taskType, bool $success, float $latency, array $metadata = []): void
    {
        $this->performance[$agentId][] = [
            'task_type' => $taskType,
            'success' => $success,
            'latency' => $latency,
            'metadata' => $metadata,
            'recorded_at' => now()->toDateTimeString(),
        ];

        Log::debug('[AgentPerformanceTracker] Recorded agent result', [
            'agent_id' => $agentId,
            'task_type' => $taskType,
            'success' => $success,
        ]);
    }

    public function getAgentHistory(string $agentId): array
    {
        return $this->performance[$agentId] ?? [];
    }

    public function getAgentSummary(string $agentId): array
    {
        $history = $this->getAgentHistory($agentId);
        $count = count($history);
        $successCount = count(array_filter($history, fn($entry) => $entry['success']));
        $averageLatency = $count ? array_sum(array_column($history, 'latency')) / $count : 0.0;

        return [
            'agent_id' => $agentId,
            'executions' => $count,
            'success_rate' => $count ? $successCount / $count : 0.0,
            'average_latency' => $averageLatency,
            'last_run' => $history[$count - 1]['recorded_at'] ?? null,
        ];
    }

    public function getTopAgents(int $limit = 5): array
    {
        $scores = [];

        foreach ($this->performance as $agentId => $records) {
            $summary = $this->getAgentSummary($agentId);
            $scores[$agentId] = $summary['success_rate'] - ($summary['average_latency'] / 100);
        }

        arsort($scores);

        return array_slice($scores, 0, $limit, true);
    }
}
