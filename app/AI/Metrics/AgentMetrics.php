<?php

namespace App\AI\Metrics;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class AgentMetrics
{
    protected array $agentMetrics = [];
    protected array $history = [];

    public function __construct()
    {
        $this->loadMetrics();
    }

    public function collect(): array
    {
        $collected = [];

        foreach ($this->agentMetrics as $agentId => $metrics) {
            $collected[$agentId] = array_merge($metrics, [
                'success_rate' => $this->calculateAgentSuccessRate($agentId),
                'efficiency_score' => $this->calculateAgentEfficiency($agentId),
                'collaboration_score' => $this->calculateAgentCollaboration($agentId),
                'avg_response_time' => $this->calculateAgentResponseTime($agentId),
            ]);
        }

        $this->recordToHistory($collected);
        $this->saveMetrics();

        return $collected;
    }

    public function recordAgentTask(string $agentId, bool $success = true, float $responseTime = 0, array $collaborators = []): void
    {
        $this->incrementAgentMetric($agentId, 'total_tasks', 1);
        $this->addToAgentMetric($agentId, 'total_response_time', $responseTime);

        if ($success) {
            $this->incrementAgentMetric($agentId, 'success_count', 1);
        } else {
            $this->incrementAgentMetric($agentId, 'failure_count', 1);
        }

        foreach ($collaborators as $collaboratorId) {
            $this->incrementAgentMetric($agentId, 'collaborations', 1);
            $this->incrementAgentMetric($collaboratorId, 'collaborations', 1);
        }

        Log::info('[AgentMetrics] Agent task recorded', [
            'agent_id' => $agentId,
            'success' => $success,
            'response_time' => $responseTime,
            'collaborators' => $collaborators,
        ]);
    }

    public function getTopPerforming(int $limit = 10): array
    {
        $agents = $this->agentMetrics;

        foreach ($agents as $agentId => &$metrics) {
            $metrics['success_rate'] = $this->calculateAgentSuccessRate($agentId);
            $metrics['efficiency_score'] = $this->calculateAgentEfficiency($agentId);
            $metrics['collaboration_score'] = $this->calculateAgentCollaboration($agentId);
            $metrics['fitness_score'] = $this->calculateFitnessScore($metrics);
        }

        usort($agents, fn($a, $b) => $b['fitness_score'] <=> $a['fitness_score']);

        return array_slice($agents, 0, $limit);
    }

    protected function calculateAgentSuccessRate(string $agentId): float
    {
        $totalTasks = $this->getAgentMetric($agentId, 'total_tasks', 0);
        if ($totalTasks === 0) {
            return 1.0;
        }

        $successCount = $this->getAgentMetric($agentId, 'success_count', 0);
        return round($successCount / $totalTasks, 4);
    }

    protected function calculateAgentEfficiency(string $agentId): float
    {
        $totalTasks = $this->getAgentMetric($agentId, 'total_tasks', 1);
        $totalResponseTime = $this->getAgentMetric($agentId, 'total_response_time', 0);

        if ($totalTasks > 0) {
            $avgResponseTime = $totalResponseTime / $totalTasks;
            return max(0.0, 1.0 - ($avgResponseTime / 30));
        }

        return 0.8;
    }

    protected function calculateAgentCollaboration(string $agentId): float
    {
        $collaborations = $this->getAgentMetric($agentId, 'collaborations', 0);
        return min(1.0, $collaborations / 50);
    }

    protected function calculateAgentResponseTime(string $agentId): float
    {
        $totalTasks = $this->getAgentMetric($agentId, 'total_tasks', 1);
        $totalResponseTime = $this->getAgentMetric($agentId, 'total_response_time', 0);

        if ($totalTasks > 0) {
            return round($totalResponseTime / $totalTasks, 2);
        }

        return 0.0;
    }

    protected function calculateFitnessScore(array $metrics): float
    {
        $successRate = $metrics['success_rate'] ?? 0.8;
        $efficiencyScore = $metrics['efficiency_score'] ?? 0.8;
        $collaborationScore = $metrics['collaboration_score'] ?? 0.5;

        $fitness = (
            ($successRate * 0.5) +
            ($efficiencyScore * 0.3) +
            ($collaborationScore * 0.2)
        );

        return min(1.0, max(0.0, $fitness));
    }

    public function registerAgent(string $agentId, string $agentType, array $capabilities = []): void
    {
        $this->agentMetrics[$agentId] = [
            'id' => $agentId,
            'type' => $agentType,
            'capabilities' => $capabilities,
            'total_tasks' => 0,
            'success_count' => 0,
            'failure_count' => 0,
            'collaborations' => 0,
            'total_response_time' => 0,
            'created_at' => now()->toDateTimeString(),
        ];

        $this->saveMetrics();
        Log::info('[AgentMetrics] Agent registered', ['agent_id' => $agentId, 'type' => $agentType]);
    }

    protected function getAgentMetric(string $agentId, string $key, $default = 0)
    {
        return $this->agentMetrics[$agentId][$key] ?? Cache::get('metrics:agent:' . $agentId . ':' . $key, $default);
    }

    protected function setAgentMetric(string $agentId, string $key, $value): void
    {
        if (!isset($this->agentMetrics[$agentId])) {
            $this->agentMetrics[$agentId] = ['id' => $agentId];
        }
        $this->agentMetrics[$agentId][$key] = $value;
        Cache::put('metrics:agent:' . $agentId . ':' . $key, $value, 86400 * 7);
    }

    protected function incrementAgentMetric(string $agentId, string $key, $amount = 1): void
    {
        $current = $this->getAgentMetric($agentId, $key, 0);
        $this->setAgentMetric($agentId, $key, $current + $amount);
    }

    protected function addToAgentMetric(string $agentId, string $key, $amount = 0): void
    {
        $current = $this->getAgentMetric($agentId, $key, 0);
        $this->setAgentMetric($agentId, $key, $current + $amount);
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
        $this->agentMetrics = Cache::get('metrics:agent:all', []);
        $this->history = Cache::get('metrics:agent:history', []);
    }

    protected function saveMetrics(): void
    {
        Cache::put('metrics:agent:all', $this->agentMetrics, 86400 * 7);
        Cache::put('metrics:agent:history', $this->history, 86400 * 30);
    }

    public function reset(): void
    {
        $this->agentMetrics = [];
        $this->history = [];
        Cache::forget('metrics:agent:all');
        Cache::forget('metrics:agent:history');
        Log::info('[AgentMetrics] Reset');
    }

    public function getDashboardData(): array
    {
        return [
            'agent_count' => count($this->agentMetrics),
            'top_performers' => $this->getTopPerforming(5),
            'history_count' => count($this->history),
        ];
    }
}
