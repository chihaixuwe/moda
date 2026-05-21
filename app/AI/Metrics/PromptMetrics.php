<?php

namespace App\AI\Metrics;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class PromptMetrics
{
    protected array $promptMetrics = [];
    protected array $history = [];

    public function __construct()
    {
        $this->loadMetrics();
    }

    public function collect(): array
    {
        $collected = [];

        foreach ($this->promptMetrics as $promptId => $metrics) {
            $collected[$promptId] = array_merge($metrics, [
                'ctr' => $this->calculatePromptCTR($promptId),
                'cvr' => $this->calculatePromptCVR($promptId),
                'roi' => $this->calculatePromptROI($promptId),
                'sample_size' => $this->getPromptSampleSize($promptId),
            ]);
        }

        $this->recordToHistory($collected);
        $this->saveMetrics();

        return $collected;
    }

    public function recordPromptImpression(string $promptId, int $count = 1): void
    {
        $this->incrementPromptMetric($promptId, 'impressions', $count);
        Log::info('[PromptMetrics] Prompt impression recorded', ['prompt_id' => $promptId, 'count' => $count]);
    }

    public function recordPromptClick(string $promptId, int $count = 1): void
    {
        $this->incrementPromptMetric($promptId, 'clicks', $count);
        Log::info('[PromptMetrics] Prompt click recorded', ['prompt_id' => $promptId, 'count' => $count]);
    }

    public function recordPromptConversion(string $promptId, float $revenue = 0, int $count = 1): void
    {
        $this->incrementPromptMetric($promptId, 'conversions', $count);
        $this->incrementPromptMetric($promptId, 'revenue', $revenue);
        Log::info('[PromptMetrics] Prompt conversion recorded', ['prompt_id' => $promptId, 'count' => $count, 'revenue' => $revenue]);
    }

    public function getTopPerforming(int $limit = 10): array
    {
        $prompts = $this->promptMetrics;

        foreach ($prompts as $promptId => &$metrics) {
            $metrics['ctr'] = $this->calculatePromptCTR($promptId);
            $metrics['cvr'] = $this->calculatePromptCVR($promptId);
            $metrics['roi'] = $this->calculatePromptROI($promptId);
            $metrics['sample_size'] = $this->getPromptSampleSize($promptId);
            $metrics['fitness_score'] = $this->calculateFitnessScore($metrics);
        }

        usort($prompts, fn($a, $b) => $b['fitness_score'] <=> $a['fitness_score']);

        return array_slice($prompts, 0, $limit);
    }

    protected function calculatePromptCTR(string $promptId): float
    {
        $impressions = $this->getPromptMetric($promptId, 'impressions', 0);
        if ($impressions === 0) {
            return 0.0;
        }

        $clicks = $this->getPromptMetric($promptId, 'clicks', 0);
        return round($clicks / $impressions, 4);
    }

    protected function calculatePromptCVR(string $promptId): float
    {
        $clicks = $this->getPromptMetric($promptId, 'clicks', 0);
        if ($clicks === 0) {
            return 0.0;
        }

        $conversions = $this->getPromptMetric($promptId, 'conversions', 0);
        return round($conversions / $clicks, 4);
    }

    protected function calculatePromptROI(string $promptId): float
    {
        $revenue = $this->getPromptMetric($promptId, 'revenue', 0);
        $cost = $this->getPromptMetric($promptId, 'cost', 1);
        return round($revenue / $cost, 2);
    }

    protected function getPromptSampleSize(string $promptId): int
    {
        return $this->getPromptMetric($promptId, 'impressions', 0);
    }

    protected function calculateFitnessScore(array $metrics): float
    {
        $ctr = $metrics['ctr'] ?? 0;
        $cvr = $metrics['cvr'] ?? 0;
        $roi = $metrics['roi'] ?? 1;
        $sampleSize = $metrics['sample_size'] ?? 1;

        $confidenceFactor = min(1.0, $sampleSize / 100);

        $fitness = (
            ($ctr * 0.3) +
            ($cvr * 0.3) +
            (min($roi / 5.0, 1.0) * 0.2)
        ) * $confidenceFactor;

        return min(1.0, max(0.0, $fitness));
    }

    public function registerPrompt(string $promptId, string $template, array $metadata = []): void
    {
        $this->promptMetrics[$promptId] = [
            'id' => $promptId,
            'template' => $template,
            'metadata' => $metadata,
            'impressions' => 0,
            'clicks' => 0,
            'conversions' => 0,
            'revenue' => 0,
            'cost' => 0,
            'created_at' => now()->toDateTimeString(),
        ];

        $this->saveMetrics();
        Log::info('[PromptMetrics] Prompt registered', ['prompt_id' => $promptId]);
    }

    protected function getPromptMetric(string $promptId, string $key, $default = 0)
    {
        return $this->promptMetrics[$promptId][$key] ?? Cache::get('metrics:prompt:' . $promptId . ':' . $key, $default);
    }

    protected function setPromptMetric(string $promptId, string $key, $value): void
    {
        if (!isset($this->promptMetrics[$promptId])) {
            $this->promptMetrics[$promptId] = ['id' => $promptId];
        }
        $this->promptMetrics[$promptId][$key] = $value;
        Cache::put('metrics:prompt:' . $promptId . ':' . $key, $value, 86400 * 7);
    }

    protected function incrementPromptMetric(string $promptId, string $key, $amount = 1): void
    {
        $current = $this->getPromptMetric($promptId, $key, 0);
        $this->setPromptMetric($promptId, $key, $current + $amount);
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
        $this->promptMetrics = Cache::get('metrics:prompt:all', []);
        $this->history = Cache::get('metrics:prompt:history', []);
    }

    protected function saveMetrics(): void
    {
        Cache::put('metrics:prompt:all', $this->promptMetrics, 86400 * 7);
        Cache::put('metrics:prompt:history', $this->history, 86400 * 30);
    }

    public function reset(): void
    {
        $this->promptMetrics = [];
        $this->history = [];
        Cache::forget('metrics:prompt:all');
        Cache::forget('metrics:prompt:history');
        Log::info('[PromptMetrics] Reset');
    }

    public function getDashboardData(): array
    {
        return [
            'prompt_count' => count($this->promptMetrics),
            'top_performers' => $this->getTopPerforming(5),
            'history_count' => count($this->history),
        ];
    }
}
