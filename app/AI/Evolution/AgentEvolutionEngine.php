<?php

namespace App\AI\Evolution;

use App\AI\Metrics\AgentMetrics;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class AgentEvolutionEngine
{
    protected MutationEngine $mutationEngine;
    protected FitnessEvaluator $fitnessEvaluator;
    protected AgentMetrics $agentMetrics;

    protected array $agentPopulation = [];
    protected array $bestAgents = [];
    protected array $evolutionHistory = [];

    public function __construct(MutationEngine $mutationEngine, FitnessEvaluator $fitnessEvaluator, AgentMetrics $agentMetrics)
    {
        $this->mutationEngine = $mutationEngine;
        $this->fitnessEvaluator = $fitnessEvaluator;
        $this->agentMetrics = $agentMetrics;
    }

    public function evolve(array $fitnessScores): array
    {
        $agentScores = $fitnessScores['agents'] ?? [];

        if ($agentScores) {
            $this->updateBestAgents($agentScores);
        }

        $mutations = $this->generateAgentMutations($agentScores);
        $this->recordEvolution($mutations);

        return [
            'best_agents' => $this->bestAgents,
            'mutations' => $mutations,
            'population_size' => count($this->agentPopulation),
        ];
    }

    protected function updateBestAgents(array $agentScores): void
    {
        $agentScores = array_filter($agentScores, fn($as) => $as['should_keep'] ?? false);

        usort($agentScores, fn($a, $b) => $b['fitness_score'] <=> $a['fitness_score']);

        $this->bestAgents = array_slice($agentScores, 0, 5);

        foreach ($this->bestAgents as $agent) {
            $this->agentPopulation[$agent['agent_id']] = $agent;
        }

        Cache::put('evolution:best_agents', $this->bestAgents, 86400);
    }

    protected function generateAgentMutations(array $agentScores): array
    {
        $mutations = [];

        $candidates = array_filter($agentScores, fn($as) => $as['should_mutate'] ?? false);

        foreach ($candidates as $candidate) {
            $agentConfig = $candidate['metrics'] ?? [];

            $mutatedConfig = $this->mutateAgentConfig($agentConfig);

            $mutations[] = [
                'parent_agent_id' => $candidate['agent_id'],
                'parent_fitness' => $candidate['fitness_score'],
                'mutated_config' => $mutatedConfig,
            ];
        }

        return $mutations;
    }

    protected function mutateAgentConfig(array $config): array
    {
        $mutated = $config;

        if (isset($config['temperature'])) {
            $mutated['temperature'] = min(1.0, max(0.1, $config['temperature'] + (mt_rand(-10, 10) / 100)));
        }

        if (isset($config['max_tokens'])) {
            $mutated['max_tokens'] = max(256, $config['max_tokens'] + mt_rand(-256, 256));
        }

        if (isset($config['strategies'])) {
            $strategies = $config['strategies'];
            shuffle($strategies);
            $mutated['strategies'] = $strategies;
        }

        return $mutated;
    }

    public function deploy(array $mutations): array
    {
        $deployments = [];

        foreach ($mutations as $mutation) {
            $agentId = 'agent_variant_' . uniqid();

            $deployments[] = [
                'agent_id' => $agentId,
                'parent_agent_id' => $mutation['parent_agent_id'] ?? null,
                'config' => $mutation['mutated_config'] ?? [],
                'status' => 'deployed',
                'deployed_at' => now()->toDateTimeString(),
            ];

            $this->agentPopulation[$agentId] = [
                'agent_id' => $agentId,
                'config' => $mutation['mutated_config'] ?? [],
                'source' => 'mutation',
                'created_at' => now()->toDateTimeString(),
            ];
        }

        Log::info('[AgentEvolutionEngine] Agents deployed', ['count' => count($deployments)]);

        return $deployments;
    }

    public function getBestAgent(): ?array
    {
        return $this->bestAgents[0] ?? Cache::get('evolution:best_agents')[0] ?? null;
    }

    public function getTopAgents(int $limit = 3): array
    {
        return array_slice($this->bestAgents, 0, $limit);
    }

    public function registerAgent(string $agentId, array $config, array $metadata = []): void
    {
        $this->agentPopulation[$agentId] = [
            'agent_id' => $agentId,
            'config' => $config,
            'metadata' => $metadata,
            'created_at' => now()->toDateTimeString(),
        ];
    }

    protected function recordEvolution(array $mutations): void
    {
        $this->evolutionHistory[] = [
            'timestamp' => now()->toDateTimeString(),
            'mutations' => $mutations,
            'best_agents_count' => count($this->bestAgents),
            'population_size' => count($this->agentPopulation),
        ];

        if (count($this->evolutionHistory) > 100) {
            array_shift($this->evolutionHistory);
        }
    }

    public function getDashboardData(): array
    {
        return [
            'best_agents' => $this->bestAgents,
            'population_size' => count($this->agentPopulation),
            'evolution_cycles' => count($this->evolutionHistory),
            'top_performer' => $this->getBestAgent(),
        ];
    }

    public function getEvolutionHistory(int $limit = 10): array
    {
        return array_slice($this->evolutionHistory, -$limit);
    }

    public function reset(): void
    {
        $this->agentPopulation = [];
        $this->bestAgents = [];
        $this->evolutionHistory = [];
        Log::info('[AgentEvolutionEngine] Reset');
    }
}
