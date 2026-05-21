<?php

namespace App\AI\Metrics;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ModelMetrics
{
    protected array $modelMetrics = [];
    protected array $history = [];

    protected array $defaultModels = [
        'flux-schnell' => ['type' => 'image', 'quality_score' => 0.91, 'speed_score' => 0.85],
        'sdxl-turbo' => ['type' => 'image', 'quality_score' => 0.85, 'speed_score' => 0.93],
        'deepseek-coder' => ['type' => 'llm', 'quality_score' => 0.97, 'speed_score' => 0.88],
        'claude-3-5-sonnet' => ['type' => 'llm', 'quality_score' => 0.95, 'speed_score' => 0.82],
        'gpt-4o' => ['type' => 'llm', 'quality_score' => 0.94, 'speed_score' => 0.85],
        'llama-3.1-70b' => ['type' => 'llm', 'quality_score' => 0.92, 'speed_score' => 0.80],
        'qwen-vl-max' => ['type' => 'vision', 'quality_score' => 0.88, 'speed_score' => 0.85],
        'bge-large-zh-v1.5' => ['type' => 'embedding', 'quality_score' => 0.86, 'speed_score' => 0.95],
    ];

    public function __construct()
    {
        $this->loadMetrics();
        $this->initializeDefaultModels();
    }

    public function collect(): array
    {
        $collected = [];

        foreach ($this->modelMetrics as $modelId => $metrics) {
            $collected[$modelId] = array_merge($metrics, [
                'quality_score' => $this->calculateQualityScore($modelId),
                'speed_score' => $this->calculateSpeedScore($modelId),
                'cost_per_token' => $this->calculateCostPerToken($modelId),
                'success_rate' => $this->calculateSuccessRate($modelId),
            ]);
        }

        $this->recordToHistory($collected);
        $this->saveMetrics();

        return $collected;
    }

    public function recordModelUsage(string $modelId, bool $success = true, float $latency = 0, int $tokens = 0, float $cost = 0): void
    {
        $this->incrementModelMetric($modelId, 'total_uses', 1);
        $this->incrementModelMetric($modelId, 'total_tokens', $tokens);
        $this->incrementModelMetric($modelId, 'total_cost', $cost);
        $this->addToModelMetric($modelId, 'total_latency', $latency);

        if ($success) {
            $this->incrementModelMetric($modelId, 'success_count', 1);
        } else {
            $this->incrementModelMetric($modelId, 'failure_count', 1);
        }

        Log::info('[ModelMetrics] Model usage recorded', [
            'model_id' => $modelId,
            'success' => $success,
            'latency' => $latency,
            'tokens' => $tokens,
            'cost' => $cost,
        ]);
    }

    public function getTopPerforming(int $limit = 10): array
    {
        $models = $this->modelMetrics;

        foreach ($models as $modelId => &$metrics) {
            $metrics['quality_score'] = $this->calculateQualityScore($modelId);
            $metrics['speed_score'] = $this->calculateSpeedScore($modelId);
            $metrics['cost_per_token'] = $this->calculateCostPerToken($modelId);
            $metrics['fitness_score'] = $this->calculateFitnessScore($metrics);
        }

        usort($models, fn($a, $b) => $b['fitness_score'] <=> $a['fitness_score']);

        return array_slice($models, 0, $limit);
    }

    protected function calculateQualityScore(string $modelId): float
    {
        return $this->modelMetrics[$modelId]['quality_score'] ?? $this->defaultModels[$modelId]['quality_score'] ?? 0.8;
    }

    protected function calculateSpeedScore(string $modelId): float
    {
        $totalUses = $this->getModelMetric($modelId, 'total_uses', 1);
        $totalLatency = $this->getModelMetric($modelId, 'total_latency', 0);

        if ($totalUses > 0) {
            $avgLatency = $totalLatency / $totalUses;
            return max(0.0, 1.0 - ($avgLatency / 10));
        }

        return $this->modelMetrics[$modelId]['speed_score'] ?? $this->defaultModels[$modelId]['speed_score'] ?? 0.8;
    }

    protected function calculateCostPerToken(string $modelId): float
    {
        $totalTokens = $this->getModelMetric($modelId, 'total_tokens', 1);
        $totalCost = $this->getModelMetric($modelId, 'total_cost', 0);

        if ($totalTokens > 0) {
            return $totalCost / $totalTokens;
        }

        return $this->modelMetrics[$modelId]['cost_per_token'] ?? 0.001;
    }

    protected function calculateSuccessRate(string $modelId): float
    {
        $totalUses = $this->getModelMetric($modelId, 'total_uses', 0);
        if ($totalUses === 0) {
            return 1.0;
        }

        $successCount = $this->getModelMetric($modelId, 'success_count', 0);
        return round($successCount / $totalUses, 4);
    }

    protected function calculateFitnessScore(array $metrics): float
    {
        $qualityScore = $metrics['quality_score'] ?? 0.8;
        $speedScore = $metrics['speed_score'] ?? 0.8;
        $costPerToken = $metrics['cost_per_token'] ?? 0.001;

        $costScore = max(0.0, 1.0 - ($costPerToken / 0.01));

        $fitness = (
            ($qualityScore * 0.4) +
            ($speedScore * 0.3) +
            ($costScore * 0.3)
        );

        return min(1.0, max(0.0, $fitness));
    }

    public function registerModel(string $modelId, array $config): void
    {
        $this->modelMetrics[$modelId] = array_merge([
            'id' => $modelId,
            'total_uses' => 0,
            'success_count' => 0,
            'failure_count' => 0,
            'total_tokens' => 0,
            'total_cost' => 0,
            'total_latency' => 0,
            'created_at' => now()->toDateTimeString(),
        ], $config);

        $this->saveMetrics();
        Log::info('[ModelMetrics] Model registered', ['model_id' => $modelId]);
    }

    protected function initializeDefaultModels(): void
    {
        foreach ($this->defaultModels as $modelId => $config) {
            if (!isset($this->modelMetrics[$modelId])) {
                $this->registerModel($modelId, $config);
            }
        }
    }

    protected function getModelMetric(string $modelId, string $key, $default = 0)
    {
        return $this->modelMetrics[$modelId][$key] ?? Cache::get('metrics:model:' . $modelId . ':' . $key, $default);
    }

    protected function setModelMetric(string $modelId, string $key, $value): void
    {
        if (!isset($this->modelMetrics[$modelId])) {
            $this->modelMetrics[$modelId] = ['id' => $modelId];
        }
        $this->modelMetrics[$modelId][$key] = $value;
        Cache::put('metrics:model:' . $modelId . ':' . $key, $value, 86400 * 7);
    }

    protected function incrementModelMetric(string $modelId, string $key, $amount = 1): void
    {
        $current = $this->getModelMetric($modelId, $key, 0);
        $this->setModelMetric($modelId, $key, $current + $amount);
    }

    protected function addToModelMetric(string $modelId, string $key, $amount = 0): void
    {
        $current = $this->getModelMetric($modelId, $key, 0);
        $this->setModelMetric($modelId, $key, $current + $amount);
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
        $this->modelMetrics = Cache::get('metrics:model:all', []);
        $this->history = Cache::get('metrics:model:history', []);
    }

    protected function saveMetrics(): void
    {
        Cache::put('metrics:model:all', $this->modelMetrics, 86400 * 7);
        Cache::put('metrics:model:history', $this->history, 86400 * 30);
    }

    public function reset(): void
    {
        $this->modelMetrics = [];
        $this->history = [];
        Cache::forget('metrics:model:all');
        Cache::forget('metrics:model:history');
        $this->initializeDefaultModels();
        Log::info('[ModelMetrics] Reset');
    }

    public function getDashboardData(): array
    {
        return [
            'model_count' => count($this->modelMetrics),
            'top_performers' => $this->getTopPerforming(5),
            'history_count' => count($this->history),
        ];
    }
}
