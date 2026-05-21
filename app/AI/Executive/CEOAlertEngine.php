<?php

namespace App\AI\Executive;

use App\AI\Core\DataEngine\DataEngine;
use App\AI\Core\DecisionEngine\DecisionResult;
use App\AI\Memory\MemoryEngine;
use App\Models\AIAlert;
use Carbon\Carbon;

class CEOAlertEngine
{
    public const SEVERITY_CRITICAL = 'critical';
    public const SEVERITY_WARNING = 'warning';
    public const SEVERITY_INFO = 'info';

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

    public function generateAlerts(): array
    {
        $alerts = [];

        $alerts = array_merge($alerts, $this->checkInventoryRisks());
        $alerts = array_merge($alerts, $this->checkSupplierRisks());
        $alerts = array_merge($alerts, $this->checkCustomerRisks());
        $alerts = array_merge($alerts, $this->checkSalesTrends());
        $alerts = array_merge($alerts, $this->checkDecisionRisks());

        usort($alerts, function ($a, $b) {
            $priority = [self::SEVERITY_CRITICAL => 3, self::SEVERITY_WARNING => 2, self::SEVERITY_INFO => 1];
            return ($priority[$b['severity']] ?? 0) - ($priority[$a['severity']] ?? 0);
        });

        return $alerts;
    }

    protected function checkInventoryRisks(): array
    {
        $alerts = [];

        if (!$this->dataEngine) {
            return $alerts;
        }

        try {
            $inventoryStats = $this->dataEngine->inventory()->getInventoryStats();
            $outOfStockItems = $inventoryStats['out_of_stock_items'] ?? [];
            $lowStockItems = $inventoryStats['low_stock_items'] ?? [];

            foreach (array_slice($outOfStockItems, 0, 3) as $item) {
                $productName = $item['product_name'] ?? '未知商品';
                $warehouseName = $item['warehouse_name'] ?? '未知仓库';

                $alerts[] = [
                    'type' => 'inventory_out_of_stock',
                    'severity' => self::SEVERITY_CRITICAL,
                    'title' => "{$productName} 已断货",
                    'message' => "{$productName} ({$warehouseName}) 已断货，需要紧急补货",
                    'meta' => $item,
                    'days_to_issue' => 0,
                ];
            }

            foreach (array_slice($lowStockItems, 0, 5) as $item) {
                $productName = $item['product_name'] ?? '未知商品';
                $warehouseName = $item['warehouse_name'] ?? '未知仓库';
                $currentQty = $item['current_quantity'] ?? 0;
                $reorderPoint = $item['reorder_point'] ?? 0;

                $alerts[] = [
                    'type' => 'inventory_low_stock',
                    'severity' => self::SEVERITY_WARNING,
                    'title' => "{$productName} 库存偏低",
                    'message' => "{$productName} ({$warehouseName}) 当前 {$currentQty}，补货点 {$reorderPoint}",
                    'meta' => $item,
                    'days_to_issue' => 3,
                ];
            }
        } catch (\Exception $e) {
            // ignore
        }

        return $alerts;
    }

    protected function checkSupplierRisks(): array
    {
        $alerts = [];

        if (!$this->memoryEngine) {
            return $alerts;
        }

        try {
            $supplierSummary = $this->memoryEngine->supplier()->summarize();
            $highRiskSuppliers = $supplierSummary['high_risk_count'] ?? 0;
            $volatileSuppliers = $supplierSummary['volatile_count'] ?? 0;

            if ($highRiskSuppliers > 0) {
                $alerts[] = [
                    'type' => 'supplier_high_risk',
                    'severity' => self::SEVERITY_WARNING,
                    'title' => "{$highRiskSuppliers} 个高风险供应商",
                    'message' => "发现 {$highRiskSuppliers} 个高风险供应商，建议备用方案",
                    'days_to_issue' => 7,
                ];
            }

            if ($volatileSuppliers > 0) {
                $alerts[] = [
                    'type' => 'supplier_volatile',
                    'severity' => self::SEVERITY_INFO,
                    'title' => "{$volatileSuppliers} 个供应商价格波动",
                    'message' => "{$volatileSuppliers} 个供应商最近价格波动较大，建议监控",
                    'days_to_issue' => 14,
                ];
            }
        } catch (\Exception $e) {
            // ignore
        }

        return $alerts;
    }

    protected function checkCustomerRisks(): array
    {
        $alerts = [];

        if (!$this->memoryEngine) {
            return $alerts;
        }

        try {
            $customerSummary = $this->memoryEngine->customer()->summarize();
            $atRiskCount = $customerSummary['at_risk_count'] ?? 0;
            $churnedCount = $customerSummary['churned_count'] ?? 0;

            if ($atRiskCount > 0) {
                $alerts[] = [
                    'type' => 'customer_at_risk',
                    'severity' => self::SEVERITY_WARNING,
                    'title' => "{$atRiskCount} 个风险客户",
                    'message' => "{$atRiskCount} 个客户活跃度下降，需要跟进维护",
                    'days_to_issue' => 10,
                ];
            }

            if ($churnedCount > 0) {
                $alerts[] = [
                    'type' => 'customer_churned',
                    'severity' => self::SEVERITY_INFO,
                    'title' => "{$churnedCount} 个客户流失",
                    'message' => "{$churnedCount} 个客户超过90天未下单",
                    'days_to_issue' => 30,
                ];
            }
        } catch (\Exception $e) {
            // ignore
        }

        return $alerts;
    }

    protected function checkSalesTrends(): array
    {
        $alerts = [];

        if (!$this->dataEngine || !$this->memoryEngine) {
            return $alerts;
        }

        try {
            $trendSummary = $this->memoryEngine->trend()->summarize();
            $seasonalProducts = $trendSummary['seasonal_products_count'] ?? 0;
            $hotSellers = $trendSummary['hot_sellers_count'] ?? 0;

            if ($seasonalProducts > 0) {
                $alerts[] = [
                    'type' => 'seasonal_trend',
                    'severity' => self::SEVERITY_INFO,
                    'title' => "发现 {$seasonalProducts} 个季节性商品",
                    'message' => "根据历史数据，未来可能需要增加季节性商品采购",
                    'days_to_issue' => 30,
                ];
            }

            if ($hotSellers > 0) {
                $alerts[] = [
                    'type' => 'hot_seller_watch',
                    'severity' => self::SEVERITY_INFO,
                    'title' => "{$hotSellers} 个热销商品监控",
                    'message' => "建议确保热销商品库存充足",
                    'days_to_issue' => 7,
                ];
            }
        } catch (\Exception $e) {
            // ignore
        }

        return $alerts;
    }

    protected function checkDecisionRisks(): array
    {
        $alerts = [];

        if (!$this->decisionResult) {
            return $alerts;
        }

        $criticalDecisions = $this->decisionResult->getDecisionsByPriority('critical');
        $highDecisions = $this->decisionResult->getDecisionsByPriority('high');
        $approvalRequired = $this->decisionResult->getApprovalRequiredDecisions();

        if ($criticalDecisions->count() > 0) {
            $alerts[] = [
                'type' => 'critical_decision',
                'severity' => self::SEVERITY_CRITICAL,
                'title' => "{$criticalDecisions->count()} 个紧急决策",
                'message' => "有 {$criticalDecisions->count()} 个紧急决策需要立即处理",
                'days_to_issue' => 0,
            ];
        }

        if ($approvalRequired->count() > 0) {
            $alerts[] = [
                'type' => 'approval_required',
                'severity' => self::SEVERITY_WARNING,
                'title' => "{$approvalRequired->count()} 项待审批",
                'message' => "有 {$approvalRequired->count()} 个高风险决策需要您审批",
                'days_to_issue' => 1,
            ];
        }

        return $alerts;
    }

    public function createAlerts(): void
    {
        $alerts = $this->generateAlerts();

        foreach ($alerts as $alert) {
            AIAlert::create([
                'tenant_id' => $this->tenantId,
                'title' => $alert['title'],
                'message' => $alert['message'],
                'severity' => $alert['severity'],
                'meta' => $alert,
            ]);
        }
    }

    public function toText(): string
    {
        $alerts = $this->generateAlerts();

        if (empty($alerts)) {
            return "未来7天无重大风险预警。\n";
        }

        $text = "未来7天风险预警：\n\n";

        foreach ($alerts as $alert) {
            $icon = match ($alert['severity']) {
                self::SEVERITY_CRITICAL => '🔴',
                self::SEVERITY_WARNING => '⚠',
                default => 'ℹ',
            };

            $text .= "{$icon} {$alert['title']}\n";
            $text .= "   {$alert['message']}\n\n";
        }

        return $text;
    }
}
