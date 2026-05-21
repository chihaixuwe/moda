<?php

namespace App\AI\Core\Memory;

use App\Models\AIMemory;

class AICompanyMemory
{
    protected array $productTrends = [];
    protected array $customerPatterns = [];
    protected array $supplierPerformance = [];
    protected array $businessEvents = [];

    public function rememberProductTrend(int $productId, string $trend, array $data, ?string $summary = null, ?int $tenantId = null): AIMemory
    {
        $this->productTrends[$productId] = $trend;

        return AIMemory::create([
            'tenant_id' => $tenantId,
            'department' => 'Company',
            'category' => 'product_trends',
            'memory_key' => "product_{$productId}_{$trend}",
            'value' => $data,
            'summary' => $summary ?? "Product {$productId} marked as {$trend}",
            'source' => 'AI Company Memory',
        ]);
    }

    public function rememberCustomerPattern(int $customerId, string $pattern, array $data, ?string $summary = null, ?int $tenantId = null): AIMemory
    {
        $this->customerPatterns[$customerId] = $pattern;

        return AIMemory::create([
            'tenant_id' => $tenantId,
            'department' => 'Company',
            'category' => 'customer_patterns',
            'memory_key' => "customer_{$customerId}_{$pattern}",
            'value' => $data,
            'summary' => $summary ?? "Customer {$customerId} pattern: {$pattern}",
            'source' => 'AI Company Memory',
        ]);
    }

    public function rememberSupplierPerformance(int $supplierId, string $metric, array $data, ?string $summary = null, ?int $tenantId = null): AIMemory
    {
        $this->supplierPerformance[$supplierId] = $metric;

        return AIMemory::create([
            'tenant_id' => $tenantId,
            'department' => 'Company',
            'category' => 'supplier_performance',
            'memory_key' => "supplier_{$supplierId}_{$metric}",
            'value' => $data,
            'summary' => $summary ?? "Supplier {$supplierId} metric: {$metric}",
            'source' => 'AI Company Memory',
        ]);
    }

    public function rememberBusinessEvent(string $eventKey, array $context, ?string $summary = null, ?int $tenantId = null): AIMemory
    {
        $this->businessEvents[$eventKey] = $context;

        return AIMemory::create([
            'tenant_id' => $tenantId,
            'department' => 'Company',
            'category' => 'business_events',
            'memory_key' => $eventKey,
            'value' => $context,
            'summary' => $summary ?? "Business event: {$eventKey}",
            'source' => 'AI Company Memory',
        ]);
    }

    public function recallProductTrend(int $productId): ?string
    {
        if (isset($this->productTrends[$productId])) {
            return $this->productTrends[$productId];
        }

        $memory = AIMemory::where('category', 'product_trends')
            ->where('memory_key', "product_{$productId}_%")
            ->orderByDesc('created_at')
            ->first();

        return $memory?->value['trend'] ?? null;
    }

    public function recallCustomerPattern(int $customerId): ?array
    {
        if (isset($this->customerPatterns[$customerId])) {
            return ['pattern' => $this->customerPatterns[$customerId]];
        }

        $memory = AIMemory::where('category', 'customer_patterns')
            ->where('memory_key', "customer_{$customerId}_%")
            ->orderByDesc('created_at')
            ->first();

        return $memory?->value;
    }

    public function recallSupplierMetric(int $supplierId): ?array
    {
        if (isset($this->supplierPerformance[$supplierId])) {
            return ['metric' => $this->supplierPerformance[$supplierId]];
        }

        $memory = AIMemory::where('category', 'supplier_performance')
            ->where('memory_key', "supplier_{$supplierId}_%")
            ->orderByDesc('created_at')
            ->first();

        return $memory?->value;
    }

    public function recallBusinessEvent(string $eventKey): ?array
    {
        if (isset($this->businessEvents[$eventKey])) {
            return $this->businessEvents[$eventKey];
        }

        $memory = AIMemory::where('category', 'business_events')
            ->where('memory_key', $eventKey)
            ->orderByDesc('created_at')
            ->first();

        return $memory?->value;
    }
}
