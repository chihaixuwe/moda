<?php

namespace App\AI\Core\DataEngine;

use Carbon\Carbon;

class DataEngine
{
    protected ?int $tenantId;
    protected ?ProductContext $productContext;
    protected ?InventoryContext $inventoryContext;
    protected ?SalesContext $salesContext;
    protected ?FinanceContext $financeContext;
    protected ?CustomerContext $customerContext;
    protected ?Carbon $startDate;
    protected ?Carbon $endDate;

    public function __construct(?int $tenantId = null, ?Carbon $startDate = null, ?Carbon $endDate = null)
    {
        $this->tenantId = $tenantId;
        $this->startDate = $startDate ?? Carbon::now()->subDays(30);
        $this->endDate = $endDate ?? Carbon::now();
        $this->productContext = null;
        $this->inventoryContext = null;
        $this->salesContext = null;
        $this->financeContext = null;
        $this->customerContext = null;
    }

    public function products(): ProductContext
    {
        if ($this->productContext === null) {
            $this->productContext = new ProductContext($this->tenantId);
        }
        return $this->productContext;
    }

    public function inventory(): InventoryContext
    {
        if ($this->inventoryContext === null) {
            $this->inventoryContext = new InventoryContext($this->tenantId);
        }
        return $this->inventoryContext;
    }

    public function sales(): SalesContext
    {
        if ($this->salesContext === null) {
            $this->salesContext = new SalesContext($this->tenantId, $this->startDate, $this->endDate);
        }
        return $this->salesContext;
    }

    public function finance(): FinanceContext
    {
        if ($this->financeContext === null) {
            $this->financeContext = new FinanceContext($this->tenantId, $this->startDate, $this->endDate);
        }
        return $this->financeContext;
    }

    public function customers(): CustomerContext
    {
        if ($this->customerContext === null) {
            $this->customerContext = new CustomerContext($this->tenantId, $this->startDate, $this->endDate);
        }
        return $this->customerContext;
    }

    public function setTenantId(?int $tenantId): self
    {
        $this->tenantId = $tenantId;
        $this->refresh();
        return $this;
    }

    public function setDateRange(Carbon $startDate, Carbon $endDate): self
    {
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        if ($this->salesContext) {
            $this->salesContext->setDateRange($startDate, $endDate);
        }
        if ($this->financeContext) {
            $this->financeContext->setDateRange($startDate, $endDate);
        }
        if ($this->customerContext) {
            $this->customerContext->setDateRange($startDate, $endDate);
        }
        return $this;
    }

    public function getUnifiedSnapshot(): array
    {
        return [
            'tenant_id' => $this->tenantId,
            'period_start' => $this->startDate->toDateString(),
            'period_end' => $this->endDate->toDateString(),
            'products' => $this->products()->getProductStats(),
            'inventory' => $this->inventory()->getInventoryStats(),
            'sales' => $this->sales()->getSalesStats(),
            'finance' => $this->finance()->getFinanceStats(),
            'customers' => $this->customers()->getCustomerStats(),
            'generated_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function getQuickSummary(): array
    {
        return [
            'total_revenue' => $this->finance()->getTotalRevenue(),
            'total_profit' => $this->finance()->getGrossProfit(),
            'order_count' => $this->sales()->getTotalOrders(),
            'low_stock_count' => $this->inventory()->getInventoryStats()['low_stock_count'],
            'active_customers' => $this->customers()->getCustomerStats()['active_customers'],
            'inventory_health' => $this->inventory()->getInventoryStats()['health_score'],
            'finance_health' => $this->finance()->getFinanceStats()['finance_health_score'],
        ];
    }

    public function refresh(): void
    {
        if ($this->productContext) {
            $this->productContext->refresh();
        }
        if ($this->inventoryContext) {
            $this->inventoryContext->refresh();
        }
        if ($this->salesContext) {
            $this->salesContext->refresh();
        }
        if ($this->financeContext) {
            $this->financeContext->refresh();
        }
        if ($this->customerContext) {
            $this->customerContext->refresh();
        }
    }
}
