<?php

namespace App\AI\Procurement;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class PurchaseOptimizer
{
    protected string $optimizerId;
    protected array $config;
    protected array $metadata;

    public function __construct(array $config = [])
    {
        $this->optimizerId = uniqid('purchase_optimizer_', true);
        $this->config = array_merge([
            'min_order_quantity' => 50,
            'max_order_quantity' => 2000,
            'target_stock_days' => 45,
            'safety_buffer_factor' => 1.2,
            'risk_penalty_factor' => 0.1,
        ], $config);
        $this->metadata = [];
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getOptimizerId(): string
    {
        return $this->optimizerId;
    }

    public function getConfig(): array
    {
        return $this->config;
    }

    public function getMetadata(): array
    {
        return $this->metadata;
    }

    public function setMetadata(array $metadata): self
    {
        $this->metadata = $metadata;
        return $this;
    }

    public function addMetadata(string $key, mixed $value): self
    {
        $this->metadata[$key] = $value;
        return $this;
    }

    public function optimize(ProcurementContext $context, array $demandForecast, array $bestSupplier): array
    {
        Log::info("[PurchaseOptimizer] Starting optimization", [
            'optimizer_id' => $this->optimizerId,
            'product_id' => $context->getProductId(),
        ]);

        $optimalQuantity = $this->calculateOptimalQuantity($context, $demandForecast, $bestSupplier);
        $expectedProfit = $this->calculateExpectedProfit($context, $optimalQuantity, $bestSupplier);
        $riskScore = $this->calculateRiskScore($context, $optimalQuantity);
        $efficiencyScore = $this->calculateEfficiencyScore($context, $optimalQuantity, $bestSupplier);

        $optimization = [
            'optimal_quantity' => $optimalQuantity,
            'expected_profit' => round($expectedProfit, 2),
            'risk_score' => round($riskScore, 2),
            'efficiency_score' => round($efficiencyScore, 2),
            'profit_score' => $this->calculateProfitScore($context, $optimalQuantity, $bestSupplier),
            'total_cost' => $this->calculateTotalCost($optimalQuantity, $bestSupplier),
            'expected_revenue' => $this->calculateExpectedRevenue($context, $optimalQuantity),
            'generated_at' => Carbon::now()->toDateTimeString(),
        ];

        $this->metadata['optimization'] = $optimization;

        Log::info("[PurchaseOptimizer] Optimization complete", $optimization);

        return $optimization;
    }

    protected function calculateOptimalQuantity(ProcurementContext $context, array $demandForecast, array $bestSupplier): int
    {
        $dailyDemand = $demandForecast['daily_demand'] ?? 10;
        $currentStock = $context->getCurrentStock();
        $targetStockDays = $this->config['target_stock_days'];
        $safetyBufferFactor = $this->config['safety_buffer_factor'];

        $targetStock = $dailyDemand * $targetStockDays * $safetyBufferFactor;

        $quantityToOrder = max(0, $targetStock - $currentStock);

        $quantityToOrder = max(
            $this->config['min_order_quantity'],
            min(
                $this->config['max_order_quantity'],
                $quantityToOrder
            )
        );

        $cashAvailable = $context->getCashAvailable();
        $unitCost = $bestSupplier['raw_data']['price'] ?? $context->getUnitCost();
        $totalCost = $quantityToOrder * $unitCost;

        if ($totalCost > $cashAvailable) {
            $quantityToOrder = (int) floor($cashAvailable / $unitCost);
            $quantityToOrder = max(0, $quantityToOrder);
        }

        return (int) round($quantityToOrder);
    }

    protected function calculateProfitScore(ProcurementContext $context, int $quantity, array $bestSupplier): float
    {
        $expectedRevenue = $this->calculateExpectedRevenue($context, $quantity);
        $cost = $this->calculateTotalCost($quantity, $bestSupplier);
        $demandProbability = $this->estimateDemandProbability($context);
        $supplierReliability = $bestSupplier['reliability_score'] ?? 80;
        $riskPenalty = $this->calculateRiskPenalty($context, $quantity);

        $profitScore = ($expectedRevenue - $cost)
            * $demandProbability
            * ($supplierReliability / 100)
            - $riskPenalty;

        return $profitScore;
    }

    protected function calculateExpectedProfit(ProcurementContext $context, int $quantity, array $bestSupplier): float
    {
        $expectedRevenue = $this->calculateExpectedRevenue($context, $quantity);
        $totalCost = $this->calculateTotalCost($quantity, $bestSupplier);

        return $expectedRevenue - $totalCost;
    }

    protected function calculateExpectedRevenue(ProcurementContext $context, int $quantity): float
    {
        $sellingPrice = $context->getSellingPrice() ?: 50;

        return $quantity * $sellingPrice;
    }

    protected function calculateTotalCost(int $quantity, array $bestSupplier): float
    {
        $unitCost = $bestSupplier['raw_data']['price'] ?? 30;

        return $quantity * $unitCost;
    }

    protected function calculateRiskScore(ProcurementContext $context, int $quantity): float
    {
        $cashAvailable = $context->getCashAvailable();
        $unitCost = $context->getUnitCost() ?: 30;
        $totalCost = $quantity * $unitCost;

        if ($cashAvailable <= 0) {
            return 1.0;
        }

        $cashUsageRatio = $totalCost / $cashAvailable;

        if ($cashUsageRatio > 0.8) {
            return 0.9;
        } elseif ($cashUsageRatio > 0.5) {
            return 0.6;
        } elseif ($cashUsageRatio > 0.3) {
            return 0.4;
        } else {
            return 0.2;
        }
    }

    protected function calculateEfficiencyScore(ProcurementContext $context, int $quantity, array $bestSupplier): float
    {
        $profitScore = $this->calculateProfitScore($context, $quantity, $bestSupplier);
        $riskScore = $this->calculateRiskScore($context, $quantity);

        $efficiency = max(0, $profitScore - ($riskScore * 1000));

        return max(0, min(100, $efficiency));
    }

    protected function estimateDemandProbability(ProcurementContext $context): float
    {
        $historicalSales = $context->getHistoricalSales();

        if (empty($historicalSales)) {
            return 0.7;
        }

        $recentSales = array_slice($historicalSales, -7);
        $salesDays = count($recentSales);
        $positiveSalesDays = count(array_filter($recentSales, function ($day) {
            return ($day['quantity'] ?? 0) > 0;
        }));

        return $salesDays > 0 ? $positiveSalesDays / $salesDays : 0.5;
    }

    protected function calculateRiskPenalty(ProcurementContext $context, int $quantity): float
    {
        $riskScore = $this->calculateRiskScore($context, $quantity);
        $factor = $this->config['risk_penalty_factor'];

        return $riskScore * 1000 * $factor;
    }

    public function toArray(): array
    {
        return [
            'optimizer_id' => $this->optimizerId,
            'config' => $this->config,
            'metadata' => $this->metadata,
        ];
    }

    public function toText(): string
    {
        $text = "【Purchase Optimizer】\n";
        $text .= "Optimizer ID: {$this->optimizerId}\n";
        $text .= "Min Order Qty: {$this->config['min_order_quantity']}\n";
        $text .= "Max Order Qty: {$this->config['max_order_quantity']}\n";
        $text .= "Target Stock Days: {$this->config['target_stock_days']} days\n";
        $text .= "Safety Buffer Factor: {$this->config['safety_buffer_factor']}\n";
        $text .= "Risk Penalty Factor: {$this->config['risk_penalty_factor']}\n";
        return $text;
    }
}
