<?php

namespace App\AI\Evolution;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class StrategyRewriter
{
    protected string $rewriterId;
    protected array $config;
    protected array $rewriteHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->rewriterId = uniqid('strategy_', true);
        $this->config = array_merge([
            'enable_rewrite' => true,
            'default_objective' => 'balanced',
        ], $config);
        $this->rewriteHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getRewriterId(): string
    {
        return $this->rewriterId;
    }

    public function rewrite(array $strategy, array $context = []): array
    {
        Log::info("[StrategyRewriter] Starting strategy rewrite", [
            'rewriter_id' => $this->rewriterId,
        ]);

        $rewrite = [
            'rewrite_id' => uniqid('rewrite_', true),
            'old_strategy' => $strategy,
            'context' => $context,
            'started_at' => Carbon::now()->toDateTimeString(),
        ];

        $newStrategy = $this->generateNewStrategy($strategy, $context);

        $rewrite['new_strategy'] = $newStrategy;
        $rewrite['differences'] = $this->calculateDifferences($strategy, $newStrategy);
        $rewrite['completed_at'] = Carbon::now()->toDateTimeString();
        $rewrite['applied'] = $this->config['enable_rewrite'];

        $this->rewriteHistory[] = $rewrite;
        $this->updatedAt = Carbon::now();

        Log::info("[StrategyRewriter] Strategy rewrite complete", [
            'rewrite_id' => $rewrite['rewrite_id'],
        ]);

        return $rewrite;
    }

    protected function generateNewStrategy(array $strategy, array $context): array
    {
        $riskLevel = $context['risk_level'] ?? 0.3;
        $growthRate = $context['growth_rate'] ?? 0.03;
        $marketVolatility = $context['market_volatility'] ?? 0.1;

        $objective = 'profit + survival + expansion';
        $weights = [
            'profit' => 0.5,
            'risk' => 0.3,
            'growth' => 0.2,
        ];

        if ($riskLevel > 0.5) {
            $objective = 'survival + stability + controlled_growth';
            $weights = [
                'profit' => 0.2,
                'risk' => 0.6,
                'growth' => 0.2,
            ];
        } elseif ($growthRate > 0.05) {
            $objective = 'growth + market_share + innovation';
            $weights = [
                'profit' => 0.3,
                'risk' => 0.2,
                'growth' => 0.5,
            ];
        } elseif ($marketVolatility > 0.2) {
            $objective = 'stability + risk_mitigation + cash_flow';
            $weights = [
                'profit' => 0.35,
                'risk' => 0.45,
                'growth' => 0.2,
            ];
        }

        return [
            'objective' => $objective,
            'weights' => $weights,
            'time_horizon' => [
                'short_term' => '0-3 months',
                'mid_term' => '3-12 months',
                'long_term' => '1-5 years',
            ],
            'decision_rules' => [
                'max_risk_exposure' => max(0.1, 0.5 - $riskLevel * 0.5),
                'min_cash_reserve' => 0.1 + $marketVolatility * 0.2,
                'growth_investment_rate' => max(0.05, 0.3 * $growthRate),
            ],
            'adaptation_mode' => $this->getAdaptationMode($riskLevel, $growthRate, $marketVolatility),
        ];
    }

    protected function getAdaptationMode(float $riskLevel, float $growthRate, float $marketVolatility): string
    {
        if ($riskLevel > 0.5) {
            return 'conservative';
        } elseif ($growthRate > 0.05) {
            return 'aggressive';
        } elseif ($marketVolatility > 0.2) {
            return 'defensive';
        }
        return 'balanced';
    }

    protected function calculateDifferences(array $old, array $new): array
    {
        $differences = [];

        if (($old['objective'] ?? '') !== ($new['objective'] ?? '')) {
            $differences[] = [
                'field' => 'objective',
                'old' => $old['objective'] ?? 'unknown',
                'new' => $new['objective'] ?? 'unknown',
            ];
        }

        $oldWeights = $old['weights'] ?? [];
        $newWeights = $new['weights'] ?? [];
        foreach (['profit', 'risk', 'growth'] as $key) {
            if (($oldWeights[$key] ?? 0) !== ($newWeights[$key] ?? 0)) {
                $differences[] = [
                    'field' => "weight_{$key}",
                    'old' => $oldWeights[$key] ?? 0,
                    'new' => $newWeights[$key] ?? 0,
                ];
            }
        }

        return $differences;
    }

    public function getRewriteHistory(): array
    {
        return $this->rewriteHistory;
    }

    public function getLatestRewrite(): ?array
    {
        return end($this->rewriteHistory) ?: null;
    }

    public function toArray(): array
    {
        return [
            'rewriter_id' => $this->rewriterId,
            'config' => $this->config,
            'rewrite_history_count' => count($this->rewriteHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Strategy Rewriter】\n";
        $text .= "Rewriter ID: {$this->rewriterId}\n";
        $text .= "Rewrite History: " . count($this->rewriteHistory) . "\n";
        $text .= "Rewrite Enabled: " . ($this->config['enable_rewrite'] ? 'Yes' : 'No') . "\n";

        $latest = $this->getLatestRewrite();
        if ($latest) {
            $text .= "\nLatest Rewrite:\n";
            $text .= "  Differences: " . count($latest['differences']) . "\n";
            if ($latest['new_strategy']) {
                $text .= "  Objective: " . ($latest['new_strategy']['objective'] ?? 'unknown') . "\n";
            }
        }

        return $text;
    }
}
