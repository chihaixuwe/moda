<?php

namespace App\AI\Memory;

use App\Models\AIMemory;
use Carbon\Carbon;

class SupplierMemory
{
    protected ?int $tenantId;

    public function __construct(?int $tenantId = null)
    {
        $this->tenantId = $tenantId;
    }

    public function addMemory(string $category, string $key, array $value, ?string $summary = null): AIMemory
    {
        return AIMemory::create([
            'tenant_id' => $this->tenantId,
            'department' => 'supplier',
            'category' => $category,
            'memory_key' => $key,
            'value' => $value,
            'summary' => $summary,
            'source' => 'supplier_memory',
        ]);
    }

    public function getMemory(string $category, ?string $key = null, int $limit = 50): array
    {
        $query = AIMemory::where('department', 'supplier')
            ->where('category', $category);

        if ($this->tenantId) {
            $query->where('tenant_id', $this->tenantId);
        }

        if ($key) {
            $query->where('memory_key', $key);
        }

        return $query->orderByDesc('created_at')
            ->limit($limit)
            ->get()
            ->toArray();
    }

    public function rememberPriceFluctuation(int $supplierId, string $supplierName, array $priceChange): AIMemory
    {
        return $this->addMemory(
            'price_fluctuation',
            'supplier_' . $supplierId,
            $priceChange,
            "供应商 {$supplierName} 价格波动记录"
        );
    }

    public function rememberLateShipment(int $supplierId, string $supplierName, int $daysLate, array $details): AIMemory
    {
        return $this->addMemory(
            'late_shipment',
            'supplier_' . $supplierId,
            array_merge(['days_late' => $daysLate], $details),
            "供应商 {$supplierName} 延迟发货 {$daysLate} 天"
        );
    }

    public function rememberStableSupplier(int $supplierId, string $supplierName, array $stabilityMetrics): AIMemory
    {
        return $this->addMemory(
            'stable',
            'supplier_' . $supplierId,
            $stabilityMetrics,
            "供应商 {$supplierName} 被识别为稳定供应商"
        );
    }

    public function rememberLowPriceSupplier(int $supplierId, string $supplierName, array $priceComparison): AIMemory
    {
        return $this->addMemory(
            'low_price',
            'supplier_' . $supplierId,
            $priceComparison,
            "供应商 {$supplierName} 提供最低价格"
        );
    }

    public function rememberHighRiskSupplier(int $supplierId, string $supplierName, array $riskFactors): AIMemory
    {
        return $this->addMemory(
            'high_risk',
            'supplier_' . $supplierId,
            $riskFactors,
            "供应商 {$supplierName} 被识别为高风险供应商"
        );
    }

    public function rememberOnTimeDelivery(int $supplierId, string $supplierName, float $onTimeRate): AIMemory
    {
        return $this->addMemory(
            'on_time_delivery',
            'supplier_' . $supplierId,
            ['on_time_rate' => $onTimeRate],
            "供应商 {$supplierName} 准时率: " . round($onTimeRate * 100, 2) . "%"
        );
    }

    public function getPriceFluctuations(int $supplierId, int $days = 90): array
    {
        $since = Carbon::now()->subDays($days);
        return AIMemory::where('department', 'supplier')
            ->where('category', 'price_fluctuation')
            ->where('memory_key', 'supplier_' . $supplierId)
            ->where('created_at', '>=', $since)
            ->when($this->tenantId, fn($q) => $q->where('tenant_id', $this->tenantId))
            ->orderByDesc('created_at')
            ->get()
            ->toArray();
    }

    public function getStableSuppliers(int $days = 180): array
    {
        $since = Carbon::now()->subDays($days);
        return AIMemory::where('department', 'supplier')
            ->where('category', 'stable')
            ->where('created_at', '>=', $since)
            ->when($this->tenantId, fn($q) => $q->where('tenant_id', $this->tenantId))
            ->orderByDesc('created_at')
            ->get()
            ->toArray();
    }

    public function getLowPriceSuppliers(int $days = 90): array
    {
        $since = Carbon::now()->subDays($days);
        return AIMemory::where('department', 'supplier')
            ->where('category', 'low_price')
            ->where('created_at', '>=', $since)
            ->when($this->tenantId, fn($q) => $q->where('tenant_id', $this->tenantId))
            ->orderByDesc('created_at')
            ->get()
            ->toArray();
    }

    public function getHighRiskSuppliers(int $days = 90): array
    {
        $since = Carbon::now()->subDays($days);
        return AIMemory::where('department', 'supplier')
            ->where('category', 'high_risk')
            ->where('created_at', '>=', $since)
            ->when($this->tenantId, fn($q) => $q->where('tenant_id', $this->tenantId))
            ->orderByDesc('created_at')
            ->get()
            ->toArray();
    }

    public function getSupplierPerformance(int $supplierId, int $days = 180): array
    {
        $since = Carbon::now()->subDays($days);
        return AIMemory::where('department', 'supplier')
            ->where('memory_key', 'supplier_' . $supplierId)
            ->where('created_at', '>=', $since)
            ->when($this->tenantId, fn($q) => $q->where('tenant_id', $this->tenantId))
            ->orderByDesc('created_at')
            ->get()
            ->toArray();
    }

    public function summarize(): array
    {
        return [
            'stable_suppliers_count' => count($this->getStableSuppliers()),
            'low_price_suppliers_count' => count($this->getLowPriceSuppliers()),
            'high_risk_suppliers_count' => count($this->getHighRiskSuppliers()),
            'recent_updates' => AIMemory::where('department', 'supplier')
                ->when($this->tenantId, fn($q) => $q->where('tenant_id', $this->tenantId))
                ->orderByDesc('created_at')
                ->limit(10)
                ->get(['summary', 'created_at'])
                ->toArray(),
        ];
    }

    public function score(): float
    {
        $stableCount = count($this->getStableSuppliers(30));
        $lowPriceCount = count($this->getLowPriceSuppliers(30));
        $highRiskCount = count($this->getHighRiskSuppliers(30));

        $total = $stableCount + $lowPriceCount + $highRiskCount + 1;
        $score = min(100, (($stableCount * 2 + $lowPriceCount) / $total) * 60 + 40);
        $score -= ($highRiskCount / $total) * 30;

        return round(max(0, $score), 2);
    }

    public function forget(string $category, ?string $key = null): int
    {
        $query = AIMemory::where('department', 'supplier')->where('category', $category);
        if ($this->tenantId) {
            $query->where('tenant_id', $this->tenantId);
        }
        if ($key) {
            $query->where('memory_key', $key);
        }
        return $query->delete();
    }
}
