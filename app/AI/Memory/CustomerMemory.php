<?php

namespace App\AI\Memory;

use App\Models\AIMemory;
use Carbon\Carbon;

class CustomerMemory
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
            'department' => 'customer',
            'category' => $category,
            'memory_key' => $key,
            'value' => $value,
            'summary' => $summary,
            'source' => 'customer_memory',
        ]);
    }

    public function getMemory(string $category, ?string $key = null, int $limit = 50): array
    {
        $query = AIMemory::where('department', 'customer')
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

    public function rememberVIP(int $customerId, string $customerName, array $vipData): AIMemory
    {
        return $this->addMemory(
            'vip',
            'customer_' . $customerId,
            $vipData,
            "客户 {$customerName} 升级为 VIP"
        );
    }

    public function rememberRepeatBuyer(int $customerId, string $customerName, array $purchasePattern): AIMemory
    {
        return $this->addMemory(
            'repeat_buyer',
            'customer_' . $customerId,
            $purchasePattern,
            "客户 {$customerName} 是高复购客户"
        );
    }

    public function rememberAtRisk(int $customerId, string $customerName, int $daysSinceLastOrder, array $riskData): AIMemory
    {
        return $this->addMemory(
            'at_risk',
            'customer_' . $customerId,
            $riskData,
            "客户 {$customerName} 有流失风险 ({$daysSinceLastOrder} 天未下单)"
        );
    }

    public function rememberChurned(int $customerId, string $customerName, array $churnData): AIMemory
    {
        return $this->addMemory(
            'churned',
            'customer_' . $customerId,
            $churnData,
            "客户 {$customerName} 已判定为流失"
        );
    }

    public function rememberPurchaseCycle(int $customerId, string $customerName, array $cycleData): AIMemory
    {
        return $this->addMemory(
            'purchase_cycle',
            'customer_' . $customerId,
            $cycleData,
            "已记录客户 {$customerName} 的采购周期规律"
        );
    }

    public function rememberPreference(int $customerId, string $customerName, string $preferenceType, array $preferenceData): AIMemory
    {
        return $this->addMemory(
            'preference',
            'customer_' . $customerId . '_' . $preferenceType,
            $preferenceData,
            "记录客户 {$customerName} 的 {$preferenceType} 偏好"
        );
    }

    public function getVIPs(int $days = 180): array
    {
        $since = Carbon::now()->subDays($days);
        return AIMemory::where('department', 'customer')
            ->where('category', 'vip')
            ->where('created_at', '>=', $since)
            ->when($this->tenantId, fn($q) => $q->where('tenant_id', $this->tenantId))
            ->orderByDesc('created_at')
            ->get()
            ->toArray();
    }

    public function getRepeatBuyers(int $days = 90): array
    {
        $since = Carbon::now()->subDays($days);
        return AIMemory::where('department', 'customer')
            ->where('category', 'repeat_buyer')
            ->where('created_at', '>=', $since)
            ->when($this->tenantId, fn($q) => $q->where('tenant_id', $this->tenantId))
            ->orderByDesc('created_at')
            ->get()
            ->toArray();
    }

    public function getAtRiskCustomers(int $days = 60): array
    {
        $since = Carbon::now()->subDays($days);
        return AIMemory::where('department', 'customer')
            ->where('category', 'at_risk')
            ->where('created_at', '>=', $since)
            ->when($this->tenantId, fn($q) => $q->where('tenant_id', $this->tenantId))
            ->orderByDesc('created_at')
            ->get()
            ->toArray();
    }

    public function getCustomerPurchaseCycle(int $customerId): array
    {
        return $this->getMemory('purchase_cycle', 'customer_' . $customerId, 10);
    }

    public function getCustomerPreferences(int $customerId): array
    {
        $query = AIMemory::where('department', 'customer')
            ->where('category', 'preference')
            ->where('memory_key', 'like', 'customer_' . $customerId . '%');

        if ($this->tenantId) {
            $query->where('tenant_id', $this->tenantId);
        }

        return $query->orderByDesc('created_at')
            ->get()
            ->toArray();
    }

    public function summarize(): array
    {
        return [
            'vip_count' => count($this->getVIPs()),
            'repeat_buyers_count' => count($this->getRepeatBuyers()),
            'at_risk_count' => count($this->getAtRiskCustomers()),
            'recent_updates' => AIMemory::where('department', 'customer')
                ->when($this->tenantId, fn($q) => $q->where('tenant_id', $this->tenantId))
                ->orderByDesc('created_at')
                ->limit(10)
                ->get(['summary', 'created_at'])
                ->toArray(),
        ];
    }

    public function score(): float
    {
        $vipCount = count($this->getVIPs(30));
        $repeatCount = count($this->getRepeatBuyers(30));
        $atRiskCount = count($this->getAtRiskCustomers(30));

        $total = $vipCount + $repeatCount + $atRiskCount + 1;
        $score = min(100, (($vipCount * 2 + $repeatCount) / $total) * 60 + 40);
        $score -= ($atRiskCount / $total) * 20;

        return round(max(0, $score), 2);
    }

    public function forget(string $category, ?string $key = null): int
    {
        $query = AIMemory::where('department', 'customer')->where('category', $category);
        if ($this->tenantId) {
            $query->where('tenant_id', $this->tenantId);
        }
        if ($key) {
            $query->where('memory_key', $key);
        }
        return $query->delete();
    }
}
