<?php

namespace App\AI\Memory;

use App\Models\AIMemory;
use Carbon\Carbon;

class ProductMemory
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
            'department' => 'product',
            'category' => $category,
            'memory_key' => $key,
            'value' => $value,
            'summary' => $summary,
            'source' => 'product_memory',
        ]);
    }

    public function getMemory(string $category, ?string $key = null, int $limit = 50): array
    {
        $query = AIMemory::where('department', 'product')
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

    public function rememberHotSeller(int $productId, string $productName, array $metrics): AIMemory
    {
        return $this->addMemory(
            'hot_seller',
            'product_' . $productId,
            $metrics,
            "商品 {$productName} 被识别为热销商品"
        );
    }

    public function rememberSlowSeller(int $productId, string $productName, array $metrics): AIMemory
    {
        return $this->addMemory(
            'slow_seller',
            'product_' . $productId,
            $metrics,
            "商品 {$productName} 被识别为滞销商品"
        );
    }

    public function rememberHighMargin(int $productId, string $productName, float $margin): AIMemory
    {
        return $this->addMemory(
            'high_margin',
            'product_' . $productId,
            ['margin' => $margin, 'product_id' => $productId, 'product_name' => $productName],
            "商品 {$productName} 是高利润商品 (毛利: " . round($margin * 100, 2) . "%)"
        );
    }

    public function rememberHighReturn(int $productId, string $productName, float $returnRate, array $details = []): AIMemory
    {
        return $this->addMemory(
            'high_return',
            'product_' . $productId,
            array_merge(['return_rate' => $returnRate, 'product_id' => $productId], $details),
            "商品 {$productName} 退货率较高 (" . round($returnRate * 100, 2) . "%)"
        );
    }

    public function rememberSeasonalProduct(int $productId, string $productName, string $season, array $seasonData): AIMemory
    {
        return $this->addMemory(
            'seasonal',
            $season . '_product_' . $productId,
            $seasonData,
            "商品 {$productName} 属于 {$season} 季节性商品"
        );
    }

    public function rememberColorTrend(string $color, array $performance): AIMemory
    {
        return $this->addMemory(
            'color_trend',
            'color_' . $color,
            $performance,
            "颜色 {$color} 趋势数据更新"
        );
    }

    public function rememberSizeTrend(string $size, array $performance): AIMemory
    {
        return $this->addMemory(
            'size_trend',
            'size_' . $size,
            $performance,
            "尺码 {$size} 趋势数据更新"
        );
    }

    public function getHotSellers(int $days = 90): array
    {
        $since = Carbon::now()->subDays($days);
        return AIMemory::where('department', 'product')
            ->where('category', 'hot_seller')
            ->where('created_at', '>=', $since)
            ->when($this->tenantId, fn($q) => $q->where('tenant_id', $this->tenantId))
            ->orderByDesc('created_at')
            ->get()
            ->toArray();
    }

    public function getSlowSellers(int $days = 90): array
    {
        $since = Carbon::now()->subDays($days);
        return AIMemory::where('department', 'product')
            ->where('category', 'slow_seller')
            ->where('created_at', '>=', $since)
            ->when($this->tenantId, fn($q) => $q->where('tenant_id', $this->tenantId))
            ->orderByDesc('created_at')
            ->get()
            ->toArray();
    }

    public function getHighMarginProducts(int $days = 180): array
    {
        $since = Carbon::now()->subDays($days);
        return AIMemory::where('department', 'product')
            ->where('category', 'high_margin')
            ->where('created_at', '>=', $since)
            ->when($this->tenantId, fn($q) => $q->where('tenant_id', $this->tenantId))
            ->orderByDesc('created_at')
            ->get()
            ->toArray();
    }

    public function summarize(): array
    {
        return [
            'hot_sellers_count' => count($this->getHotSellers()),
            'slow_sellers_count' => count($this->getSlowSellers()),
            'high_margin_count' => count($this->getHighMarginProducts()),
            'recent_updates' => AIMemory::where('department', 'product')
                ->when($this->tenantId, fn($q) => $q->where('tenant_id', $this->tenantId))
                ->orderByDesc('created_at')
                ->limit(10)
                ->get(['summary', 'created_at'])
                ->toArray(),
        ];
    }

    public function score(): float
    {
        $hotCount = count($this->getHotSellers(30));
        $slowCount = count($this->getSlowSellers(30));
        $highMarginCount = count($this->getHighMarginProducts(30));

        $total = $hotCount + $slowCount + 1;
        $score = min(100, (($hotCount + $highMarginCount * 2) / $total) * 50 + 50);

        return round($score, 2);
    }

    public function forget(string $category, ?string $key = null): int
    {
        $query = AIMemory::where('department', 'product')->where('category', $category);
        if ($this->tenantId) {
            $query->where('tenant_id', $this->tenantId);
        }
        if ($key) {
            $query->where('memory_key', $key);
        }
        return $query->delete();
    }
}
