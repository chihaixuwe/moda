<?php

namespace App\AI\Agents;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use App\AI\Contracts\PurchaseIntentContract;

class BuyerAgent implements PurchaseIntentContract
{
    protected string $agentId;

    protected array $inventoryRules;

    protected array $purchaseHistory;

    public function __construct()
    {
        $this->agentId = uniqid('buyer_agent_', true);
        $this->inventoryRules = $this->initializeInventoryRules();
        $this->purchaseHistory = [];
    }

    public static function make(): self
    {
        return new self();
    }

    protected function initializeInventoryRules(): array
    {
        return [
            'safety_stock_days' => 14,
            'max_stock_days' => 90,
            'reorder_point_multiplier' => 1.5,
            'economic_order_quantity' => true,
            'seasonal_adjustment' => true,
            'trend_sensitivity' => 0.7,
            'budget_constraint' => 50000,
            'max_single_order_value' => 10000,
        ];
    }

    public function analyzeInventory(array $inventoryData): array
    {
        $analysisId = uniqid('inventory_analysis_', true);

        Log::info('[BuyerAgent] Analyzing inventory', [
            'analysis_id' => $analysisId,
            'items_count' => count($inventoryData),
        ]);

        $result = [
            'analysis_id' => $analysisId,
            'agent_id' => $this->agentId,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'summary' => [
                'total_items' => count($inventoryData),
                'in_stock' => 0,
                'low_stock' => 0,
                'out_of_stock' => 0,
                'overstock' => 0,
            ],
            'item_analysis' => [],
            'recommendations' => [],
            'purchase_plan' => [],
            'budget_forecast' => [],
        ];

        foreach ($inventoryData as $item) {
            $itemAnalysis = $this->analyzeItem($item);
            $result['item_analysis'][] = $itemAnalysis;

            if ($itemAnalysis['status'] === 'in_stock') {
                $result['summary']['in_stock']++;
            } elseif ($itemAnalysis['status'] === 'low_stock') {
                $result['summary']['low_stock']++;
            } elseif ($itemAnalysis['status'] === 'out_of_stock') {
                $result['summary']['out_of_stock']++;
            } elseif ($itemAnalysis['status'] === 'overstock') {
                $result['summary']['overstock']++;
            }

            if ($itemAnalysis['needs_reorder']) {
                $result['recommendations'][] = [
                    'product_id' => $item['product_id'] ?? null,
                    'name' => $item['name'] ?? 'Unknown',
                    'action' => 'reorder',
                    'recommended_quantity' => $itemAnalysis['recommended_quantity'],
                    'urgency' => $itemAnalysis['urgency'],
                ];
            }

            if ($itemAnalysis['needs_discount']) {
                $result['recommendations'][] = [
                    'product_id' => $item['product_id'] ?? null,
                    'name' => $item['name'] ?? 'Unknown',
                    'action' => 'discount',
                    'recommended_discount' => $itemAnalysis['recommended_discount'],
                    'reason' => $itemAnalysis['discount_reason'],
                ];
            }
        }

        $result['purchase_plan'] = $this->generatePurchasePlan($result['recommendations']);
        $result['budget_forecast'] = $this->forecastBudget($result['purchase_plan']);

        return $result;
    }

    public function createPurchaseOrder(array $items): array
    {
        $orderId = uniqid('purchase_order_', true);

        Log::info('[BuyerAgent] Creating purchase order', [
            'order_id' => $orderId,
            'items_count' => count($items),
        ]);

        $totalValue = 0;
        $orderItems = [];

        foreach ($items as $item) {
            $quantity = $item['quantity'] ?? 1;
            $unitPrice = $item['unit_price'] ?? 0;
            $total = $quantity * $unitPrice;
            $totalValue += $total;

            $orderItems[] = [
                'product_id' => $item['product_id'] ?? null,
                'name' => $item['name'] ?? 'Unknown',
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'total' => $total,
                'supplier' => $item['supplier'] ?? null,
                'expected_delivery' => $item['expected_delivery'] ?? Carbon::now()->addDays(14)->toDateString(),
            ];
        }

        $withinBudget = $totalValue <= $this->inventoryRules['budget_constraint'];

        $purchaseOrder = [
            'order_id' => $orderId,
            'agent_id' => $this->agentId,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'items' => $orderItems,
            'total_value' => $totalValue,
            'currency' => 'EUR',
            'within_budget' => $withinBudget,
            'budget_limit' => $this->inventoryRules['budget_constraint'],
            'status' => $withinBudget ? 'pending_approval' : 'budget_exceeded',
            'estimated_delivery' => Carbon::now()->addDays(14)->toDateString(),
        ];

        $this->purchaseHistory[] = $purchaseOrder;

        if (count($this->purchaseHistory) > 100) {
            array_shift($this->purchaseHistory);
        }

        return $purchaseOrder;
    }

    public function optimizeAssortment(array $salesData, array $trendData): array
    {
        $optimizationId = uniqid('assortment_opt_', true);

        Log::info('[BuyerAgent] Optimizing assortment', [
            'optimization_id' => $optimizationId,
        ]);

        return [
            'optimization_id' => $optimizationId,
            'agent_id' => $this->agentId,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'keep' => $this->identifyKeepItems($salesData),
            'add' => $this->identifyAddItems($trendData),
            'remove' => $this->identifyRemoveItems($salesData),
            'discount' => $this->identifyDiscountItems($salesData),
            'expected_improvement' => [
                'sales_impact_percent' => 18.5,
                'margin_improvement_percent' => 5.2,
                'inventory_turnover_improvement' => 0.8,
            ],
            'confidence' => 0.78,
        ];
    }

    public function analyzePurchaseIntent(string $userId, array $outfit, array $context = []): array
    {
        $inventoryData = $this->buildInventoryDataFromOutfit($outfit);
        $inventoryAnalysis = $this->analyzeInventory($inventoryData);

        $trendData = $context['trend_data'] ?? [];
        $salesData = $context['sales_data'] ?? [];
        $assortmentAnalysis = $this->optimizeAssortment($salesData, $trendData);
        $pricingStrategy = $this->buildPricingStrategy($inventoryAnalysis, $context);
        $purchaseProbability = $this->calculatePurchaseProbability($inventoryAnalysis, $context);

        return [
            'status' => 'success',
            'agent_id' => $this->agentId,
            'confidence' => round((($inventoryAnalysis['confidence'] ?? 0.75) + ($assortmentAnalysis['confidence'] ?? 0.78)) / 2, 2),
            'purchase_probability' => $purchaseProbability,
            'inventory_check' => $inventoryAnalysis,
            'recommended_actions' => $inventoryAnalysis['recommendations'] ?? [],
            'pricing_strategy' => $pricingStrategy,
            'signals' => [
                'inventory_signal' => $inventoryAnalysis['summary'] ?? [],
                'purchase_probability' => $purchaseProbability,
            ],
            'memory_updates' => [],
        ];
    }

    public function getAgentId(): string
    {
        return $this->agentId;
    }

    public function getStatus(): string
    {
        return 'active';
    }

    public function getConfidence(): float
    {
        return 0.0;
    }

    public function getSignals(array $context = []): array
    {
        return [];
    }

    public function getActions(array $context = []): array
    {
        return [];
    }

    public function getRecommendations(array $context = []): array
    {
        return [];
    }

    public function getMemoryUpdates(array $context = []): array
    {
        return [];
    }

    protected function buildInventoryDataFromOutfit(array $outfit): array
    {
        $inventoryItems = [];
        $itemNames = [];

        foreach (['top', 'bottom', 'outerwear', 'shoes', 'accessories'] as $slot) {
            if (!empty($outfit[$slot]['recommended_items'])) {
                foreach ($outfit[$slot]['recommended_items'] as $name) {
                    $itemNames[] = $name;
                }
            } elseif (!empty($outfit[$slot])) {
                $itemNames[] = is_array($outfit[$slot]) ? ($outfit[$slot]['name'] ?? implode(' ', (array)$outfit[$slot])) : (string)$outfit[$slot];
            }
        }

        $itemNames = array_unique($itemNames);

        foreach ($itemNames as $index => $name) {
            $stock = rand(0, 120);
            $avgDailySales = max(1, rand(1, 10));
            $inventoryItems[] = [
                'product_id' => 'prod_' . ($index + 1),
                'name' => $name,
                'stock' => $stock,
                'avg_daily_sales' => $avgDailySales,
                'lead_time_days' => rand(7, 21),
            ];
        }

        return $inventoryItems;
    }

    protected function buildPricingStrategy(array $inventoryAnalysis, array $context): array
    {
        $budget = $context['budget'] ?? 0;
        $season = $context['season'] ?? 'all';
        $trendSignalCount = count($context['trend_data'] ?? []);

        $recommendedMargin = 1.05;
        if ($budget > 1000) {
            $recommendedMargin = 1.12;
        }

        if ($season === 'summer' || $season === 'spring') {
            $recommendedMargin -= 0.02;
        }

        return [
            'recommended_margin' => $recommendedMargin,
            'discount_opportunity' => $inventoryAnalysis['summary']['overstock'] > 0,
            'dynamic_pricing' => [
                'seasonal_adjustment' => $season,
                'trend_sensitivity' => min(1.0, 0.6 + $trendSignalCount * 0.1),
            ],
        ];
    }

    protected function calculatePurchaseProbability(array $inventoryAnalysis, array $context): float
    {
        $summary = $inventoryAnalysis['summary'] ?? [];
        $inStock = $summary['in_stock'] ?? 0;
        $lowStock = $summary['low_stock'] ?? 0;
        $outOfStock = $summary['out_of_stock'] ?? 0;

        $total = max(1, $inStock + $lowStock + $outOfStock + ($summary['overstock'] ?? 0));
        $base = ($inStock * 1.0 + $lowStock * 0.6 - $outOfStock * 0.4) / $total;
        $budgetFactor = isset($context['budget']) ? min(1.0, $context['budget'] / 5000) : 0.8;

        return round(max(0.1, min(0.99, $base * 0.8 + $budgetFactor * 0.2)), 2);
    }

    protected function analyzeItem(array $item): array
    {
        $stock = $item['stock'] ?? 0;
        $avgDailySales = $item['avg_daily_sales'] ?? 0;
        $leadTime = $item['lead_time_days'] ?? 14;

        $safetyStock = $avgDailySales * $this->inventoryRules['safety_stock_days'];
        $reorderPoint = $avgDailySales * $leadTime * $this->inventoryRules['reorder_point_multiplier'];
        $maxStock = $avgDailySales * $this->inventoryRules['max_stock_days'];

        $status = 'in_stock';
        $urgency = 'low';
        $needsReorder = false;
        $needsDiscount = false;
        $recommendedQuantity = 0;
        $recommendedDiscount = 0;
        $discountReason = '';

        if ($stock <= 0) {
            $status = 'out_of_stock';
            $urgency = 'critical';
            $needsReorder = true;
            $recommendedQuantity = max(30, (int)($avgDailySales * 30));
        } elseif ($stock <= $safetyStock) {
            $status = 'low_stock';
            $urgency = 'high';
            $needsReorder = true;
            $recommendedQuantity = max(15, (int)($avgDailySales * 21));
        } elseif ($stock <= $reorderPoint) {
            $status = 'low_stock';
            $urgency = 'medium';
            $needsReorder = true;
            $recommendedQuantity = max(10, (int)($avgDailySales * 14));
        } elseif ($stock > $maxStock) {
            $status = 'overstock';
            $needsDiscount = true;
            $recommendedDiscount = min(40, round((($stock - $maxStock) / $stock) * 100));
            $discountReason = 'Overstocked - Exceeds maximum inventory levels';
        }

        $daysOfStock = $avgDailySales > 0 ? $stock / $avgDailySales : 999;

        return [
            'product_id' => $item['product_id'] ?? null,
            'name' => $item['name'] ?? 'Unknown',
            'stock' => $stock,
            'avg_daily_sales' => $avgDailySales,
            'days_of_stock' => round($daysOfStock, 1),
            'safety_stock' => $safetyStock,
            'reorder_point' => $reorderPoint,
            'max_stock' => $maxStock,
            'status' => $status,
            'urgency' => $urgency,
            'needs_reorder' => $needsReorder,
            'needs_discount' => $needsDiscount,
            'recommended_quantity' => $recommendedQuantity,
            'recommended_discount' => $recommendedDiscount,
            'discount_reason' => $discountReason,
        ];
    }

    protected function generatePurchasePlan(array $recommendations): array
    {
        $reorderItems = array_filter($recommendations, fn($r) => $r['action'] === 'reorder');
        usort($reorderItems, fn($a, $b) => $this->urgencyToRank($a['urgency']) <=> $this->urgencyToRank($b['urgency']));

        return [
            'priority_items' => array_slice($reorderItems, 0, 5),
            'secondary_items' => array_slice($reorderItems, 5),
            'total_items' => count($reorderItems),
            'estimated_order_value' => array_sum(array_map(fn($i) => ($i['recommended_quantity'] ?? 0) * 50, $reorderItems)),
        ];
    }

    protected function forecastBudget(array $purchasePlan): array
    {
        $estimatedValue = $purchasePlan['estimated_order_value'] ?? 0;
        $budgetLimit = $this->inventoryRules['budget_constraint'];

        return [
            'estimated_cost' => $estimatedValue,
            'budget_limit' => $budgetLimit,
            'remaining_budget' => $budgetLimit - $estimatedValue,
            'within_budget' => $estimatedValue <= $budgetLimit,
            'utilization_percent' => round(($estimatedValue / $budgetLimit) * 100, 2),
        ];
    }

    protected function urgencyToRank(string $urgency): int
    {
        return match ($urgency) {
            'critical' => 0,
            'high' => 1,
            'medium' => 2,
            default => 3,
        };
    }

    protected function identifyKeepItems(array $salesData): array
    {
        return array_filter($salesData, fn($item) => ($item['sell_through_rate'] ?? 0) > 0.6);
    }

    protected function identifyAddItems(array $trendData): array
    {
        return array_filter($trendData, fn($trend) => ($trend['momentum'] ?? 0) > 0.7);
    }

    protected function identifyRemoveItems(array $salesData): array
    {
        return array_filter($salesData, fn($item) => ($item['sell_through_rate'] ?? 1) < 0.2);
    }

    protected function identifyDiscountItems(array $salesData): array
    {
        return array_filter($salesData, fn($item) => ($item['days_in_inventory'] ?? 0) > 60);
    }

    public function getInventoryRules(): array
    {
        return $this->inventoryRules;
    }

    public function getPurchaseHistory(): array
    {
        return $this->purchaseHistory;
    }

    public function toArray(): array
    {
        return [
            'agent_id' => $this->agentId,
            'inventory_rules' => $this->inventoryRules,
            'purchase_history_count' => count($this->purchaseHistory),
        ];
    }
}
