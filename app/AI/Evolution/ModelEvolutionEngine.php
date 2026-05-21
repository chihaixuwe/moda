<?php

namespace App\AI\Evolution;

use App\AI\Metrics\ModelMetrics;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class ModelEvolutionEngine
{
    protected MutationEngine $mutationEngine;
    protected FitnessEvaluator $fitnessEvaluator;
    protected ModelMetrics $modelMetrics;

    protected array $modelPopulation = [];
    protected array $bestModels = [];
    protected array $evolutionHistory = [];

    protected array $modelRegistry = [
        'flux-schnell' => ['type' => 'image', 'quality_score' => 0.91],
        'sdxl-turbo' => ['type' => 'image', 'quality_score' => 0.85],
        'deepseek-coder' => ['type' => 'llm', 'quality_score' => 0.97],
        'claude-3-5-sonnet' => ['type' => 'llm', 'quality_score' => 0.95],
        'gpt-4o' => ['type' => 'llm', 'quality_score' => 0.94],
        'llama-3.1-70b' => ['type' => 'llm', 'quality_score' => 0.92],
        'qwen-vl-max' => ['type' => 'vision', 'quality_score' => 0.88],
        'bge-large-zh-v1.5' => ['type' => 'embedding', 'quality_score' => 0.86],
    ];

    public function __construct(MutationEngine $mutationEngine, FitnessEvaluator $fitnessEvaluator, ModelMetrics $modelMetrics)
    {
        $this->mutationEngine = $mutationEngine;
        $this->fitnessEvaluator = $fitnessEvaluator;
        $this->modelMetrics = $modelMetrics;
    }

    public function evolve(array $fitnessScores): array
    {
        $modelScores = $fitnessScores['models'] ?? [];

        if ($modelScores) {
            $this->updateBestModels($modelScores);
        }

        $mutations = $this->generateModelMutations($modelScores);
        $this->recordEvolution($mutations);

        return [
            'best_models' => $this->bestModels,
            'mutations' => $mutations,
            'population_size' => count($this->modelPopulation),
        ];
    }

    protected function updateBestModels(array $modelScores): void
    {
        $modelScores = array_filter($modelScores, fn($ms) => $ms['should_keep'] ?? false);

        usort($modelScores, fn($a, $b) => $b['fitness_score'] <=> $a['fitness_score']);

        $this->bestModels = array_slice($modelScores, 0, 5);

        foreach ($this->bestModels as $model) {
            $this->modelPopulation[$model['model_id']] = $model;
        }

        Cache::put('evolution:best_models', $this->bestModels, 86400);
    }

    protected function generateModelMutations(array $modelScores): array
    {
        $mutations = [];

        $currentModels = array_keys($this->modelRegistry);
        $currentModelList = array_map(fn($id) => ['id' => $id, ...$this->modelRegistry[$id]], $currentModels);

        $mutation = $this->mutationEngine->mutateModelSelection($currentModelList, [
            'mutation_type' => 'swap',
        ]);

        $mutations[] = [
            'type' => 'model_selection',
            'mutation' => $mutation,
        ];

        $bestForImage = $this->selectBestForTask('image');
        $bestForLLM = $this->selectBestForTask('llm');

        $mutations[] = [
            'type' => 'task_based',
            'recommendations' => [
                'image' => $bestForImage,
                'llm' => $bestForLLM,
            ],
        ];

        return $mutations;
    }

    protected function selectBestForTask(string $taskType): ?array
    {
        $taskModels = array_filter($this->modelRegistry, fn($m) => $m['type'] === $taskType);

        if (empty($taskModels)) {
            return null;
        }

        uasort($taskModels, fn($a, $b) => $b['quality_score'] <=> $a['quality_score']);

        $bestId = array_key_first($taskModels);
        return [
            'model_id' => $bestId,
            ...$taskModels[$bestId],
        ];
    }

    public function deploy(array $mutations): array
    {
        $deployments = [];

        foreach ($mutations as $mutation) {
            if ($mutation['type'] === 'model_selection') {
                $mutatedModels = $mutation['mutation']['mutated_models'] ?? [];

                foreach ($mutatedModels as $model) {
                    $modelId = $model['id'] ?? uniqid('model_');

                    $deployments[] = [
                        'model_id' => $modelId,
                        'model_config' => $model,
                        'status' => 'deployed',
                        'deployed_at' => now()->toDateTimeString(),
                    ];
                }
            }
        }

        Log::info('[ModelEvolutionEngine] Models deployed', ['count' => count($deployments)]);

        return $deployments;
    }

    public function getBestModelForTask(string $taskType): ?array
    {
        $best = $this->selectBestForTask($taskType);
        if ($best) {
            return $best;
        }

        $cachedBest = Cache::get('evolution:best_models', []);
        foreach ($cachedBest as $model) {
            if (($model['metrics']['type'] ?? null) === $taskType) {
                return $model;
            }
        }

        return null;
    }

    public function getTopModels(int $limit = 5): array
    {
        return array_slice($this->bestModels, 0, $limit);
    }

    public function registerModel(string $modelId, array $config): void
    {
        $this->modelRegistry[$modelId] = $config;
        $this->modelPopulation[$modelId] = [
            'model_id' => $modelId,
            ...$config,
            'created_at' => now()->toDateTimeString(),
        ];
    }

    protected function recordEvolution(array $mutations): void
    {
        $this->evolutionHistory[] = [
            'timestamp' => now()->toDateTimeString(),
            'mutations' => $mutations,
            'best_models_count' => count($this->bestModels),
            'population_size' => count($this->modelPopulation),
        ];

        if (count($this->evolutionHistory) > 100) {
            array_shift($this->evolutionHistory);
        }
    }

    public function getDashboardData(): array
    {
        return [
            'best_models' => $this->bestModels,
            'model_registry' => $this->modelRegistry,
            'population_size' => count($this->modelPopulation),
            'evolution_cycles' => count($this->evolutionHistory),
            'best_for_image' => $this->getBestModelForTask('image'),
            'best_for_llm' => $this->getBestModelForTask('llm'),
        ];
    }

    public function getEvolutionHistory(int $limit = 10): array
    {
        return array_slice($this->evolutionHistory, -$limit);
    }

    public function reset(): void
    {
        $this->modelPopulation = [];
        $this->bestModels = [];
        $this->evolutionHistory = [];
        Log::info('[ModelEvolutionEngine] Reset');
    }
}
