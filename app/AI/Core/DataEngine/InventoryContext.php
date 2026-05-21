<?php

namespace App\AI\Core\DataEngine;

use App\Models\Stock;
use App\Models\Warehouse;
use Illuminate\Support\Collection;
use Carbon\Carbon;

class InventoryContext
{
    protected ?int $tenantId;
    protected ?Collection $stocks;
    protected ?Collection $warehouses;
    protected ?array $inventoryStats;

    public function __construct(?int $tenantId = null)
    {
        $this->tenantId = $tenantId;
        $this->stocks = null;
        $this->warehouses = null;
        $this->inventoryStats = null;
    }

    public function getStocks(): Collection
    {
        if ($this->stocks === null) {
            $query = Stock::with(['product', 'warehouse']);
            if ($this->tenantId) {
                $query->where('tenant_id', $this->tenantId);
            }
            $this->stocks = $query->get();
        }
        return $this->stocks;
    }

    public function getWarehouses(): Collection
    {
        if ($this->warehouses === null) {
            $query = Warehouse::with(['stocks']);
            if ($this->tenantId) {
                $query->where('tenant_id', $this->tenantId);
            }
            $this->warehouses = $query->get();
        }
        return $this->warehouses;
    }

    public function getLowStockItems(): Collection
    {
        return $this->getStocks()->filter(function ($stock) {
            return $stock->reorder_point > 0 && $stock->quantity < $stock->reorder_point;
        });
    }

    public function getOutOfStockItems(): Collection
    {
        return $this->getStocks()->filter(function ($stock) {
            return $stock->quantity <= 0;
        });
    }

    public function getOverstockItems(int $daysThreshold = 90): Collection
    {
        return $this->getStocks()->filter(function ($stock) {
            if ($stock->safety_stock <= 0) {
                return false;
            }
            return $stock->quantity > $stock->safety_stock * 3;
        });
    }

    public function getStockByWarehouse(int $warehouseId): Collection
    {
        return $this->getStocks()->where('warehouse_id', $warehouseId);
    }

    public function getStockByProduct(int $productId): Collection
    {
        return $this->getStocks()->where('product_id', $productId);
    }

    public function getTotalStockValue(): float
    {
        return $this->getStocks()->sum(function ($stock) {
            $cost = $stock->product?->cost ?? 0;
            return $stock->quantity * $cost;
        });
    }

    public function getTotalStockQuantity(): int
    {
        return $this->getStocks()->sum('quantity');
    }

    public function getInventoryStats(): array
    {
        if ($this->inventoryStats === null) {
            $stocks = $this->getStocks();
            $lowStock = $this->getLowStockItems();
            $outOfStock = $this->getOutOfStockItems();

            $this->inventoryStats = [
                'total_sku_count' => $stocks->count(),
                'total_quantity' => $this->getTotalStockQuantity(),
                'total_value' => $this->getTotalStockValue(),
                'low_stock_count' => $lowStock->count(),
                'out_of_stock_count' => $outOfStock->count(),
                'overstock_count' => $this->getOverstockItems()->count(),
                'warehouse_count' => $this->getWarehouses()->count(),
                'health_score' => $this->calculateInventoryHealthScore(),
                'low_stock_items' => $lowStock->values()->map(function ($stock) {
                    return [
                        'product_id' => $stock->product_id,
                        'product_name' => $stock->product?->name ?? 'Unknown',
                        'warehouse_id' => $stock->warehouse_id,
                        'warehouse_name' => $stock->warehouse?->name ?? 'Unknown',
                        'current_quantity' => $stock->quantity,
                        'reorder_point' => $stock->reorder_point,
                        'safety_stock' => $stock->safety_stock,
                        'gap' => max($stock->reorder_point - $stock->quantity, 0),
                    ];
                }),
                'out_of_stock_items' => $outOfStock->values()->map(function ($stock) {
                    return [
                        'product_id' => $stock->product_id,
                        'product_name' => $stock->product?->name ?? 'Unknown',
                        'warehouse_id' => $stock->warehouse_id,
                        'warehouse_name' => $stock->warehouse?->name ?? 'Unknown',
                    ];
                }),
            ];
        }
        return $this->inventoryStats;
    }

    protected function calculateInventoryHealthScore(): float
    {
        $totalStocks = $this->getStocks()->count();
        if ($totalStocks === 0) {
            return 100;
        }

        $healthyStocks = $this->getStocks()->filter(function ($stock) {
            if ($stock->reorder_point <= 0) {
                return true;
            }
            return $stock->quantity >= $stock->reorder_point;
        })->count();

        return round(($healthyStocks / $totalStocks) * 100, 2);
    }

    public function refresh(): void
    {
        $this->stocks = null;
        $this->warehouses = null;
        $this->inventoryStats = null;
    }
}
