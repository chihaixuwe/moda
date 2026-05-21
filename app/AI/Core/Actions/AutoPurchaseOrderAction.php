<?php

namespace App\AI\Core\Actions;

use App\Models\PurchaseOrder;
use App\Models\Supplier;
use Carbon\Carbon;

class AutoPurchaseOrderAction extends BaseAIAction
{
    public function canExecute(): bool
    {
        if (!$this->decision) {
            return false;
        }

        if (!$this->decision->canAutoExecute()) {
            return false;
        }

        $meta = $this->decision->getMeta();
        return isset($meta['items']) && !empty($meta['items']);
    }

    public function execute(): array
    {
        $meta = $this->decision->getMeta();
        $items = $meta['items'] ?? [];
        $supplierId = $meta['supplier_id'] ?? null;
        $notes = $meta['notes'] ?? 'AI 自动生成采购单';

        $totalCost = array_sum(array_column($items, 'subtotal' ?? 0));

        $purchaseOrder = PurchaseOrder::create([
            'tenant_id' => $this->tenantId,
            'supplier_id' => $supplierId,
            'status' => 'draft',
            'total_cost' => $totalCost,
            'details' => $items,
            'ai_generated' => true,
            'notes' => $notes,
        ]);

        return [
            'action' => 'auto_purchase_order',
            'purchase_order_id' => $purchaseOrder->id,
            'supplier_id' => $supplierId,
            'item_count' => count($items),
            'total_cost' => $totalCost,
            'message' => '已自动创建采购单，共 ' . count($items) . ' 项商品',
        ];
    }
}
