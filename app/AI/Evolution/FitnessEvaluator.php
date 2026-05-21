<?php

namespace App\AI\Evolution;

use Illuminate\Support\Facades\Log;

class FitnessEvaluator
{
    protected array $weights = [
        'ctr' => 0.3,
        'cvr' => 0.3,
        'roi' => 0.2,
        'latency' => 0.1,
        'cost' => 0.1,
    ];

    protected array $mutationHistory = [];
    protected int $evaluationCount = 0;

    public function evaluateAll(array $analysis): array
    {
        $results = [];

        $results['prompts'] = $this->evaluatePrompts($analysis['best_prompts'] ?? []);
        $results['workflows'] = $this->evaluateWorkflows($analysis['best_workflows'] ?? []);
        $results['models'] = $this->evaluateModels($analysis['best_models'] ?? []);
        $results['agents'] = $this->evaluateAgents($analysis['best_agents'] ?? []);

        $this->evaluationCount++;

        return $results;
    }

    public function evaluatePrompts(array $prompts): array
    {
        $evaluated = [];

        foreach ($prompts as $prompt) {
            $fitness = $this->calculatePromptFitness($prompt);
            $evaluated[] = [
                'prompt_id' => $prompt['id'] ?? uniqid(),
                'fitness_score' => $fitness,
                'metrics' => $prompt,
                'should_keep' => $fitness > 0.5,
                'should_mutate' => $fitness > 0.3 && $fitness <= 0.7,
            ];
        }

        usort($evaluated, fn($a, $b) => $b['fitness_score'] <=> $a['fitness_score']);

        return $evaluated;
    }

    public function evaluateWorkflows(array $workflows): array
    {
        $evaluated = [];

        foreach ($workflows as $workflow) {
            $fitness = $this->calculateWorkflowFitness($workflow);
            $evaluated[] = [
                'workflow_id' => $workflow['id'] ?? uniqid(),
                'fitness_score' => $fitness,
                'metrics' => $workflow,
                'should_keep' => $fitness > 0.6,
                'should_mutate' => $fitness > 0.4 && $fitness <= 0.7,
            ];
        }

        usort($evaluated, fn($a, $b) => $b['fitness_score'] <=> $a['fitness_score']);

        return $evaluated;
    }

    public function evaluateModels(array $models): array
    {
        $evaluated = [];

        foreach ($models as $model) {
            $fitness = $this->calculateModelFitness($model);
            $evaluated[] = [
                'model_id' => $model['id'] ?? uniqid(),
                'fitness_score' => $fitness,
                'metrics' => $model,
                'should_keep' => $fitness > 0.5,
                'should_mutate' => $fitness > 0.3 && $fitness <= 0.6,
            ];
        }

        usort($evaluated, fn($a, $b) => $b['fitness_score'] <=> $a['fitness_score']);

        return $evaluated;
    }

    public function evaluateAgents(array $agents): array
    {
        $evaluated = [];

        foreach ($agents as $agent) {
            $fitness = $this->calculateAgentFitness($agent);
            $evaluated[] = [
                'agent_id' => $agent['id'] ?? uniqid(),
                'fitness_score' => $fitness,
                'metrics' => $agent,
                'should_keep' => $fitness > 0.5,
                'should_mutate' => $fitness > 0.3 && $fitness <= 0.6,
            ];
        }

        usort($evaluated, fn($a, $b) => $b['fitness_score'] <=> $a['fitness_score']);

        return $evaluated;
    }

    protected function calculatePromptFitness(array $prompt): float
    {
        $ctr = $prompt['ctr'] ?? 0.05;
        $cvr = $prompt['cvr'] ?? 0.02;
        $roi = $prompt['roi'] ?? 1.0;
        $sampleSize = $prompt['sample_size'] ?? 1;

        $confidenceFactor = min(1.0, $sampleSize / 100);

        $fitness = (
            ($ctr * $this->weights['ctr']) +
            ($cvr * $this->weights['cvr']) +
            (min($roi / 5.0, 1.0) * $this->weights['roi'])
        ) * $confidenceFactor;

        return min(1.0, max(0.0, $fitness));
    }

    protected function calculateWorkflowFitness(array $workflow): float
    {
        $conversionRate = $workflow['conversion_rate'] ?? 0.1;
        $failureRate = $workflow['failure_rate'] ?? 0.0;
        $avgLatency = $workflow['avg_latency'] ?? 10;

        $latencyScore = max(0.0, 1.0 - ($avgLatency / 60));
        $failurePenalty = $failureRate * 2;

        $fitness = (
            ($conversionRate * $this->weights['cvr']) +
            ($latencyScore * $this->weights['latency'])
        ) - $failurePenalty;

        return min(1.0, max(0.0, $fitness));
    }

    protected function calculateModelFitness(array $model): float
    {
        $qualityScore = $model['quality_score'] ?? 0.8;
        $speedScore = $model['speed_score'] ?? 0.7;
        $costScore = max(0.0, 1.0 - ($model['cost_per_token'] ?? 0.001) / 0.01);

        $fitness = (
            ($qualityScore * 0.4) +
            ($speedScore * 0.3) +
            ($costScore * 0.3)
        );

        return min(1.0, max(0.0, $fitness));
    }

    protected function calculateAgentFitness(array $agent): float
    {
        $taskSuccessRate = $agent['success_rate'] ?? 0.8;
        $efficiencyScore = $agent['efficiency_score'] ?? 0.7;
        $collaborationScore = $agent['collaboration_score'] ?? 0.6;

        $fitness = (
            ($taskSuccessRate * 0.5) +
            ($efficiencyScore * 0.3) +
            ($collaborationScore * 0.2)
        );

        return min(1.0, max(0.0, $fitness));
    }

    public function getBestPerformer(string $type): ?array
    {
        $history = $this->mutationHistory[$type] ?? [];
        if (empty($history)) {
            return null;
        }

        usort($history, fn($a, $b) => $b['fitness_score'] <=> $a['fitness_score']);
        return $history[0];
    }

    public function recordMutation(string $type, array $mutation): void
    {
        $this->mutationHistory[$type][] = array_merge($mutation, [
            'recorded_at' => now()->toDateTimeString(),
        ]);

        if (count($this->mutationHistory[$type]) > 100) {
            array_shift($this->mutationHistory[$type]);
        }
    }

    public function getStats(): array
    {
        return [
            'evaluation_count' => $this->evaluationCount,
            'mutation_history_count' => array_sum(array_map('count', $this->mutationHistory)),
            'weights' => $this->weights,
        ];
    }

    public function updateWeights(array $newWeights): void
    {
        $this->weights = array_merge($this->weights, $newWeights);
        Log::info('[FitnessEvaluator] Weights updated', ['weights' => $this->weights]);
    }
}
