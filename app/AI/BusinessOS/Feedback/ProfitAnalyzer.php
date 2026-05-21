<?php

namespace App\AI\BusinessOS\Feedback;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ProfitAnalyzer
{
    protected string $analyzerId;
    protected array $config;
    protected array $analysisHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->analyzerId = uniqid('profit_analyzer_', true);
        $this->config = array_merge([
            'target_profit_margin' => 0.15,
            'reinforcement_learning_enabled' => true,
        ], $config);
        $this->analysisHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getAnalyzerId(): string
    {
        return $this->analyzerId;
    }

    public function analyze(array $data, array $decision, array $execution): array
    {
        Log::info("[ProfitAnalyzer] Analyzing profit impact", [
            'analyzer_id' => $this->analyzerId,
            'decision_id' => $decision['decision_id'] ?? 'unknown',
        ]);

        $analysis = [
            'analysis_id' => uniqid('analysis_', true),
            'decision_id' => $decision['decision_id'] ?? 'unknown',
            'execution_id' => $execution['execution_id'] ?? 'unknown',
            'analyzed_at' => Carbon::now()->toDateTimeString(),
        ];

        $financialData = $data['financial'] ?? [];
        $revenue = $financialData['revenue'] ?? 100000;
        $expenses = $financialData['expenses'] ?? 85000;
        $profit = $revenue - $expenses;
        $profitMargin = $revenue > 0 ? $profit / $revenue : 0;

        $analysis['actual_revenue'] = $revenue;
        $analysis['actual_expenses'] = $expenses;
        $analysis['actual_profit'] = $profit;
        $analysis['actual_profit_margin'] = $profitMargin;

        $action = $decision['action'] ?? 'unknown';
        $parameters = $decision['parameters'] ?? [];

        $estimatedProfitImpact = $this->estimateProfitImpact($action, $parameters, $profitMargin);
        $analysis['estimated_profit_impact'] = $estimatedProfitImpact;

        $marginDiff = $profitMargin - $this->config['target_profit_margin'];
        $analysis['margin_vs_target'] = $marginDiff;

        if ($this->config['reinforcement_learning_enabled']) {
            if ($profitMargin >= $this->config['target_profit_margin']) {
                $analysis['reinforcement'] = 'positive';
                $analysis['recommendation'] = 'Reinforce this strategy';
            } else {
                $analysis['reinforcement'] = 'negative';
                $analysis['recommendation'] = 'Adjust strategy - consider alternative actions';
            }
        }

        $analysis['completed_at'] = Carbon::now()->toDateTimeString();
        $this->analysisHistory[] = $analysis;
        $this->updatedAt = Carbon::now();

        Log::info("[ProfitAnalyzer] Profit analysis complete", [
            'profit_margin' => $profitMargin,
            'reinforcement' => $analysis['reinforcement'] ?? 'none',
        ]);

        return $analysis;
    }

    protected function estimateProfitImpact(string $action, array $parameters, float $currentMargin): float
    {
        $impact = 0.0;

        switch ($action) {
            case \App\AI\BusinessOS\Intelligence\BusinessDecisionEngine::ACTION_BUY_INVENTORY:
                $impact = -0.02;
                break;
            case \App\AI\BusinessOS\Intelligence\BusinessDecisionEngine::ACTION_SCALE_SUPPLY:
                $impact = 0.03;
                break;
            case \App\AI\BusinessOS\Intelligence\BusinessDecisionEngine::ACTION_REDUCE_COST:
                $impact = 0.02;
                break;
            case \App\AI\BusinessOS\Intelligence\BusinessDecisionEngine::ACTION_PROMOTE:
                $impact = -0.01;
                break;
            case \App\AI\BusinessOS\Intelligence\BusinessDecisionEngine::ACTION_HOLD:
                $impact = 0.0;
                break;
        }

        return $currentMargin + $impact;
    }

    public function getAnalysisHistory(): array
    {
        return $this->analysisHistory;
    }

    public function toArray(): array
    {
        return [
            'analyzer_id' => $this->analyzerId,
            'config' => $this->config,
            'analysis_history_count' => count($this->analysisHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        return "【Profit Analyzer】\n" .
               "Analyzer ID: {$this->analyzerId}\n" .
               "Target Profit Margin: " . ($this->config['target_profit_margin'] * 100) . "%\n" .
               "Analysis History: " . count($this->analysisHistory) . "\n";
    }
}
