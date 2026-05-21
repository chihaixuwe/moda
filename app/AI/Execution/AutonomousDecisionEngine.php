<?php

namespace App\AI\Execution;

use App\AI\Metrics\ConversionMetrics;
use App\AI\Metrics\TrendMetrics;
use App\AI\Metrics\PromptMetrics;
use App\AI\Metrics\ModelMetrics;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class AutonomousDecisionEngine
{
    protected ConversionMetrics $conversionMetrics;
    protected TrendMetrics $trendMetrics;
    protected PromptMetrics $promptMetrics;
    protected ModelMetrics $modelMetrics;

    protected array $decisionHistory = [];
    protected array $currentDecisions = [];

    public function __construct(
        ConversionMetrics $conversionMetrics,
        TrendMetrics $trendMetrics,
        PromptMetrics $promptMetrics,
        ModelMetrics $modelMetrics
    ) {
        $this->conversionMetrics = $conversionMetrics;
        $this->trendMetrics = $trendMetrics;
        $this->promptMetrics = $promptMetrics;
        $this->modelMetrics = $modelMetrics;
    }

    public function makeDecisions(): array
    {
        $decisions = [];

        $decisions['crawl'] = $this->shouldCrawl();
        $decisions['generate'] = $this->shouldGenerate();
        $decisions['list'] = $this->shouldList();
        $decisions['price_adjust'] = $this->shouldAdjustPrice();
        $decisions['recommend'] = $this->shouldRecommend();
        $decisions['advertise'] = $this->shouldAdvertise();
        $decisions['model_swap'] = $this->shouldSwapModel();

        $this->currentDecisions = $decisions;
        $this->recordDecisions($decisions);

        return $decisions;
    }

    protected function shouldCrawl(): array
    {
        $trends = $this->trendMetrics->collect();
        $styleTrends = $trends['style_trends'] ?? [];

        $shouldCrawl = !empty($styleTrends) && count($styleTrends) > 0;

        $confidence = min(0.9, count($styleTrends) / 10);

        return [
            'decision' => $shouldCrawl ? 'crawl' : 'wait',
            'confidence' => $confidence,
            'reasoning' => $shouldCrawl ? 'New style trends detected' : 'No significant trends',
            'target_sources' => array_slice(array_keys($styleTrends), 0, 5),
        ];
    }

    protected function shouldGenerate(): array
    {
        $conversion = $this->conversionMetrics->collect();
        $ctr = $conversion['ctr'] ?? 0;

        $shouldGenerate = $ctr < 0.08;

        $confidence = $shouldGenerate ? max(0.5, 1 - ($ctr / 0.08)) : 0.3;

        return [
            'decision' => $shouldGenerate ? 'generate' : 'maintain',
            'confidence' => $confidence,
            'reasoning' => $shouldGenerate ? 'CTR below threshold' : 'CTR is healthy',
            'target_count' => $shouldGenerate ? max(1, (int)((0.08 - $ctr) / 0.01 * 3)) : 0,
        ];
    }

    protected function shouldList(): array
    {
        $conversion = $this->conversionMetrics->collect();
        $cvr = $conversion['cvr'] ?? 0;

        $shouldList = $cvr > 0.03;

        $confidence = $shouldList ? min(0.9, $cvr / 0.05) : 0.2;

        return [
            'decision' => $shouldList ? 'list' : 'hold',
            'confidence' => $confidence,
            'reasoning' => $shouldList ? 'CVR above threshold' : 'CVR needs improvement',
            'priority_products' => $this->getPriorityProducts(),
        ];
    }

    protected function shouldAdjustPrice(): array
    {
        $conversion = $this->conversionMetrics->collect();
        $trends = $this->trendMetrics->collect();
        $priceTrends = $trends['price_trends'] ?? ['trend' => 'stable'];

        $shouldAdjust = $priceTrends['trend'] !== 'stable';

        $adjustment = 0;
        if ($priceTrends['trend'] === 'up') {
            $adjustment = min(0.1, ($priceTrends['price_change'] ?? 0) / 100);
        } elseif ($priceTrends['trend'] === 'down') {
            $adjustment = max(-0.1, ($priceTrends['price_change'] ?? 0) / 100);
        }

        $confidence = $shouldAdjust ? 0.6 : 0.2;

        return [
            'decision' => $shouldAdjust ? 'adjust_price' : 'hold_price',
            'confidence' => $confidence,
            'reasoning' => $shouldAdjust ? "Market trend: {$priceTrends['trend']}" : 'Price stable',
            'adjustment_percent' => $adjustment * 100,
        ];
    }

    protected function shouldRecommend(): array
    {
        $trends = $this->trendMetrics->collect();
        $styleTrends = $trends['style_trends'] ?? [];

        $shouldRecommend = !empty($styleTrends);

        $confidence = min(0.9, count($styleTrends) / 8);

        return [
            'decision' => $shouldRecommend ? 'recommend' : 'default_recommend',
            'confidence' => $confidence,
            'reasoning' => $shouldRecommend ? 'Trending styles available' : 'No strong trends',
            'trending_styles' => array_slice(array_keys($styleTrends), 0, 5),
        ];
    }

    protected function shouldAdvertise(): array
    {
        $conversion = $this->conversionMetrics->collect();
        $roi = $conversion['roi'] ?? 1;

        $shouldAdvertise = $roi > 2;

        $confidence = $shouldAdvertise ? min(0.9, ($roi - 2) / 3) : 0.3;

        return [
            'decision' => $shouldAdvertise ? 'advertise' : 'pause_advertising',
            'confidence' => $confidence,
            'reasoning' => $shouldAdvertise ? 'ROI is positive' : 'ROI needs improvement',
            'budget_multiplier' => $shouldAdvertise ? min(2, ($roi - 2) / 2 + 1) : 0.5,
        ];
    }

    protected function shouldSwapModel(): array
    {
        $topModels = $this->modelMetrics->getTopPerforming(3);

        if (empty($topModels)) {
            return [
                'decision' => 'maintain_model',
                'confidence' => 0.5,
                'reasoning' => 'No model metrics available',
            ];
        }

        $bestModel = $topModels[0];
        $currentBest = Cache::get('execution:current_best_model');

        $shouldSwap = $currentBest !== $bestModel['model_id'] && ($bestModel['fitness_score'] ?? 0) > 0.8;

        $confidence = $shouldSwap ? min(0.9, ($bestModel['fitness_score'] ?? 0)) : 0.3;

        if ($shouldSwap) {
            Cache::put('execution:current_best_model', $bestModel['model_id'], 3600);
        }

        return [
            'decision' => $shouldSwap ? 'swap_model' : 'maintain_model',
            'confidence' => $confidence,
            'reasoning' => $shouldSwap ? 'Better performing model available' : 'Current model is optimal',
            'best_model' => $bestModel['model_id'] ?? null,
            'best_model_score' => $bestModel['fitness_score'] ?? null,
        ];
    }

    protected function getPriorityProducts(): array
    {
        return [
            'trending_items' => array_slice(array_keys($this->trendMetrics->collect()['style_trends'] ?? []), 0, 10),
            'high_margin' => [],
            'low_stock' => [],
        ];
    }

    protected function recordDecisions(array $decisions): void
    {
        $this->decisionHistory[] = [
            'decisions' => $decisions,
            'timestamp' => now()->toDateTimeString(),
        ];

        if (count($this->decisionHistory) > 1000) {
            array_shift($this->decisionHistory);
        }

        Cache::put('execution:current_decisions', $decisions, 3600);
        Cache::put('execution:last_decision_time', now()->toDateTimeString(), 86400);

        Log::info('[AutonomousDecisionEngine] Decisions made', ['decisions' => $decisions]);
    }

    public function getDecisionHistory(int $limit = 20): array
    {
        return array_slice($this->decisionHistory, -$limit);
    }

    public function getCurrentDecisions(): array
    {
        return $this->currentDecisions;
    }

    public function overrideDecision(string $decisionType, string $newDecision): void
    {
        if (isset($this->currentDecisions[$decisionType])) {
            $this->currentDecisions[$decisionType]['decision'] = $newDecision;
            $this->currentDecisions[$decisionType]['overridden'] = true;
            $this->currentDecisions[$decisionType]['overridden_at'] = now()->toDateTimeString();

            Log::warning('[AutonomousDecisionEngine] Decision overridden', [
                'type' => $decisionType,
                'new_decision' => $newDecision,
            ]);
        }
    }

    public function getDashboardData(): array
    {
        return [
            'current_decisions' => $this->currentDecisions,
            'decision_history_count' => count($this->decisionHistory),
            'last_decision_time' => Cache::get('execution:last_decision_time'),
        ];
    }
}
