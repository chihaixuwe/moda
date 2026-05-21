<?php

namespace App\AI\Evolution;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class StrategyEvolutionEngine
{
    protected MutationEngine $mutationEngine;
    protected FitnessEvaluator $fitnessEvaluator;

    protected array $strategyPopulation = [];
    protected array $bestStrategies = [];
    protected array $evolutionHistory = [];

    public function __construct(MutationEngine $mutationEngine, FitnessEvaluator $fitnessEvaluator)
    {
        $this->mutationEngine = $mutationEngine;
        $this->fitnessEvaluator = $fitnessEvaluator;
    }

    public function evolve(array $fitnessScores): array
    {
        $mutations = $this->generateStrategyMutations($fitnessScores);
        $this->updateBestStrategies($fitnessScores);
        $this->recordEvolution($mutations);

        return [
            'best_strategies' => $this->bestStrategies,
            'mutations' => $mutations,
            'population_size' => count($this->strategyPopulation),
        ];
    }

    protected function updateBestStrategies(array $fitnessScores): void
    {
        $strategyEvaluations = [];

        foreach (['prompts', 'workflows', 'models', 'agents'] as $type) {
            $scores = $fitnessScores[$type] ?? [];
            foreach ($scores as $score) {
                $strategyEvaluations[] = [
                    'type' => $type,
                    'fitness_score' => $score['fitness_score'] ?? 0,
                    'strategy_id' => $score["{$type}_id"] ?? uniqid(),
                ];
            }
        }

        usort($strategyEvaluations, fn($a, $b) => $b['fitness_score'] <=> $a['fitness_score']);

        $this->bestStrategies = array_slice($strategyEvaluations, 0, 10);

        foreach ($this->bestStrategies as $strategy) {
            $this->strategyPopulation[$strategy['strategy_id']] = $strategy;
        }

        Cache::put('evolution:best_strategies', $this->bestStrategies, 86400);
    }

    protected function generateStrategyMutations(array $fitnessScores): array
    {
        $mutations = [];

        $bestPromptStrategy = $this->extractBestStrategy('prompts', $fitnessScores);
        $bestWorkflowStrategy = $this->extractBestStrategy('workflows', $fitnessScores);
        $bestModelStrategy = $this->extractBestStrategy('models', $fitnessScores);

        $combinedStrategy = $this->combineStrategies([
            $bestPromptStrategy, $bestWorkflowStrategy, $bestModelStrategy]);

        $mutations[] = [
                'type' => 'strategy_combination',
                'strategy' => $combinedStrategy,
            ];

        $mutations[] = [
                'type' => 'weight_adjustment',
                'adjustments' => $this->generateWeightAdjustments(),
            ];

        return $mutations;
    }

    protected function extractBestStrategy(string $type, array $fitnessScores): ?array
    {
        $scores = $fitnessScores[$type] ?? [];
        if (empty($scores)) {
            return $scores[0];
        }
        return null;
    }

    protected function combineStrategies(array $strategies): array
    {
        $combined = [];

        foreach ($strategies as $strategy) {
            if ($strategy) {
                $combined[] = $strategy;
            }
        }

        return $combined;
    }

    protected function generateWeightAdjustments(): array
    {
        return [
            'ctr_weight' => 0.3 + (mt_rand(-5, 5) / 100),
            'cvr_weight' => 0.3 + (mt_rand(-5, 5) / 100),
            'roi_weight' => 0.2 + (mt_rand(-5, 5) / 100),
            'latency_weight' => 0.1 + (mt_rand(-2, 2) / 100),
            'cost_weight' => 0.1 + (mt_rand(-2, 2) / 100),
        ];
    }

    public function deploy(array $mutations): array
    {
        $deployments = [];

        foreach ($mutations as $mutation) {
            $strategyId = 'strategy_' . uniqid();

            $deployments[] = [
                'strategy_id' => $strategyId,
                'mutation_type' => $mutation['type'],
                'strategy' => $mutation['strategy'] ?? $mutation,
                'status' => 'deployed',
                'deployed_at' => now()->toDateTimeString(),
            ];

            $this->strategyPopulation[$strategyId] = [
                'strategy_id' => $strategyId,
                ...$mutation,
                'created_at' => now()->toDateTimeString(),
            ];
        }

        Log::info('[StrategyEvolutionEngine] Strategies deployed', ['count' => count($deployments)]);

        return $deployments;
    }

    public function getBestStrategy(): ?array
    {
        return $this->bestStrategies[0] ?? Cache::get('evolution:best_strategies')[0] ?? null;
    }

    public function getTopStrategies(int $limit = 5): array
    {
        return array_slice($this->bestStrategies, 0, $limit);
    }

    protected function recordEvolution(array $mutations): void
    {
        $this->evolutionHistory[] = [
            'timestamp' => now()->toDateTimeString(),
            'mutations' => $mutations,
            'best_strategies_count' => count($this->bestStrategies),
            'population_size' => count($this->strategyPopulation),
        ];

        if (count($this->evolutionHistory) > 100) {
            array_shift($this->evolutionHistory);
        }
    }

    public function getDashboardData(): array
    {
        return [
            'best_strategies' => $this->bestStrategies,
            'population_size' => count($this->strategyPopulation),
            'evolution_cycles' => count($this->evolutionHistory),
            'top_performer' => $this->getBestStrategy(),
        ];
    }

    public function getEvolutionHistory(int $limit = 10): array
    {
        return array_slice($this->evolutionHistory, -$limit);
    }

    public function reset(): void
    {
        $this->strategyPopulation = [];
        $this->bestStrategies = [];
        $this->evolutionHistory = [];
        Log::info('[StrategyEvolutionEngine] Reset');
    }
}
