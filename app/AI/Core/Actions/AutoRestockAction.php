<?php

namespace App\AI\Core\Actions;

use App\Models\PurchaseOrder;
use App\Models\Stock;
use App\Models\Product;
use Carbon\Carbon;

class AutoRestockAction extends BaseAIAction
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
        return isset($meta['product_id']) && isset($meta['gap']) && $meta['gap'] > 0;
    }

    public function execute(): array
    {
        $meta = $this->decision->getMeta();
        $productId = $meta['product_id'] ?? null;
        $warehouseId = $meta['warehouse_id'] ?? null;
        $gap = $meta['gap'] ?? 0;
        $productName = $meta['product_name'] ?? '未知商品';
        $warehouseName = $meta['warehouse_name'] ?? '未知仓库';

        if (!$productId || $gap <= 0) {
            throw new \Exception('Invalid restock parameters');
        }

        $product = Product::find($productId);
        if (!$product) {
            throw new \Exception('Product not found');
        }

        $orderQty = max($gap, 1);
        $totalCost = round($orderQty * $product->cost, 2);

        $purchaseOrder = PurchaseOrder::create([
            'tenant_id' => $this->tenantId,
            'supplier_id' => null,
            'status' => 'draft',
            'total_cost' => $totalCost,
            'details' => [
                [
                    'product_id' => $productId,
                    'product_name' => $productName,
                    'warehouse_id' => $warehouseId,
                    'warehouse_name' => $warehouseName,
                    'quantity' => $orderQty,
                    'unit_cost' => $product->cost,
                    'subtotal' => $totalCost,
                ],
            ],
            'ai_generated' => true,
            'notes' => 'AI 自动补货：' . $productName . ' 缺口 ' . $gap,
        ]);

        return [
            'action' => 'auto_restock',
            'purchase_order_id' => $purchaseOrder->id,
            'product_id' => $productId,
            'product_name' => $productName,
            'warehouse_id' => $warehouseId,
            'warehouse_name' => $warehouseName,
            'order_quantity' => $orderQty,
            'total_cost' => $totalCost,
            'message' => "已自动创建采购单：{$productName} x {$orderQty}",
        ];
    }
}
