<?php

namespace App\AI\Core\DataEngine;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Stock;
use Illuminate\Support\Collection;
use Carbon\Carbon;

class ProductContext
{
    protected ?int $tenantId;
    protected ?Collection $products;
    protected ?Collection $productStats;

    public function __construct(?int $tenantId = null)
    {
        $this->tenantId = $tenantId;
        $this->products = null;
        $this->productStats = null;
    }

    public function getProducts(): Collection
    {
        if ($this->products === null) {
            $query = Product::with(['stocks', 'saleItems']);
            if ($this->tenantId) {
                $query->where('tenant_id', $this->tenantId);
            }
            $this->products = $query->get();
        }
        return $this->products;
    }

    public function getProductById(int $productId): ?Product
    {
        return $this->getProducts()->firstWhere('id', $productId);
    }

    public function getProductsBySku(string $sku): ?Product
    {
        return $this->getProducts()->firstWhere('sku', $sku);
    }

    public function getActiveProducts(): Collection
    {
        return $this->getProducts()->where('status', 'active');
    }

    public function getHighMarginProducts(float $marginThreshold = 0.5): Collection
    {
        return $this->getProducts()->filter(function ($product) use ($marginThreshold) {
            if ($product->cost <= 0 || $product->price <= 0) {
                return false;
            }
            $margin = ($product->price - $product->cost) / $product->price;
            return $margin >= $marginThreshold;
        });
    }

    public function getLowMarginProducts(float $marginThreshold = 0.2): Collection
    {
        return $this->getProducts()->filter(function ($product) use ($marginThreshold) {
            if ($product->cost <= 0 || $product->price <= 0) {
                return false;
            }
            $margin = ($product->price - $product->cost) / $product->price;
            return $margin < $marginThreshold;
        });
    }

    public function getProductsWithNoStock(): Collection
    {
        return $this->getProducts()->filter(function ($product) {
            return $product->stocks->sum('quantity') <= 0;
        });
    }

    public function getProductStats(): array
    {
        if ($this->productStats === null) {
            $products = $this->getProducts();
            $this->productStats = [
                'total_products' => $products->count(),
                'active_products' => $this->getActiveProducts()->count(),
                'high_margin_products' => $this->getHighMarginProducts()->count(),
                'low_margin_products' => $this->getLowMarginProducts()->count(),
                'out_of_stock_products' => $this->getProductsWithNoStock()->count(),
                'avg_margin' => $this->calculateAverageMargin(),
                'total_inventory_value' => $this->calculateTotalInventoryValue(),
            ];
        }
        return $this->productStats;
    }

    protected function calculateAverageMargin(): float
    {
        $products = $this->getActiveProducts()->filter(function ($product) {
            return $product->cost > 0 && $product->price > 0;
        });

        if ($products->isEmpty()) {
            return 0;
        }

        $totalMargin = $products->sum(function ($product) {
            return ($product->price - $product->cost) / $product->price;
        });

        return round($totalMargin / $products->count(), 4);
    }

    protected function calculateTotalInventoryValue(): float
    {
        return $this->getProducts()->sum(function ($product) {
            $totalStock = $product->stocks->sum('quantity');
            return $totalStock * $product->cost;
        });
    }

    public function refresh(): void
    {
        $this->products = null;
        $this->productStats = null;
    }
}
