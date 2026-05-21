<?php

namespace App\AI\Executive;

use App\AI\Core\DataEngine\DataEngine;
use App\AI\Core\DecisionEngine\DecisionResult;
use App\AI\Memory\MemoryEngine;
use Carbon\Carbon;

class CEOInsightEngine
{
    public const HEALTH_EXCELLENT = 'excellent';
    public const HEALTH_GOOD = 'good';
    public const HEALTH_FAIR = 'fair';
    public const HEALTH_POOR = 'poor';
    public const HEALTH_CRITICAL = 'critical';

    protected ?int $tenantId;
    protected ?DataEngine $dataEngine;
    protected ?MemoryEngine $memoryEngine;
    protected ?DecisionResult $decisionResult;

    public function __construct(
        ?int $tenantId = null,
        ?DataEngine $dataEngine = null,
        ?MemoryEngine $memoryEngine = null,
        ?DecisionResult $decisionResult = null
    ) {
        $this->tenantId = $tenantId;
        $this->dataEngine = $dataEngine;
        $this->memoryEngine = $memoryEngine;
        $this->decisionResult = $decisionResult;
    }

    public static function make(
        ?int $tenantId = null,
        ?DataEngine $dataEngine = null,
        ?MemoryEngine $memoryEngine = null,
        ?DecisionResult $decisionResult = null
    ): self {
        return new self($tenantId, $dataEngine, $memoryEngine, $decisionResult);
    }

    public function getBusinessHealthScore(): array
    {
        $scores = [
            'overall' => $this->calculateOverallHealth(),
            'cashflow' => $this->calculateCashflowHealth(),
            'inventory' => $this->calculateInventoryHealth(),
            'sales' => $this->calculateSalesHealth(),
            'customers' => $this->calculateCustomerHealth(),
            'profit_margin' => $this->calculateProfitMarginHealth(),
        ];

        $overallLabel = $this->getHealthLabel($scores['overall']);

        return [
            'overall_score' => $scores['overall'],
            'overall_label' => $overallLabel,
            'is_healthy' => $scores['overall'] >= 70,
            'category_scores' => [
                'business_health' => $scores['overall'],
                'cashflow_health' => $scores['cashflow'],
                'inventory_health' => $scores['inventory'],
                'sales_growth' => $scores['sales'],
                'customer_retention' => $scores['customers'],
                'profit_margin' => $scores['profit_margin'],
            ],
            'generated_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function calculateOverallHealth(): int
    {
        $weights = [
            'cashflow' => 0.25,
            'inventory' => 0.20,
            'sales' => 0.20,
            'customers' => 0.15,
            'profit_margin' => 0.20,
        ];

        $total = 0;
        $totalWeight = 0;

        foreach ($weights as $metric => $weight) {
            $method = 'calculate' . ucfirst($metric) . 'Health';
            if (method_exists($this, $method)) {
                $total += $this->$method() * $weight;
                $totalWeight += $weight;
            }
        }

        return (int)round($total);
    }

    protected function calculateCashflowHealth(): int
    {
        if (!$this->dataEngine) {
            return 75;
        }

        try {
            $financeStats = $this->dataEngine->finance()->getFinanceStats();
            $grossMargin = $financeStats['gross_margin'] ?? 0.3;

            if ($grossMargin >= 0.4) {
                return 95;
            }

            if ($grossMargin >= 0.3) {
                return 85;
            }

            if ($grossMargin >= 0.2) {
                return 70;
            }

            if ($grossMargin >= 0.1) {
                return 50;
            }

            return 30;
        } catch (\Exception $e) {
            return 70;
        }
    }

    protected function calculateInventoryHealth(): int
    {
        if (!$this->dataEngine) {
            return 75;
        }

        try {
            $inventoryStats = $this->dataEngine->inventory()->getInventoryStats();
            $outOfStockCount = count($inventoryStats['out_of_stock_items'] ?? []);
            $lowStockCount = count($inventoryStats['low_stock_items'] ?? []);
            $overstockCount = count($inventoryStats['overstock_items'] ?? []);

            $totalRisk = $outOfStockCount * 10 + $lowStockCount * 3 + $overstockCount * 2;

            if ($totalRisk <= 5) {
                return 95;
            }

            if ($totalRisk <= 15) {
                return 80;
            }

            if ($totalRisk <= 30) {
                return 65;
            }

            if ($totalRisk <= 50) {
                return 45;
            }

            return 25;
        } catch (\Exception $e) {
            return 70;
        }
    }

    protected function calculateSalesHealth(): int
    {
        if (!$this->dataEngine) {
            return 75;
        }

        try {
            $salesStats = $this->dataEngine->sales()->getSalesStats();
            $orderCount = $salesStats['order_count'] ?? 0;
            $avgOrderValue = $salesStats['avg_order_value'] ?? 0;

            if ($orderCount >= 50 && $avgOrderValue >= 100) {
                return 95;
            }

            if ($orderCount >= 30 && $avgOrderValue >= 80) {
                return 85;
            }

            if ($orderCount >= 15 && $avgOrderValue >= 50) {
                return 70;
            }

            if ($orderCount >= 5) {
                return 50;
            }

            return 30;
        } catch (\Exception $e) {
            return 70;
        }
    }

    protected function calculateCustomerHealth(): int
    {
        if (!$this->memoryEngine) {
            return 75;
        }

        try {
            $customerSummary = $this->memoryEngine->customer()->summarize();
            $vipCount = $customerSummary['vip_count'] ?? 0;
            $atRiskCount = $customerSummary['at_risk_count'] ?? 0;
            $churnedCount = $customerSummary['churned_count'] ?? 0;

            $score = 100;
            $score -= min($atRiskCount * 3, 20);
            $score -= min($churnedCount * 2, 15);
            $score += min($vipCount * 2, 15);

            return max(0, min(100, (int)$score));
        } catch (\Exception $e) {
            return 70;
        }
    }

    protected function calculateProfitMarginHealth(): int
    {
        if (!$this->memoryEngine) {
            return 75;
        }

        try {
            $productSummary = $this->memoryEngine->product()->summarize();
            $highMarginCount = $productSummary['high_margin_count'] ?? 0;
            $lowMarginCount = $productSummary['low_margin_count'] ?? 0;

            $ratio = $lowMarginCount > 0 ? $highMarginCount / $lowMarginCount : 5;

            if ($ratio >= 3) {
                return 95;
            }

            if ($ratio >= 2) {
                return 85;
            }

            if ($ratio >= 1) {
                return 70;
            }

            if ($ratio >= 0.5) {
                return 50;
            }

            return 30;
        } catch (\Exception $e) {
            return 70;
        }
    }

    public function getHealthLabel(int $score): string
    {
        if ($score >= 90) {
            return self::HEALTH_EXCELLENT;
        }

        if ($score >= 75) {
            return self::HEALTH_GOOD;
        }

        if ($score >= 60) {
            return self::HEALTH_FAIR;
        }

        if ($score >= 40) {
            return self::HEALTH_POOR;
        }

        return self::HEALTH_CRITICAL;
    }

    public function getQuickInsights(): array
    {
        $health = $this->getBusinessHealthScore();

        $insights = [
            "企业整体状态：{$health['overall_label']} ({$health['overall_score']}分)",
        ];

        if ($health['category_scores']['inventory_health'] < 70) {
            $insights[] = "⚠ 库存需要关注";
        }

        if ($health['category_scores']['cashflow_health'] < 70) {
            $insights[] = "⚠ 现金流需要关注";
        }

        if ($health['category_scores']['sales_growth'] < 60) {
            $insights[] = "⚠ 销售需要提升";
        }

        return $insights;
    }
}
