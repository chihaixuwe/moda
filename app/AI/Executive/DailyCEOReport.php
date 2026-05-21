<?php

namespace App\AI\Executive;

use App\AI\Core\DataEngine\DataEngine;
use App\AI\Core\DecisionEngine\DecisionResult;
use App\AI\Memory\MemoryEngine;
use Carbon\Carbon;

class DailyCEOReport
{
    protected ?int $tenantId;
    protected ?DataEngine $dataEngine;
    protected ?MemoryEngine $memoryEngine;
    protected ?DecisionResult $decisionResult;
    protected Carbon $reportDate;

    public function __construct(
        ?int $tenantId = null,
        ?DataEngine $dataEngine = null,
        ?MemoryEngine $memoryEngine = null,
        ?DecisionResult $decisionResult = null,
        ?Carbon $reportDate = null
    ) {
        $this->tenantId = $tenantId;
        $this->dataEngine = $dataEngine;
        $this->memoryEngine = $memoryEngine;
        $this->decisionResult = $decisionResult;
        $this->reportDate = $reportDate ?? Carbon::now();
    }

    public static function make(
        ?int $tenantId = null,
        ?DataEngine $dataEngine = null,
        ?MemoryEngine $memoryEngine = null,
        ?DecisionResult $decisionResult = null
    ): self {
        return new self($tenantId, $dataEngine, $memoryEngine, $decisionResult);
    }

    public function generate(): array
    {
        $quickStats = $this->dataEngine ? $this->dataEngine->getQuickInsights() : [];
        $memoryInsights = $this->memoryEngine ? $this->memoryEngine->getQuickInsights() : [];

        $todaySales = $this->getTodaySales();
        $todayProfit = $this->getTodayProfit();
        $inventoryRisks = $this->getInventoryRisks();
        $topRecommendations = $this->getTopRecommendations();
        $riskCustomers = $this->getRiskCustomers();
        $highMarginProducts = $this->getHighMarginProducts();

        $summary = $this->generateSummary(
            $todaySales,
            $todayProfit,
            $inventoryRisks,
            $topRecommendations
        );

        return [
            'report_date' => $this->reportDate->toDateString(),
            'generated_at' => Carbon::now()->toDateTimeString(),
            'tenant_id' => $this->tenantId,
            'summary' => $summary,
            'key_metrics' => [
                'today_revenue' => $todaySales,
                'today_profit' => $todayProfit,
                'inventory_risk_count' => count($inventoryRisks),
                'pending_decisions_count' => $this->decisionResult ? $this->decisionResult->getApprovalRequiredDecisions()->count() : 0,
                'auto_executable_count' => $this->decisionResult ? $this->decisionResult->getAutoExecutableDecisions()->count() : 0,
            ],
            'inventory_risks' => $inventoryRisks,
            'top_recommendations' => $topRecommendations,
            'risk_customers' => $riskCustomers,
            'high_margin_products' => $highMarginProducts,
            'quick_stats' => $quickStats,
            'memory_insights' => $memoryInsights,
            'ceo_view' => $this->decisionResult ? $this->decisionResult->toCEOView() : null,
        ];
    }

    protected function generateSummary($sales, $profit, $risks, $recommendations): string
    {
        $parts = [];

        if ($sales > 0) {
            $parts[] = "今日营业额 " . number_format($sales, 2);
        }

        if ($profit > 0) {
            $parts[] = "利润 " . number_format($profit, 2);
        }

        if (count($risks) > 0) {
            $parts[] = "库存风险 " . count($risks) . " 个";
        }

        if (count($recommendations) > 0) {
            $parts[] = "建议补货 " . implode('、', array_slice(array_column($recommendations, 'product'), 0, 3));
        }

        if (empty($parts)) {
            return "今日企业运营正常。";
        }

        return implode('，', $parts) . '。';
    }

    protected function getTodaySales(): float
    {
        if (!$this->dataEngine) {
            return 0;
        }
        $salesStats = $this->dataEngine->sales()->getSalesStats();
        return $salesStats['total_revenue'] ?? 0;
    }

    protected function getTodayProfit(): float
    {
        if (!$this->dataEngine) {
            return 0;
        }
        $financeStats = $this->dataEngine->finance()->getFinanceStats();
        return $financeStats['gross_profit'] ?? 0;
    }

    protected function getInventoryRisks(): array
    {
        if (!$this->dataEngine) {
            return [];
        }

        $inventoryStats = $this->dataEngine->inventory()->getInventoryStats();
        $lowStockItems = $inventoryStats['low_stock_items'] ?? [];
        $outOfStockItems = $inventoryStats['out_of_stock_items'] ?? [];

        $risks = [];

        foreach ($outOfStockItems as $item) {
            $risks[] = [
                'type' => 'out_of_stock',
                'product' => $item['product_name'] ?? '未知',
                'warehouse' => $item['warehouse_name'] ?? '未知',
                'severity' => 'critical',
            ];
        }

        foreach ($lowStockItems as $item) {
            $risks[] = [
                'type' => 'low_stock',
                'product' => $item['product_name'] ?? '未知',
                'warehouse' => $item['warehouse_name'] ?? '未知',
                'current_qty' => $item['current_quantity'] ?? 0,
                'reorder_point' => $item['reorder_point'] ?? 0,
                'severity' => 'warning',
            ];
        }

        return array_slice($risks, 0, 10);
    }

    protected function getTopRecommendations(): array
    {
        if (!$this->decisionResult) {
            return [];
        }

        $recommendations = [];
        $sortedDecisions = $this->decisionResult->getSortedDecisions();

        foreach ($sortedDecisions->take(5) as $decision) {
            $meta = $decision->getMeta();
            $recommendations[] = [
                'decision' => $decision->getDecisionType(),
                'product' => $meta['product_name'] ?? null,
                'reason' => $decision->getReason(),
                'priority' => $decision->getPriority(),
                'confidence' => $decision->getConfidence(),
            ];
        }

        return $recommendations;
    }

    protected function getRiskCustomers(): array
    {
        if (!$this->memoryEngine) {
            return [];
        }

        $customerSummary = $this->memoryEngine->customer()->summarize();
        $atRiskCount = $customerSummary['at_risk_count'] ?? 0;

        return array_slice(
            $this->memoryEngine->customer()->getAtRiskCustomers(60),
            0,
            5
        );
    }

    protected function getHighMarginProducts(): array
    {
        if (!$this->memoryEngine) {
            return [];
        }

        $products = $this->memoryEngine->product()->getHighMarginProducts(90);
        return array_slice($products, 0, 5);
    }

    public function toText(): string
    {
        $report = $this->generate();

        $text = "【" . $report['report_date'] . " 企业经营摘要】\n\n";
        $text .= $report['summary'] . "\n\n";

        if (!empty($report['inventory_risks'])) {
            $text .= "📦 库存风险：\n";
            foreach ($report['inventory_risks'] as $risk) {
                $text .= "  • " . ($risk['product'] ?? '未知') . " - " . ($risk['type'] === 'out_of_stock' ? '已断货' : '低库存') . "\n";
            }
            $text .= "\n";
        }

        if (!empty($report['top_recommendations'])) {
            $text .= "💡 AI 建议：\n";
            foreach ($report['top_recommendations'] as $rec) {
                $text .= "  • " . ($rec['reason'] ?? '') . "\n";
            }
            $text .= "\n";
        }

        $text .= "📊 关键指标：\n";
        $text .= "  营业额: " . number_format($report['key_metrics']['today_revenue'] ?? 0, 2) . "\n";
        $text .= "  利润: " . number_format($report['key_metrics']['today_profit'] ?? 0, 2) . "\n";
        $text .= "  待审批: " . ($report['key_metrics']['pending_decisions_count'] ?? 0) . " 项\n";
        $text .= "  自动执行: " . ($report['key_metrics']['auto_executable_count'] ?? 0) . " 项\n";

        return $text;
    }
}
