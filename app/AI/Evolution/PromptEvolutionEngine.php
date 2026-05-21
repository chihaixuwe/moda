<?php

namespace App\AI\Evolution;

use App\AI\Metrics\PromptMetrics;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class PromptEvolutionEngine
{
    protected MutationEngine $mutationEngine;
    protected FitnessEvaluator $fitnessEvaluator;
    protected PromptMetrics $promptMetrics;

    protected array $promptPopulation = [];
    protected array $bestPrompts = [];
    protected array $evolutionHistory = [];

    public function __construct(MutationEngine $mutationEngine, FitnessEvaluator $fitnessEvaluator, PromptMetrics $promptMetrics)
    {
        $this->mutationEngine = $mutationEngine;
        $this->fitnessEvaluator = $fitnessEvaluator;
        $this->promptMetrics = $promptMetrics;
    }

    public function evolve(array $fitnessScores): array
    {
        $promptScores = $fitnessScores['prompts'] ?? [];

        if (empty($promptScores)) {
            $this->updateBestPrompts($promptScores);
        }

        $mutations = $this->generatePromptMutations($promptScores);
        $this->recordEvolution($mutations);

        return [
            'best_prompts' => $this->bestPrompts,
            'mutations' => $mutations,
            'population_size' => count($this->promptPopulation),
        ];
    }

    protected function updateBestPrompts(array $promptScores): void
    {
        $promptScores = array_filter($promptScores, fn($ps) => $ps['should_keep'] ?? false);

        usort($promptScores, fn($a, $b) => $b['fitness_score'] <=> $a['fitness_score']);

        $this->bestPrompts = array_slice($promptScores, 0, 10);

        foreach ($this->bestPrompts as $prompt) {
            $this->promptPopulation[$prompt['prompt_id']] = $prompt;
        }

        Cache::put('evolution:best_prompts', $this->bestPrompts, 86400);
    }

    protected function generatePromptMutations(array $promptScores): array
    {
        $mutations = [];

        $candidates = array_filter($promptScores, fn($ps) => $ps['should_mutate'] ?? false);

        foreach ($candidates as $candidate) {
            $promptTemplate = $candidate['metrics']['template'] ?? 'Design a fashion item.';

            $mutation = $this->mutationEngine->mutatePrompt($promptTemplate, [
                'temperature' => 0.7,
            ]);

            $mutations[] = [
                'parent_prompt_id' => $candidate['prompt_id'],
                'parent_fitness' => $candidate['fitness_score'],
                'mutation' => $mutation,
            ];
        }

        if (empty($mutations) && !empty($this->bestPrompts)) {
            $bestPrompt = $this->bestPrompts[0];
            $bestTemplate = $bestPrompt['metrics']['template'] ?? 'Design a fashion item.';

            $mutation = $this->mutationEngine->mutatePrompt($bestTemplate, [
                'temperature' => 0.5,
            ]);

            $mutations[] = [
                'parent_prompt_id' => $bestPrompt['prompt_id'],
                'parent_fitness' => $bestPrompt['fitness_score'],
                'mutation' => $mutation,
            ];
        }

        return $mutations;
    }

    public function deploy(array $mutations): array
    {
        $deployments = [];

        foreach ($mutations as $mutation) {
            $mutationId = $mutation['mutation']['mutation_id'] ?? uniqid();
            $variants = $mutation['mutation']['variants'] ?? [];

            foreach ($variants as $variant) {
                $promptId = 'prompt_variant_' . uniqid();

                $deployments[] = [
                    'prompt_id' => $promptId,
                    'mutation_id' => $mutationId,
                    'template' => $variant['mutated'] ?? $variant['child'] ?? null,
                    'mutation_type' => $mutation['mutation']['mutation_type'],
                    'status' => 'deployed',
                    'deployed_at' => now()->toDateTimeString(),
                ];

                $this->promptPopulation[$promptId] = [
                    'prompt_id' => $promptId,
                    'template' => $variant['mutated'] ?? $variant['child'] ?? null,
                    'source' => 'mutation',
                    'created_at' => now()->toDateTimeString(),
                ];
            }
        }

        Log::info('[PromptEvolutionEngine] Prompts deployed', ['count' => count($deployments)]);

        return $deployments;
    }

    public function getBestPrompt(): ?array
    {
        return $this->bestPrompts[0] ?? Cache::get('evolution:best_prompts')[0] ?? null;
    }

    public function getTopPrompts(int $limit = 5): array
    {
        return array_slice($this->bestPrompts, 0, $limit);
    }

    public function registerPrompt(string $promptId, string $template, array $metadata = []): void
    {
        $this->promptPopulation[$promptId] = [
            'prompt_id' => $promptId,
            'template' => $template,
            'metadata' => $metadata,
            'created_at' => now()->toDateTimeString(),
        ];
    }

    protected function recordEvolution(array $mutations): void
    {
        $this->evolutionHistory[] = [
            'timestamp' => now()->toDateTimeString(),
            'mutations' => $mutations,
            'best_prompts_count' => count($this->bestPrompts),
            'population_size' => count($this->promptPopulation),
        ];

        if (count($this->evolutionHistory) > 100) {
            array_shift($this->evolutionHistory);
        }
    }

    public function getDashboardData(): array
    {
        return [
            'best_prompts' => $this->bestPrompts,
            'population_size' => count($this->promptPopulation),
            'evolution_cycles' => count($this->evolutionHistory),
            'top_performer' => $this->getBestPrompt(),
        ];
    }

    public function getEvolutionHistory(int $limit = 10): array
    {
        return array_slice($this->evolutionHistory, -$limit);
    }

    public function reset(): void
    {
        $this->promptPopulation = [];
        $this->bestPrompts = [];
        $this->evolutionHistory = [];
        Log::info('[PromptEvolutionEngine] Reset');
    }
}
