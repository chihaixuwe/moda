<?php

namespace App\AI\Core\DataEngine;

use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Support\Collection;
use Carbon\Carbon;

class SalesContext
{
    protected ?int $tenantId;
    protected ?Collection $sales;
    protected ?Collection $saleItems;
    protected ?array $salesStats;
    protected ?Carbon $startDate;
    protected ?Carbon $endDate;

    public function __construct(?int $tenantId = null, ?Carbon $startDate = null, ?Carbon $endDate = null)
    {
        $this->tenantId = $tenantId;
        $this->sales = null;
        $this->saleItems = null;
        $this->salesStats = null;
        $this->startDate = $startDate ?? Carbon::now()->subDays(30);
        $this->endDate = $endDate ?? Carbon::now();
    }

    public function getSales(): Collection
    {
        if ($this->sales === null) {
            $query = Sale::with(['items', 'customer', 'items.product']);
            if ($this->tenantId) {
                $query->where('tenant_id', $this->tenantId);
            }
            $query->whereBetween('order_date', [$this->startDate, $this->endDate]);
            $this->sales = $query->get();
        }
        return $this->sales;
    }

    public function getSaleItems(): Collection
    {
        if ($this->saleItems === null) {
            $query = SaleItem::with(['product', 'sale']);
            if ($this->tenantId) {
                $query->whereHas('sale', function ($q) {
                    $q->where('tenant_id', $this->tenantId);
                });
            }
            $query->whereHas('sale', function ($q) {
                $q->whereBetween('order_date', [$this->startDate, $this->endDate]);
            });
            $this->saleItems = $query->get();
        }
        return $this->saleItems;
    }

    public function getTotalRevenue(): float
    {
        return $this->getSales()->sum('total');
    }

    public function getTotalProfit(): float
    {
        return $this->getSaleItems()->sum(function ($item) {
            $cost = $item->product?->cost ?? 0;
            $revenue = $item->quantity * $item->unit_price;
            $costTotal = $item->quantity * $cost;
            return $revenue - $costTotal;
        });
    }

    public function getTotalOrders(): int
    {
        return $this->getSales()->count();
    }

    public function getTotalItemsSold(): int
    {
        return $this->getSaleItems()->sum('quantity');
    }

    public function getTopSellingProducts(int $limit = 10): Collection
    {
        return $this->getSaleItems()
            ->groupBy('product_id')
            ->map(function ($items) {
                $firstItem = $items->first();
                return [
                    'product_id' => $firstItem->product_id,
                    'product_name' => $firstItem->product?->name ?? 'Unknown',
                    'total_quantity' => $items->sum('quantity'),
                    'total_revenue' => $items->sum(function ($item) {
                        return $item->quantity * $item->unit_price;
                    }),
                    'total_profit' => $items->sum(function ($item) {
                        $cost = $item->product?->cost ?? 0;
                        $revenue = $item->quantity * $item->unit_price;
                        return $revenue - ($item->quantity * $cost);
                    }),
                    'order_count' => $items->pluck('sale_id')->unique()->count(),
                ];
            })
            ->sortByDesc('total_quantity')
            ->take($limit)
            ->values();
    }

    public function getLowSellingProducts(int $limit = 10): Collection
    {
        return $this->getSaleItems()
            ->groupBy('product_id')
            ->map(function ($items) {
                $firstItem = $items->first();
                return [
                    'product_id' => $firstItem->product_id,
                    'product_name' => $firstItem->product?->name ?? 'Unknown',
                    'total_quantity' => $items->sum('quantity'),
                    'total_revenue' => $items->sum(function ($item) {
                        return $item->quantity * $item->unit_price;
                    }),
                    'order_count' => $items->pluck('sale_id')->unique()->count(),
                ];
            })
            ->sortBy('total_quantity')
            ->take($limit)
            ->values();
    }

    public function getSalesByDay(): Collection
    {
        return $this->getSales()
            ->groupBy(function ($sale) {
                return $sale->order_date->toDateString();
            })
            ->map(function ($salesOnDay) {
                return [
                    'date' => $salesOnDay->first()->order_date->toDateString(),
                    'total_revenue' => $salesOnDay->sum('total'),
                    'order_count' => $salesOnDay->count(),
                    'item_count' => $salesOnDay->sum(function ($sale) {
                        return $sale->items->sum('quantity');
                    }),
                ];
            })
            ->values();
    }

    public function getSalesStats(): array
    {
        if ($this->salesStats === null) {
            $this->salesStats = [
                'period_start' => $this->startDate->toDateString(),
                'period_end' => $this->endDate->toDateString(),
                'total_revenue' => $this->getTotalRevenue(),
                'total_profit' => $this->getTotalProfit(),
                'profit_margin' => $this->getTotalRevenue() > 0 ? round($this->getTotalProfit() / $this->getTotalRevenue(), 4) : 0,
                'total_orders' => $this->getTotalOrders(),
                'total_items_sold' => $this->getTotalItemsSold(),
                'avg_order_value' => $this->getTotalOrders() > 0 ? round($this->getTotalRevenue() / $this->getTotalOrders(), 2) : 0,
                'avg_items_per_order' => $this->getTotalOrders() > 0 ? round($this->getTotalItemsSold() / $this->getTotalOrders(), 2) : 0,
                'top_selling_products' => $this->getTopSellingProducts(),
                'low_selling_products' => $this->getLowSellingProducts(),
                'sales_by_day' => $this->getSalesByDay(),
            ];
        }
        return $this->salesStats;
    }

    public function setDateRange(Carbon $startDate, Carbon $endDate): void
    {
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->refresh();
    }

    public function refresh(): void
    {
        $this->sales = null;
        $this->saleItems = null;
        $this->salesStats = null;
    }
}
