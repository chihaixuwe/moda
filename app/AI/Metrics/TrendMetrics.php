<?php

namespace App\AI\Metrics;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class TrendMetrics
{
    protected array $trendData = [];
    protected array $history = [];

    public function __construct()
    {
        $this->loadMetrics();
    }

    public function collect(): array
    {
        $this->trendData = [
            'style_trends' => $this->detectStyleTrends(),
            'color_trends' => $this->detectColorTrends(),
            'material_trends' => $this->detectMaterialTrends(),
            'price_trends' => $this->detectPriceTrends(),
            'seasonal_trends' => $this->detectSeasonalTrends(),
            'collected_at' => now()->toDateTimeString(),
        ];

        $this->recordToHistory();
        $this->saveMetrics();

        return $this->trendData;
    }

    public function recordTrendSignal(string $trendType, string $value, float $strength = 1.0): void
    {
        if (!isset($this->trendData[$trendType])) {
            $this->trendData[$trendType] = [];
        }

        if (!isset($this->trendData[$trendType][$value])) {
            $this->trendData[$trendType][$value] = 0;
        }

        $this->trendData[$trendType][$value] += $strength;

        Log::info('[TrendMetrics] Trend signal recorded', [
            'trend_type' => $trendType,
            'value' => $value,
            'strength' => $strength,
        ]);
    }

    protected function detectStyleTrends(): array
    {
        $styles = $this->trendData['style_trends'] ?? [];
        arsort($styles);
        return array_slice($styles, 0, 10);
    }

    protected function detectColorTrends(): array
    {
        $colors = $this->trendData['color_trends'] ?? [];
        arsort($colors);
        return array_slice($colors, 0, 10);
    }

    protected function detectMaterialTrends(): array
    {
        $materials = $this->trendData['material_trends'] ?? [];
        arsort($materials);
        return array_slice($materials, 0, 10);
    }

    protected function detectPriceTrends(): array
    {
        $priceData = $this->trendData['price_history'] ?? [];
        if (empty($priceData)) {
            return ['trend' => 'stable', 'avg_price' => 0];
        }

        $recentPrices = array_slice($priceData, -24);
        $avgRecent = array_sum($recentPrices) / count($recentPrices);

        $olderPrices = array_slice($priceData, -48, -24);
        $avgOlder = !empty($olderPrices) ? array_sum($olderPrices) / count($olderPrices) : $avgRecent;

        $trend = 'stable';
        if ($avgRecent > $avgOlder * 1.05) {
            $trend = 'up';
        } elseif ($avgRecent < $avgOlder * 0.95) {
            $trend = 'down';
        }

        return [
            'trend' => $trend,
            'avg_price' => round($avgRecent, 2),
            'price_change' => round(($avgRecent - $avgOlder) / max($avgOlder, 0.01) * 100, 2),
        ];
    }

    protected function detectSeasonalTrends(): array
    {
        $currentMonth = date('n');
        $currentSeason = $this->getSeason($currentMonth);

        return [
            'current_season' => $currentSeason,
            'seasonal_items' => $this->getSeasonalItems($currentSeason),
        ];
    }

    protected function getSeason(int $month): string
    {
        if (in_array($month, [12, 1, 2])) {
            return 'winter';
        } elseif (in_array($month, [3, 4, 5])) {
            return 'spring';
        } elseif (in_array($month, [6, 7, 8])) {
            return 'summer';
        } else {
            return 'autumn';
        }
    }

    protected function getSeasonalItems(string $season): array
    {
        $seasonalMap = [
            'winter' => ['coat', 'jacket', 'sweater', 'boots'],
            'spring' => ['dress', 'light-jacket', 'shoes', 'floral'],
            'summer' => ['t-shirt', 'shorts', 'sandals', 'sunglasses'],
            'autumn' => ['coat', 'jacket', 'boots', 'scarf'],
        ];

        return $seasonalMap[$season] ?? [];
    }

    public function getTopTrends(string $trendType, int $limit = 10): array
    {
        $trends = $this->trendData[$trendType] ?? [];
        arsort($trends);
        return array_slice($trends, 0, $limit);
    }

    public function recordPricePoint(float $price): void
    {
        if (!isset($this->trendData['price_history'])) {
            $this->trendData['price_history'] = [];
        }

        $this->trendData['price_history'][] = $price;

        if (count($this->trendData['price_history']) > 1000) {
            array_shift($this->trendData['price_history']);
        }
    }

    protected function recordToHistory(): void
    {
        $this->history[] = array_merge($this->trendData, [
            'recorded_at' => now()->toDateTimeString(),
        ]);

        if (count($this->history) > 100) {
            array_shift($this->history);
        }
    }

    protected function loadMetrics(): void
    {
        $this->trendData = Cache::get('metrics:trend:data', []);
        $this->history = Cache::get('metrics:trend:history', []);
    }

    protected function saveMetrics(): void
    {
        Cache::put('metrics:trend:data', $this->trendData, 86400 * 7);
        Cache::put('metrics:trend:history', $this->history, 86400 * 30);
    }

    public function reset(): void
    {
        $this->trendData = [];
        $this->history = [];
        Cache::forget('metrics:trend:data');
        Cache::forget('metrics:trend:history');
        Log::info('[TrendMetrics] Reset');
    }

    public function getDashboardData(): array
    {
        return [
            'current_trends' => $this->trendData,
            'top_style_trends' => $this->getTopTrends('style_trends', 5),
            'top_color_trends' => $this->getTopTrends('color_trends', 5),
            'history_count' => count($this->history),
        ];
    }
}
