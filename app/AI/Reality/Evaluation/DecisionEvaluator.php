<?php

namespace App\AI\Reality\Evaluation;

use App\AI\Reality\Core\WorldState;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class DecisionEvaluator
{
    protected string $evaluatorId;
    protected array $config;
    protected array $evaluationHistory;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->evaluatorId = uniqid('decision_evaluator_', true);
        $this->config = array_merge([
            'score_threshold' => 60.0,
            'enable_feedback' => true,
        ], $config);
        $this->evaluationHistory = [];
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getEvaluatorId(): string
    {
        return $this->evaluatorId;
    }

    public function evaluate(WorldState $worldState): array
    {
        Log::info("[DecisionEvaluator] Starting evaluation", [
            'evaluator_id' => $this->evaluatorId,
        ]);

        $evaluation = [
            'evaluator_id' => $this->evaluatorId,
            'evaluated_at' => Carbon::now()->toDateTimeString(),
            'revenue_score' => $this->evaluateRevenue($worldState),
            'inventory_score' => $this->evaluateInventory($worldState),
            'purchase_score' => $this->evaluatePurchases($worldState),
            'overall_score' => 0.0,
            'recommendations' => $this->generateRecommendations($worldState),
        ];

        $evaluation['overall_score'] = $this->calculateOverallScore($evaluation);

        $this->evaluationHistory[] = $evaluation;
        $this->updatedAt = Carbon::now();

        Log::info("[DecisionEvaluator] Evaluation complete", $evaluation);

        return $evaluation;
    }

    protected function evaluateRevenue(WorldState $worldState): float
    {
        $revenue = $worldState->getRevenue();
        $orders = $worldState->getOrders();

        $score = 0.0;

        if ($revenue > 0) {
            $score += 50.0;
        }

        $orderCount = count($orders);
        if ($orderCount > 10) {
            $score += 30.0;
        } elseif ($orderCount > 5) {
            $score += 15.0;
        }

        if ($revenue > 10000) {
            $score += 20.0;
        } elseif ($revenue > 5000) {
            $score += 10.0;
        }

        return min(100.0, $score);
    }

    protected function evaluateInventory(WorldState $worldState): float
    {
        $inventory = $worldState->getInventory();

        $score = 0.0;

        $itemCount = count($inventory);
        if ($itemCount > 30) {
            $score += 40.0;
        } elseif ($itemCount > 10) {
            $score += 20.0;
        }

        $totalValue = array_sum(array_map(function ($item) {
            return $item['quantity'] * $item['unit_cost'];
        }, $inventory));

        if ($totalValue > 50000) {
            $score += 40.0;
        } elseif ($totalValue > 20000) {
            $score += 20.0;
        }

        $lowStockCount = count(array_filter($inventory, function ($item) {
            return $item['quantity'] < $item['reorder_point'];
        }));

        if ($lowStockCount === 0) {
            $score += 20.0;
        } elseif ($lowStockCount < 5) {
            $score += 10.0;
        }

        return min(100.0, $score);
    }

    protected function evaluatePurchases(WorldState $worldState): float
    {
        $purchases = $worldState->getPurchases();

        $score = 0.0;

        $purchaseCount = count($purchases);
        if ($purchaseCount > 5) {
            $score += 40.0;
        } elseif ($purchaseCount > 2) {
            $score += 20.0;
        }

        $recentPurchases = array_filter($purchases, function ($purchase) {
            $createdAt = Carbon::parse($purchase['created_at']);
            return $createdAt->gte(Carbon::now()->subDays(7));
        });

        if (count($recentPurchases) > 2) {
            $score += 40.0;
        } elseif (count($recentPurchases) > 0) {
            $score += 20.0;
        }

        $deliveredPurchases = array_filter($purchases, function ($purchase) {
            return $purchase['status'] === 'delivered';
        });

        if (count($deliveredPurchases) > 0) {
            $score += 20.0;
        }

        return min(100.0, $score);
    }

    protected function calculateOverallScore(array $evaluation): float
    {
        return (
            $evaluation['revenue_score'] * 0.4 +
            $evaluation['inventory_score'] * 0.35 +
            $evaluation['purchase_score'] * 0.25
        );
    }

    protected function generateRecommendations(WorldState $worldState): array
    {
        $recommendations = [];

        $inventory = $worldState->getInventory();
        $lowStockItems = array_filter($inventory, function ($item) {
            return $item['quantity'] < $item['reorder_point'];
        });

        if (count($lowStockItems) > 0) {
            $recommendations[] = [
                'type' => 'inventory',
                'priority' => 'high',
                'message' => count($lowStockItems) . ' items need restocking',
                'items' => array_column($lowStockItems, 'sku'),
            ];
        }

        $orders = $worldState->getOrders();
        if (count($orders) > 15) {
            $recommendations[] = [
                'type' => 'sales',
                'priority' => 'medium',
                'message' => 'High order volume detected, consider increasing inventory',
            ];
        }

        $profit = $worldState->getProfit();
        if ($profit < 0) {
            $recommendations[] = [
                'type' => 'finance',
                'priority' => 'critical',
                'message' => 'Negative profit detected, review costs',
            ];
        }

        return $recommendations;
    }

    public function getEvaluationHistory(): array
    {
        return $this->evaluationHistory;
    }

    public function getLatestEvaluation(): ?array
    {
        return end($this->evaluationHistory) ?: null;
    }

    public function toArray(): array
    {
        return [
            'evaluator_id' => $this->evaluatorId,
            'config' => $this->config,
            'evaluation_history' => $this->evaluationHistory,
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $latestEvaluation = $this->getLatestEvaluation();

        $text = "【Decision Evaluator】\n";
        $text .= "Evaluator ID: {$this->evaluatorId}\n";

        if ($latestEvaluation) {
            $text .= "\nLatest Evaluation:\n";
            $text .= "  Revenue Score: " . number_format($latestEvaluation['revenue_score'], 0) . "/100\n";
            $text .= "  Inventory Score: " . number_format($latestEvaluation['inventory_score'], 0) . "/100\n";
            $text .= "  Purchase Score: " . number_format($latestEvaluation['purchase_score'], 0) . "/100\n";
            $text .= "  Overall Score: " . number_format($latestEvaluation['overall_score'], 0) . "/100\n";
            $text .= "  Recommendations: " . count($latestEvaluation['recommendations']) . "\n";
        }

        return $text;
    }
}
