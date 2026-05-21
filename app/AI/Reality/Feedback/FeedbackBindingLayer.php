<?php

namespace App\AI\Reality\Feedback;

use App\AI\Reality\Core\WorldState;
use App\AI\Reality\Truth\TruthEngine;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class FeedbackBindingLayer
{
    protected string $bindingId;
    protected TruthEngine $truthEngine;
    protected array $config;
    protected array $feedbackHistory;
    protected array $strategyAdjustments;
    protected array $riskWeightUpdates;
    protected array $supplierScoreUpdates;
    protected array $forecastModelUpdates;
    protected Carbon $updatedAt;

    public function __construct(
        TruthEngine $truthEngine = null,
        array $config = []
    ) {
        $this->bindingId = uniqid('feedback_binding_', true);
        $this->truthEngine = $truthEngine ?? TruthEngine::make();
        $this->config = array_merge([
            'feedback_threshold' => 0.1,
            'enable_auto_adjustment' => true,
            'learning_rate' => 0.01,
        ], $config);
        $this->feedbackHistory = [];
        $this->strategyAdjustments = [];
        $this->riskWeightUpdates = [];
        $this->supplierScoreUpdates = [];
        $this->forecastModelUpdates = [];
        $this->updatedAt = Carbon::now();
    }

    public static function make(
        TruthEngine $truthEngine = null,
        array $config = []
    ): self {
        return new self($truthEngine, $config);
    }

    public function getBindingId(): string
    {
        return $this->bindingId;
    }

    public function bind(WorldState $worldState, array $previousDecision = []): array
    {
        Log::info("[FeedbackBindingLayer] Starting feedback binding", [
            'binding_id' => $this->bindingId,
        ]);

        $truth = $this->truthEngine->calculate($worldState);

        $feedback = [
            'binding_id' => $this->bindingId,
            'feedback_id' => uniqid('feedback_', true),
            'bound_at' => Carbon::now()->toDateTimeString(),
            'truth' => $truth,
            'previous_decision' => $previousDecision,
            'real_outcomes' => $this->extractRealOutcomes($worldState, $truth),
            'adjustments' => [],
        ];

        if ($this->config['enable_auto_adjustment']) {
            $feedback['adjustments'] = $this->generateAdjustments($feedback);
        }

        $this->recordFeedback($feedback);

        Log::info("[FeedbackBindingLayer] Feedback binding complete", $feedback);

        return $feedback;
    }

    protected function extractRealOutcomes(WorldState $worldState, array $truth): array
    {
        return [
            'real_revenue' => $truth['revenue'],
            'real_costs' => $truth['costs'],
            'real_profit' => $truth['profit'],
            'real_order_count' => count($worldState->getOrders()),
            'real_inventory_count' => count($worldState->getInventory()),
            'real_purchase_count' => count($worldState->getPurchases()),
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function generateAdjustments(array $feedback): array
    {
        $adjustments = [
            'strategy_adjustment' => $this->adjustStrategy($feedback),
            'risk_weight_update' => $this->updateRiskWeights($feedback),
            'supplier_score_update' => $this->updateSupplierScores($feedback),
            'forecast_model_update' => $this->updateForecastModel($feedback),
        ];

        if ($adjustments['strategy_adjustment']) {
            $this->strategyAdjustments[] = $adjustments['strategy_adjustment'];
        }

        if ($adjustments['risk_weight_update']) {
            $this->riskWeightUpdates[] = $adjustments['risk_weight_update'];
        }

        if ($adjustments['supplier_score_update']) {
            $this->supplierScoreUpdates[] = $adjustments['supplier_score_update'];
        }

        if ($adjustments['forecast_model_update']) {
            $this->forecastModelUpdates[] = $adjustments['forecast_model_update'];
        }

        return $adjustments;
    }

    protected function adjustStrategy(array $feedback): ?array
    {
        $truth = $feedback['truth'];
        $profit = $truth['profit'];
        $profitMargin = $truth['profit_margin'];

        if ($profit < 0) {
            return [
                'adjustment_id' => uniqid('strategy_adj_', true),
                'type' => 'cost_reduction',
                'priority' => 'critical',
                'description' => 'Negative profit detected - switch to cost reduction strategy',
                'action' => 'reduce_purchase_volume',
                'applied_at' => Carbon::now()->toDateTimeString(),
            ];
        }

        if ($profitMargin < 5) {
            return [
                'adjustment_id' => uniqid('strategy_adj_', true),
                'type' => 'margin_optimization',
                'priority' => 'high',
                'description' => 'Low profit margin - optimize pricing and sourcing',
                'action' => 'review_supplier_prices',
                'applied_at' => Carbon::now()->toDateTimeString(),
            ];
        }

        if ($profitMargin > 20) {
            return [
                'adjustment_id' => uniqid('strategy_adj_', true),
                'type' => 'growth',
                'priority' => 'medium',
                'description' => 'High profit margin - consider scaling operations',
                'action' => 'increase_inventory',
                'applied_at' => Carbon::now()->toDateTimeString(),
            ];
        }

        return null;
    }

    protected function updateRiskWeights(array $feedback): ?array
    {
        $truth = $feedback['truth'];
        $alerts = $truth['alerts'];

        if (empty($alerts)) {
            return null;
        }

        $riskUpdates = [];
        foreach ($alerts as $alert) {
            if ($alert['level'] === 'critical') {
                $riskUpdates[] = [
                    'risk_type' => $alert['type'],
                    'weight_change' => '+0.5',
                    'reason' => $alert['message'],
                ];
            } elseif ($alert['level'] === 'high') {
                $riskUpdates[] = [
                    'risk_type' => $alert['type'],
                    'weight_change' => '+0.3',
                    'reason' => $alert['message'],
                ];
            }
        }

        if (empty($riskUpdates)) {
            return null;
        }

        return [
            'update_id' => uniqid('risk_update_', true),
            'updates' => $riskUpdates,
            'applied_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function updateSupplierScores(array $feedback): ?array
    {
        $realOutcomes = $feedback['real_outcomes'];

        if ($realOutcomes['real_profit'] > 0) {
            return [
                'update_id' => uniqid('supplier_update_', true),
                'action' => 'maintain_current_suppliers',
                'score_adjustment' => '+0.1',
                'reason' => 'Positive profit outcome',
                'applied_at' => Carbon::now()->toDateTimeString(),
            ];
        }

        return null;
    }

    protected function updateForecastModel(array $feedback): ?array
    {
        $realOutcomes = $feedback['real_outcomes'];

        return [
            'update_id' => uniqid('forecast_update_', true),
            'model_type' => 'demand_forecast',
            'learning_rate' => $this->config['learning_rate'],
            'new_data_point' => [
                'order_count' => $realOutcomes['real_order_count'],
                'revenue' => $realOutcomes['real_revenue'],
            ],
            'applied_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function recordFeedback(array $feedback): void
    {
        $this->feedbackHistory[] = $feedback;
        $this->updatedAt = Carbon::now();
    }

    public function getFeedbackHistory(): array
    {
        return $this->feedbackHistory;
    }

    public function getLatestFeedback(): ?array
    {
        return end($this->feedbackHistory) ?: null;
    }

    public function getStrategyAdjustments(): array
    {
        return $this->strategyAdjustments;
    }

    public function getRiskWeightUpdates(): array
    {
        return $this->riskWeightUpdates;
    }

    public function getSupplierScoreUpdates(): array
    {
        return $this->supplierScoreUpdates;
    }

    public function getForecastModelUpdates(): array
    {
        return $this->forecastModelUpdates;
    }

    public function toArray(): array
    {
        return [
            'binding_id' => $this->bindingId,
            'config' => $this->config,
            'feedback_count' => count($this->feedbackHistory),
            'strategy_adjustment_count' => count($this->strategyAdjustments),
            'risk_weight_update_count' => count($this->riskWeightUpdates),
            'supplier_score_update_count' => count($this->supplierScoreUpdates),
            'forecast_model_update_count' => count($this->forecastModelUpdates),
            'latest_feedback' => $this->getLatestFeedback(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $latestFeedback = $this->getLatestFeedback();

        $text = "【Feedback Binding Layer】\n";
        $text .= "Binding ID: {$this->bindingId}\n";
        $text .= "Total Feedbacks: " . count($this->feedbackHistory) . "\n";
        $text .= "Strategy Adjustments: " . count($this->strategyAdjustments) . "\n";
        $text .= "Risk Weight Updates: " . count($this->riskWeightUpdates) . "\n";
        $text .= "Supplier Score Updates: " . count($this->supplierScoreUpdates) . "\n";
        $text .= "Forecast Model Updates: " . count($this->forecastModelUpdates) . "\n";

        if ($latestFeedback) {
            $text .= "\nLatest Truth:\n";
            $truth = $latestFeedback['truth'];
            $text .= "  Revenue: ¥" . number_format($truth['revenue'], 2) . "\n";
            $text .= "  Costs: ¥" . number_format($truth['costs'], 2) . "\n";
            $text .= "  Profit: ¥" . number_format($truth['profit'], 2) . "\n";
        }

        return $text;
    }
}
