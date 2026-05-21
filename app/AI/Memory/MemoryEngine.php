<?php

namespace App\AI\Memory;

use Carbon\Carbon;

class MemoryEngine
{
    protected ?int $tenantId;
    protected ?ProductMemory $productMemory;
    protected ?CustomerMemory $customerMemory;
    protected ?SupplierMemory $supplierMemory;
    protected ?TrendMemory $trendMemory;
    protected ?BusinessMemory $businessMemory;

    public function __construct(?int $tenantId = null)
    {
        $this->tenantId = $tenantId;
        $this->productMemory = null;
        $this->customerMemory = null;
        $this->supplierMemory = null;
        $this->trendMemory = null;
        $this->businessMemory = null;
    }

    public function product(): ProductMemory
    {
        if ($this->productMemory === null) {
            $this->productMemory = new ProductMemory($this->tenantId);
        }
        return $this->productMemory;
    }

    public function customer(): CustomerMemory
    {
        if ($this->customerMemory === null) {
            $this->customerMemory = new CustomerMemory($this->tenantId);
        }
        return $this->customerMemory;
    }

    public function supplier(): SupplierMemory
    {
        if ($this->supplierMemory === null) {
            $this->supplierMemory = new SupplierMemory($this->tenantId);
        }
        return $this->supplierMemory;
    }

    public function trend(): TrendMemory
    {
        if ($this->trendMemory === null) {
            $this->trendMemory = new TrendMemory($this->tenantId);
        }
        return $this->trendMemory;
    }

    public function business(): BusinessMemory
    {
        if ($this->businessMemory === null) {
            $this->businessMemory = new BusinessMemory($this->tenantId);
        }
        return $this->businessMemory;
    }

    public function setTenantId(?int $tenantId): self
    {
        $this->tenantId = $tenantId;
        $this->productMemory = null;
        $this->customerMemory = null;
        $this->supplierMemory = null;
        $this->trendMemory = null;
        $this->businessMemory = null;
        return $this;
    }

    public function getFullMemorySnapshot(): array
    {
        return [
            'tenant_id' => $this->tenantId,
            'product' => $this->product()->summarize(),
            'customer' => $this->customer()->summarize(),
            'supplier' => $this->supplier()->summarize(),
            'trend' => $this->trend()->summarize(),
            'business' => $this->business()->summarize(),
            'generated_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function getOverallMemoryHealthScore(): float
    {
        $scores = [
            $this->product()->score(),
            $this->customer()->score(),
            $this->supplier()->score(),
            $this->trend()->score(),
            $this->business()->score(),
        ];

        $validScores = array_filter($scores, fn($s) => $s > 0);
        if (empty($validScores)) {
            return 0;
        }

        return round(array_sum($validScores) / count($validScores), 2);
    }

    public function getQuickInsights(): array
    {
        $productSummary = $this->product()->summarize();
        $customerSummary = $this->customer()->summarize();
        $trendSummary = $this->trend()->summarize();

        return [
            'hot_products_count' => $productSummary['hot_sellers_count'] ?? 0,
            'vip_customers_count' => $customerSummary['vip_count'] ?? 0,
            'current_season' => $trendSummary['current_season'] ?? 'unknown',
            'memory_health_score' => $this->getOverallMemoryHealthScore(),
        ];
    }
}
