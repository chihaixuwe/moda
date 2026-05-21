<?php

namespace App\AI\Procurement;

use Carbon\Carbon;

class ProcurementContext
{
    protected string $contextId;
    protected string $productId;
    protected string $productName;
    protected string $sku;
    protected int $currentStock;
    protected float $dailySales;
    protected int $safetyStock;
    protected int $reorderPoint;
    protected float $cashAvailable;
    protected float $unitCost;
    protected float $sellingPrice;
    protected array $historicalSales;
    protected array $supplierOptions;
    protected array $marketSignals;
    protected Carbon $createdAt;

    public function __construct(array $data = [])
    {
        $this->contextId = uniqid('procurement_context_', true);
        $this->productId = $data['product_id'] ?? '';
        $this->productName = $data['product_name'] ?? '';
        $this->sku = $data['sku'] ?? '';
        $this->currentStock = $data['current_stock'] ?? 0;
        $this->dailySales = $data['daily_sales'] ?? 0;
        $this->safetyStock = $data['safety_stock'] ?? 100;
        $this->reorderPoint = $data['reorder_point'] ?? 200;
        $this->cashAvailable = $data['cash_available'] ?? 100000;
        $this->unitCost = $data['unit_cost'] ?? 0;
        $this->sellingPrice = $data['selling_price'] ?? 0;
        $this->historicalSales = $data['historical_sales'] ?? [];
        $this->supplierOptions = $data['supplier_options'] ?? [];
        $this->marketSignals = $data['market_signals'] ?? [];
        $this->createdAt = Carbon::now();
    }

    public static function make(array $data = []): self
    {
        return new self($data);
    }

    public function getContextId(): string
    {
        return $this->contextId;
    }

    public function getProductId(): string
    {
        return $this->productId;
    }

    public function setProductId(string $productId): self
    {
        $this->productId = $productId;
        return $this;
    }

    public function getProductName(): string
    {
        return $this->productName;
    }

    public function setProductName(string $productName): self
    {
        $this->productName = $productName;
        return $this;
    }

    public function getSku(): string
    {
        return $this->sku;
    }

    public function setSku(string $sku): self
    {
        $this->sku = $sku;
        return $this;
    }

    public function getCurrentStock(): int
    {
        return $this->currentStock;
    }

    public function setCurrentStock(int $currentStock): self
    {
        $this->currentStock = $currentStock;
        return $this;
    }

    public function getDailySales(): float
    {
        return $this->dailySales;
    }

    public function setDailySales(float $dailySales): self
    {
        $this->dailySales = $dailySales;
        return $this;
    }

    public function getSafetyStock(): int
    {
        return $this->safetyStock;
    }

    public function setSafetyStock(int $safetyStock): self
    {
        $this->safetyStock = $safetyStock;
        return $this;
    }

    public function getReorderPoint(): int
    {
        return $this->reorderPoint;
    }

    public function setReorderPoint(int $reorderPoint): self
    {
        $this->reorderPoint = $reorderPoint;
        return $this;
    }

    public function getCashAvailable(): float
    {
        return $this->cashAvailable;
    }

    public function setCashAvailable(float $cashAvailable): self
    {
        $this->cashAvailable = $cashAvailable;
        return $this;
    }

    public function getUnitCost(): float
    {
        return $this->unitCost;
    }

    public function setUnitCost(float $unitCost): self
    {
        $this->unitCost = $unitCost;
        return $this;
    }

    public function getSellingPrice(): float
    {
        return $this->sellingPrice;
    }

    public function setSellingPrice(float $sellingPrice): self
    {
        $this->sellingPrice = $sellingPrice;
        return $this;
    }

    public function getHistoricalSales(): array
    {
        return $this->historicalSales;
    }

    public function setHistoricalSales(array $historicalSales): self
    {
        $this->historicalSales = $historicalSales;
        return $this;
    }

    public function getSupplierOptions(): array
    {
        return $this->supplierOptions;
    }

    public function setSupplierOptions(array $supplierOptions): self
    {
        $this->supplierOptions = $supplierOptions;
        return $this;
    }

    public function getMarketSignals(): array
    {
        return $this->marketSignals;
    }

    public function setMarketSignals(array $marketSignals): self
    {
        $this->marketSignals = $marketSignals;
        return $this;
    }

    public function getCreatedAt(): Carbon
    {
        return $this->createdAt;
    }

    public function getDaysOfStock(): float
    {
        if ($this->dailySales <= 0) {
            return 999;
        }
        return $this->currentStock / $this->dailySales;
    }

    public function getProfitMargin(): float
    {
        if ($this->sellingPrice <= 0) {
            return 0;
        }
        return (($this->sellingPrice - $this->unitCost) / $this->sellingPrice) * 100;
    }

    public function isLowStock(): bool
    {
        return $this->currentStock < $this->safetyStock;
    }

    public function needsReorder(): bool
    {
        return $this->currentStock < $this->reorderPoint;
    }

    public function toArray(): array
    {
        return [
            'context_id' => $this->contextId,
            'product_id' => $this->productId,
            'product_name' => $this->productName,
            'sku' => $this->sku,
            'current_stock' => $this->currentStock,
            'daily_sales' => $this->dailySales,
            'safety_stock' => $this->safetyStock,
            'reorder_point' => $this->reorderPoint,
            'cash_available' => $this->cashAvailable,
            'unit_cost' => $this->unitCost,
            'selling_price' => $this->sellingPrice,
            'days_of_stock' => $this->getDaysOfStock(),
            'profit_margin' => $this->getProfitMargin(),
            'is_low_stock' => $this->isLowStock(),
            'needs_reorder' => $this->needsReorder(),
            'historical_sales' => $this->historicalSales,
            'supplier_options' => $this->supplierOptions,
            'market_signals' => $this->marketSignals,
            'created_at' => $this->createdAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Procurement Context】\n";
        $text .= "Context ID: {$this->contextId}\n";
        $text .= "Product: {$this->productName} ({$this->sku})\n";
        $text .= "Current Stock: {$this->currentStock}\n";
        $text .= "Daily Sales: {$this->dailySales}\n";
        $text .= "Safety Stock: {$this->safetyStock}\n";
        $text .= "Reorder Point: {$this->reorderPoint}\n";
        $text .= "Days of Stock: " . round($this->getDaysOfStock(), 1) . " days\n";
        $text .= "Profit Margin: " . round($this->getProfitMargin(), 1) . "%\n";
        $text .= "Low Stock: " . ($this->isLowStock() ? 'Yes' : 'No') . "\n";
        $text .= "Needs Reorder: " . ($this->needsReorder() ? 'Yes' : 'No') . "\n";
        $text .= "Cash Available: {$this->cashAvailable}\n";
        $text .= "Unit Cost: {$this->unitCost}\n";
        $text .= "Selling Price: {$this->sellingPrice}\n";
        return $text;
    }
}
