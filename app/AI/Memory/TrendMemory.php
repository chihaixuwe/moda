<?php

namespace App\AI\Memory;

use App\Models\AIMemory;
use Carbon\Carbon;

class TrendMemory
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
            'department' => 'trend',
            'category' => $category,
            'memory_key' => $key,
            'value' => $value,
            'summary' => $summary,
            'source' => 'trend_memory',
        ]);
    }

    public function getMemory(string $category, ?string $key = null, int $limit = 100): array
    {
        $query = AIMemory::where('department', 'trend')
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

    public function rememberSeasonalTrend(string $season, array $seasonData): AIMemory
    {
        $year = Carbon::now()->year;
        return $this->addMemory(
            'seasonal',
            "{$season}_{$year}",
            $seasonData,
            "{$year}年 {$season} 季节性趋势记录"
        );
    }

    public function rememberMonthlyTrend(int $year, int $month, array $monthlyData): AIMemory
    {
        return $this->addMemory(
            'monthly',
            "{$year}_{$month}",
            $monthlyData,
            "{$year}年{$month}月 销售趋势记录"
        );
    }

    public function rememberHotSellerCycle(string $productName, array $cycleData): AIMemory
    {
        return $this->addMemory(
            'hot_cycle',
            'product_' . md5($productName),
            $cycleData,
            "商品 {$productName} 热销周期记录"
        );
    }

    public function rememberHolidayPattern(string $holiday, array $holidayData): AIMemory
    {
        return $this->addMemory(
            'holiday',
            $holiday . '_' . Carbon::now()->year,
            $holidayData,
            "{$holiday} 节日销售规律记录"
        );
    }

    public function rememberYearlyTrend(int $year, array $yearlyData): AIMemory
    {
        return $this->addMemory(
            'yearly',
            (string)$year,
            $yearlyData,
            "{$year}年 年度趋势记录"
        );
    }

    public function rememberWeeklyPattern(int $weekOfYear, array $weeklyData): AIMemory
    {
        $year = Carbon::now()->year;
        return $this->addMemory(
            'weekly',
            "{$year}_week_{$weekOfYear}",
            $weeklyData,
            "{$year}年第{$weekOfYear}周 周度模式记录"
        );
    }

    public function getSeasonalTrends(string $season, int $years = 3): array
    {
        $memories = [];
        for ($i = 0; $i < $years; $i++) {
            $year = Carbon::now()->year - $i;
            $key = "{$season}_{$year}";
            $memory = AIMemory::where('department', 'trend')
                ->where('category', 'seasonal')
                ->where('memory_key', $key)
                ->when($this->tenantId, fn($q) => $q->where('tenant_id', $this->tenantId))
                ->first();
            if ($memory) {
                $memories[] = $memory->toArray();
            }
        }
        return $memories;
    }

    public function getMonthlyTrends(int $months = 12): array
    {
        $since = Carbon::now()->subMonths($months);
        return AIMemory::where('department', 'trend')
            ->where('category', 'monthly')
            ->where('created_at', '>=', $since)
            ->when($this->tenantId, fn($q) => $q->where('tenant_id', $this->tenantId))
            ->orderBy('created_at', 'asc')
            ->get()
            ->toArray();
    }

    public function getHolidayPatterns(int $years = 2): array
    {
        $since = Carbon::now()->subYears($years);
        return AIMemory::where('department', 'trend')
            ->where('category', 'holiday')
            ->where('created_at', '>=', $since)
            ->when($this->tenantId, fn($q) => $q->where('tenant_id', $this->tenantId))
            ->orderByDesc('created_at')
            ->get()
            ->toArray();
    }

    public function getYearlyTrends(int $years = 5): array
    {
        $memories = [];
        for ($i = 0; $i < $years; $i++) {
            $year = Carbon::now()->year - $i;
            $memory = AIMemory::where('department', 'trend')
                ->where('category', 'yearly')
                ->where('memory_key', (string)$year)
                ->when($this->tenantId, fn($q) => $q->where('tenant_id', $this->tenantId))
                ->first();
            if ($memory) {
                $memories[] = $memory->toArray();
            }
        }
        return $memories;
    }

    public function predictNextMonth(): array
    {
        $monthlyTrends = $this->getMonthlyTrends(12);
        if (empty($monthlyTrends)) {
            return ['confidence' => 0, 'prediction' => null];
        }

        $recent = array_slice($monthlyTrends, -3);
        $avgGrowth = 0;
        foreach ($recent as $trend) {
            $value = $trend['value']['growth_rate'] ?? 0;
            $avgGrowth += $value;
        }
        $avgGrowth = $avgGrowth / max(1, count($recent));

        return [
            'confidence' => min(0.8, count($recent) / 3),
            'predicted_growth_rate' => $avgGrowth,
            'based_on' => count($recent) . ' months of data',
        ];
    }

    public function getCurrentSeason(): string
    {
        $month = Carbon::now()->month;
        return match (true) {
            in_array($month, [3, 4, 5]) => 'spring',
            in_array($month, [6, 7, 8]) => 'summer',
            in_array($month, [9, 10, 11]) => 'autumn',
            default => 'winter',
        };
    }

    public function summarize(): array
    {
        return [
            'current_season' => $this->getCurrentSeason(),
            'seasonal_trends_count' => count($this->getSeasonalTrends($this->getCurrentSeason())),
            'monthly_trends_count' => count($this->getMonthlyTrends()),
            'holiday_patterns_count' => count($this->getHolidayPatterns()),
            'yearly_trends_count' => count($this->getYearlyTrends()),
            'next_month_prediction' => $this->predictNextMonth(),
            'recent_updates' => AIMemory::where('department', 'trend')
                ->when($this->tenantId, fn($q) => $q->where('tenant_id', $this->tenantId))
                ->orderByDesc('created_at')
                ->limit(10)
                ->get(['summary', 'created_at'])
                ->toArray(),
        ];
    }

    public function score(): float
    {
        $monthlyCount = count($this->getMonthlyTrends(6));
        $seasonalCount = count($this->getSeasonalTrends($this->getCurrentSeason()));
        $yearlyCount = count($this->getYearlyTrends(2));

        $dataPoints = $monthlyCount + $seasonalCount * 2 + $yearlyCount * 3;
        $score = min(100, ($dataPoints / 30) * 100);

        return round($score, 2);
    }

    public function forget(string $category, ?string $key = null): int
    {
        $query = AIMemory::where('department', 'trend')->where('category', $category);
        if ($this->tenantId) {
            $query->where('tenant_id', $this->tenantId);
        }
        if ($key) {
            $query->where('memory_key', $key);
        }
        return $query->delete();
    }
}
