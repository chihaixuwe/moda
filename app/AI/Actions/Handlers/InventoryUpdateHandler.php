<?php

namespace App\AI\Actions\Handlers;

use App\AI\Actions\BaseActionHandler;
use App\AI\Actions\ActionIntent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class InventoryUpdateHandler extends BaseActionHandler
{
    public const TYPE = 'inventory.update_stock';

    protected ?array $originalStock = null;

    public function __construct()
    {
        parent::__construct(self::TYPE, 'Inventory Update Handler');
    }

    public function handle(ActionIntent $intent): array
    {
        $productId = $intent->get('product_id');
        $quantity = $intent->get('quantity', 0);
        $warehouseId = $intent->get('warehouse_id', 1);
        $sku = $intent->get('sku');

        $this->log('info', "Updating inventory", [
            'product_id' => $productId,
            'sku' => $sku,
            'quantity' => $quantity,
            'warehouse_id' => $warehouseId,
        ]);

        if (!$productId && !$sku) {
            throw new \InvalidArgumentException('Product ID or SKU is required');
        }

        DB::beginTransaction();

        try {
            $this->originalStock = $this->getCurrentStock($productId, $sku, $warehouseId);

            $this->updateStockInDatabase($productId, $sku, $warehouseId, $quantity);

            DB::commit();

            $this->log('info', "Inventory updated successfully", [
                'product_id' => $productId,
                'new_quantity' => $quantity,
            ]);

            return [
                'success' => true,
                'product_id' => $productId,
                'sku' => $sku,
                'warehouse_id' => $warehouseId,
                'quantity' => $quantity,
                'original_stock' => $this->originalStock,
                'timestamp' => now()->toDateTimeString(),
            ];

        } catch (\Throwable $e) {
            DB::rollBack();

            $this->log('error', "Inventory update failed", [
                'error' => $e->getMessage(),
                'product_id' => $productId,
            ]);

            throw $e;
        }
    }

    public function dryRun(ActionIntent $intent): array
    {
        $productId = $intent->get('product_id');
        $quantity = $intent->get('quantity', 0);
        $sku = $intent->get('sku');
        $warehouseId = $intent->get('warehouse_id', 1);

        $this->log('info', "Dry run: Inventory update", [
            'product_id' => $productId,
            'sku' => $sku,
            'quantity' => $quantity,
        ]);

        $currentStock = $this->getCurrentStock($productId, $sku, $warehouseId);

        return [
            'handler' => $this->getName(),
            'type' => $this->getType(),
            'dry_run' => true,
            'product_id' => $productId,
            'sku' => $sku,
            'warehouse_id' => $warehouseId,
            'requested_quantity' => $quantity,
            'current_stock' => $currentStock,
            'simulated_change' => $quantity - ($currentStock['quantity'] ?? 0),
            'timestamp' => now()->toDateTimeString(),
        ];
    }

    public function rollback(ActionIntent $intent): void
    {
        if (!$this->originalStock) {
            $this->log('warning', 'No original stock data for rollback', [
                'intent_id' => $intent->getIntentId(),
            ]);
            return;
        }

        $productId = $this->originalStock['product_id'] ?? $intent->get('product_id');
        $sku = $this->originalStock['sku'] ?? $intent->get('sku');
        $warehouseId = $this->originalStock['warehouse_id'] ?? $intent->get('warehouse_id', 1);
        $originalQuantity = $this->originalStock['quantity'] ?? 0;

        $this->log('info', "Rolling back inventory update", [
            'product_id' => $productId,
            'original_quantity' => $originalQuantity,
        ]);

        DB::beginTransaction();

        try {
            $this->updateStockInDatabase($productId, $sku, $warehouseId, $originalQuantity);

            DB::commit();

            $this->log('info', "Inventory rolled back successfully", [
                'product_id' => $productId,
                'restored_quantity' => $originalQuantity,
            ]);

        } catch (\Throwable $e) {
            DB::rollBack();

            $this->log('error', "Inventory rollback failed", [
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    protected function getCurrentStock($productId, $sku, $warehouseId): array
    {
        try {
            $query = DB::table('inventory_stocks');

            if ($productId) {
                $query->where('product_id', $productId);
            }
            if ($sku) {
                $query->where('sku', $sku);
            }
            $query->where('warehouse_id', $warehouseId);

            $stock = $query->first();

            return $stock ? (array)$stock : [
                'product_id' => $productId,
                'sku' => $sku,
                'warehouse_id' => $warehouseId,
                'quantity' => 0,
            ];

        } catch (\Throwable $e) {
            $this->log('warning', 'Failed to get current stock, returning default', [
                'error' => $e->getMessage(),
            ]);

            return [
                'product_id' => $productId,
                'sku' => $sku,
                'warehouse_id' => $warehouseId,
                'quantity' => 0,
            ];
        }
    }

    protected function updateStockInDatabase($productId, $sku, $warehouseId, $quantity): void
    {
        $now = now()->toDateTimeString();

        $existing = DB::table('inventory_stocks')
            ->where(function ($q) use ($productId, $sku) {
                if ($productId) {
                    $q->where('product_id', $productId);
                }
                if ($sku) {
                    $q->orWhere('sku', $sku);
                }
            })
            ->where('warehouse_id', $warehouseId)
            ->first();

        if ($existing) {
            DB::table('inventory_stocks')
                ->where('id', $existing->id)
                ->update([
                    'quantity' => $quantity,
                    'updated_at' => $now,
                ]);
        } else {
            DB::table('inventory_stocks')->insert([
                'product_id' => $productId,
                'sku' => $sku,
                'warehouse_id' => $warehouseId,
                'quantity' => $quantity,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
