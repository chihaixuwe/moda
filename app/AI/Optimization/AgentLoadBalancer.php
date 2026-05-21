<?php

namespace App\AI\Optimization;

use Illuminate\Support\Facades\Log;

class AgentLoadBalancer
{
    protected array $agentMetrics = [];

    public function updateAgentMetrics(string $agentId, float $load, float $successRate, array $metadata = []): void
    {
        $this->agentMetrics[$agentId] = [
            'load' => $load,
            'success_rate' => $successRate,
            'metadata' => $metadata,
            'updated_at' => now()->toDateTimeString(),
        ];

        Log::debug('[AgentLoadBalancer] Agent metrics updated', [
            'agent_id' => $agentId,
            'load' => $load,
            'success_rate' => $successRate,
        ]);
    }

    public function getLeastLoadedAgent(): ?string
    {
        if (empty($this->agentMetrics)) {
            return null;
        }

        uasort($this->agentMetrics, fn($a, $b) => $a['load'] <=> $b['load']);

        return array_key_first($this->agentMetrics);
    }

    public function rankAgents(array $agents): array
    {
        $scored = [];

        foreach ($agents as $agentId => $metrics) {
            $scored[$agentId] = ($metrics['success_rate'] * 0.6) - ($metrics['load'] * 0.4);
        }

        arsort($scored);

        return $scored;
    }

    public function recommendRebalancing(float $loadThreshold = 0.8): array
    {
        $recommendations = [];

        foreach ($this->agentMetrics as $agentId => $metrics) {
            if ($metrics['load'] >= $loadThreshold) {
                $recommendations[] = [
                    'agent_id' => $agentId,
                    'action' => 'deprioritize',
                    'load' => $metrics['load'],
                ];
            }
        }

        return [
            'recommendations' => $recommendations,
            'timestamp' => now()->toDateTimeString(),
        ];
    }
}
