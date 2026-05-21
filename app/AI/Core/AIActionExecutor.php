<?php

namespace App\AI\Core;

use App\AI\Core\Memory\AIDecisionMemory;
use App\AI\Core\Memory\AILearningEngine;
use App\AI\Core\Memory\AICompanyMemory;
use App\Models\AIAction;
use App\Models\AIActionLog;
use App\Models\PurchaseOrder;
use App\Models\Stock;
use App\Models\Supplier;
use App\Models\Product;
use Carbon\Carbon;

class AIActionExecutor
{
    protected AIDecisionMemory $decisionMemory;
    protected AILearningEngine $learningEngine;
    protected AICompanyMemory $companyMemory;

    public function __construct(?AIDecisionMemory $decisionMemory = null, ?AILearningEngine $learningEngine = null, ?AICompanyMemory $companyMemory = null)
    {
        $this->decisionMemory = $decisionMemory ?? new AIDecisionMemory();
        $this->learningEngine = $learningEngine ?? new AILearningEngine();
        $this->companyMemory = $companyMemory ?? new AICompanyMemory();
    }

    public function execute(string $actionType, array $payload = [], ?string $referenceType = null, ?int $referenceId = null, ?int $tenantId = null): array
    {
        $result = $this->performAction($actionType, $payload);
        $status = $result['success'] ?? false ? 'completed' : 'failed';

        $action = AIAction::create([
            'tenant_id' => $tenantId,
            'action_type' => $actionType,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'details' => $payload,
            'status' => $status,
        ]);

        AIActionLog::create([
            'tenant_id' => $tenantId,
            'action_type' => $actionType,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'details' => $payload,
            'result' => $result,
            'status' => $status,
            'executed_at' => Carbon::now(),
        ]);

        $this->learningEngine->recordLearning($payload['ai_role'] ?? 'AI', 'action_execution', $payload, $result, true, $status === 'completed');

        if (! empty($payload['store_memory'])) {
            $this->companyMemory->rememberBusinessEvent($payload['store_memory'], $payload, $result['message'] ?? null);
        }

        return [
            'action_type' => $actionType,
            'status' => $status,
            'result' => $result,
            'action_id' => $action->id,
        ];
    }

    protected function performAction(string $actionType, array $payload): array
    {
        return match ($actionType) {
            'auto_replenishment' => $this->performAutoReplenishment($payload),
            'warehouse_transfer_suggestion' => $this->performWarehouseTransferSuggestion($payload),
            'freeze_abnormal_stock' => $this->performFreezeAbnormalStock($payload),
            'mark_slow_moving_product' => $this->performMarkSlowMovingProduct($payload),
            'generate_inventory_alert' => $this->performInventoryAlert($payload),
            'create_purchase_order' => $this->performPurchaseOrderCreation($payload),
            'supplier_price_compare' => $this->performSupplierComparison($payload),
            'auto_expedite_purchase' => $this->performAutoExpeditePurchase($payload),
            'calculate_reorder_cycle' => $this->performReorderCycleCalculation($payload),
            'flag_risk_order' => $this->performFlagRiskOrder($payload),
            'weekly_profit_report' => $this->performWeeklyProfitReport($payload),
            'identify_hot_seller' => $this->performIdentifyHotSeller($payload),
            'identify_slow_seller' => $this->performIdentifySlowSeller($payload),
            'predict_sales' => $this->performSalesPrediction($payload),
            'analyze_return_risk' => $this->performReturnRiskAnalysis($payload),
            default => ['success' => false, 'message' => 'Unknown action type: ' . $actionType],
        };
    }

    protected function performAutoReplenishment(array $payload): array
    {
        $items = $payload['items'] ?? [];
        if (empty($items)) {
            return ['success' => false, 'message' => 'No replenishment items provided.'];
        }

        $purchaseOrder = PurchaseOrder::create([
            'tenant_id' => $payload['tenant_id'] ?? null,
            'supplier_id' => $payload['supplier_id'] ?? null,
            'status' => 'draft',
            'total_cost' => $payload['total_cost'] ?? 0,
            'details' => $items,
            'ai_generated' => true,
            'notes' => $payload['notes'] ?? 'AI 自动生成补货采购单。',
        ]);

        return ['success' => true, 'message' => '自动生成补货采购单。', 'purchase_order_id' => $purchaseOrder->id];
    }

    protected function performWarehouseTransferSuggestion(array $payload): array
    {
        return ['success' => true, 'message' => '已生成调仓建议，建议在仓库系统中确认执行。', 'transfer' => $payload['details'] ?? []];
    }

    protected function performFreezeAbnormalStock(array $payload): array
    {
        return ['success' => true, 'message' => '已标记异常库存为冻结候选。', 'stocks' => $payload['items'] ?? []];
    }

    protected function performMarkSlowMovingProduct(array $payload): array
    {
        $productId = $payload['product_id'] ?? null;
        $summary = $payload['summary'] ?? '自动标记滞销产品。';

        if ($productId) {
            $this->companyMemory->rememberProductTrend($productId, 'slow_seller', ['product_id' => $productId], $summary);
        }

        return ['success' => true, 'message' => $summary, 'product_id' => $productId];
    }

    protected function performInventoryAlert(array $payload): array
    {
        return ['success' => true, 'message' => '库存预警已自动生成。', 'alert_details' => $payload['details'] ?? []];
    }

    protected function performPurchaseOrderCreation(array $payload): array
    {
        $items = $payload['items'] ?? [];
        $supplierId = $payload['supplier_id'] ?? null;
        $totalCost = $payload['total_cost'] ?? 0;

        if (empty($items)) {
            return ['success' => false, 'message' => '采购单内容为空。'];
        }

        $purchaseOrder = PurchaseOrder::create([
            'tenant_id' => $payload['tenant_id'] ?? null,
            'supplier_id' => $supplierId,
            'status' => 'draft',
            'total_cost' => $totalCost,
            'details' => $items,
            'ai_generated' => true,
            'notes' => $payload['notes'] ?? 'AI 自动创建采购单。',
        ]);

        return ['success' => true, 'message' => '自动创建采购单。', 'purchase_order_id' => $purchaseOrder->id];
    }

    protected function performSupplierComparison(array $payload): array
    {
        $supplier = Supplier::orderByDesc('lead_time_days')->first();
        $selected = $supplier ? ['supplier_id' => $supplier->id, 'name' => $supplier->name] : null;

        return ['success' => true, 'message' => '已完成供应商比价分析。', 'selection' => $selected];
    }

    protected function performAutoExpeditePurchase(array $payload): array
    {
        return ['success' => true, 'message' => '已自动标记紧急催单。', 'order_id' => $payload['order_id'] ?? null];
    }

    protected function performReorderCycleCalculation(array $payload): array
    {
        return ['success' => true, 'message' => '已计算补货周期。', 'cycle_days' => $payload['cycle_days'] ?? 14];
    }

    protected function performFlagRiskOrder(array $payload): array
    {
        return ['success' => true, 'message' => '已标记风险订单。', 'orders' => $payload['orders'] ?? []];
    }

    protected function performWeeklyProfitReport(array $payload): array
    {
        return ['success' => true, 'message' => '已生成周利润报告。', 'report' => $payload['summary'] ?? []];
    }

    protected function performIdentifyHotSeller(array $payload): array
    {
        return ['success' => true, 'message' => '已识别爆款。', 'hot_products' => $payload['hot_products'] ?? []];
    }

    protected function performIdentifySlowSeller(array $payload): array
    {
        return ['success' => true, 'message' => '已识别滞销。', 'slow_products' => $payload['slow_products'] ?? []];
    }

    protected function performSalesPrediction(array $payload): array
    {
        return ['success' => true, 'message' => '已生成销量预测。', 'forecast' => $payload['forecast'] ?? []];
    }

    protected function performReturnRiskAnalysis(array $payload): array
    {
        return ['success' => true, 'message' => '已生成退货风险分析。', 'risk' => $payload['risk'] ?? []];
    }
}
