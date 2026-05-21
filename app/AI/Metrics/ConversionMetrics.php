<?php

namespace App\AI\Metrics;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ConversionMetrics
{
    protected array $metrics = [];
    protected array $history = [];

    public function __construct()
    {
        $this->loadMetrics();
    }

    public function collect(): array
    {
        $this->metrics = [
            'total_impressions' => $this->getMetric('total_impressions', 0),
            'total_clicks' => $this->getMetric('total_clicks', 0),
            'total_conversions' => $this->getMetric('total_conversions', 0),
            'total_revenue' => $this->getMetric('total_revenue', 0),
            'ctr' => $this->calculateCTR(),
            'cvr' => $this->calculateCVR(),
            'roi' => $this->calculateROI(),
            'avg_order_value' => $this->calculateAOV(),
            'collected_at' => now()->toDateTimeString(),
        ];

        $this->recordToHistory();
        $this->saveMetrics();

        return $this->metrics;
    }

    public function recordImpression(int $count = 1): void
    {
        $this->incrementMetric('total_impressions', $count);
        Log::info('[ConversionMetrics] Impression recorded', ['count' => $count]);
    }

    public function recordClick(int $count = 1): void
    {
        $this->incrementMetric('total_clicks', $count);
        Log::info('[ConversionMetrics] Click recorded', ['count' => $count]);
    }

    public function recordConversion(float $revenue = 0, int $count = 1): void
    {
        $this->incrementMetric('total_conversions', $count);
        $this->incrementMetric('total_revenue', $revenue);
        Log::info('[ConversionMetrics] Conversion recorded', ['count' => $count, 'revenue' => $revenue]);
    }

    protected function calculateCTR(): float
    {
        $impressions = $this->getMetric('total_impressions', 0);
        if ($impressions === 0) {
            return 0.0;
        }

        $clicks = $this->getMetric('total_clicks', 0);
        return round($clicks / $impressions, 4);
    }

    protected function calculateCVR(): float
    {
        $clicks = $this->getMetric('total_clicks', 0);
        if ($clicks === 0) {
            return 0.0;
        }

        $conversions = $this->getMetric('total_conversions', 0);
        return round($conversions / $clicks, 4);
    }

    protected function calculateROI(): float
    {
        $revenue = $this->getMetric('total_revenue', 0);
        $cost = $this->getMetric('total_cost', 1);
        return round($revenue / $cost, 2);
    }

    protected function calculateAOV(): float
    {
        $conversions = $this->getMetric('total_conversions', 0);
        if ($conversions === 0) {
            return 0.0;
        }

        $revenue = $this->getMetric('total_revenue', 0);
        return round($revenue / $conversions, 2);
    }

    public function getTrends(): array
    {
        $recentHistory = array_slice($this->history, -24);

        $trends = [
            'ctr' => [],
            'cvr' => [],
            'revenue' => [],
        ];

        foreach ($recentHistory as $record) {
            $trends['ctr'][] = $record['ctr'] ?? 0;
            $trends['cvr'][] = $record['cvr'] ?? 0;
            $trends['revenue'][] = $record['total_revenue'] ?? 0;
        }

        return [
            'ctr_trend' => $this->calculateTrend($trends['ctr']),
            'cvr_trend' => $this->calculateTrend($trends['cvr']),
            'revenue_trend' => $this->calculateTrend($trends['revenue']),
            'data_points' => count($recentHistory),
        ];
    }

    protected function calculateTrend(array $values): string
    {
        if (count($values) < 2) {
            return 'stable';
        }

        $firstHalf = array_slice($values, 0, count($values) / 2);
        $secondHalf = array_slice($values, count($values) / 2);

        $avgFirst = array_sum($firstHalf) / count($firstHalf);
        $avgSecond = array_sum($secondHalf) / count($secondHalf);

        $change = ($avgSecond - $avgFirst) / max($avgFirst, 0.0001);

        if ($change > 0.05) {
            return 'up';
        } elseif ($change < -0.05) {
            return 'down';
        }

        return 'stable';
    }

    protected function getMetric(string $key, $default = 0)
    {
        return $this->metrics[$key] ?? Cache::get('metrics:conversion:' . $key, $default);
    }

    protected function setMetric(string $key, $value): void
    {
        $this->metrics[$key] = $value;
        Cache::put('metrics:conversion:' . $key, $value, 86400 * 7);
    }

    protected function incrementMetric(string $key, $amount = 1): void
    {
        $current = $this->getMetric($key, 0);
        $this->setMetric($key, $current + $amount);
    }

    protected function recordToHistory(): void
    {
        $this->history[] = array_merge($this->metrics, [
            'recorded_at' => now()->toDateTimeString(),
        ]);

        if (count($this->history) > 1000) {
            array_shift($this->history);
        }
    }

    protected function loadMetrics(): void
    {
        $this->history = Cache::get('metrics:conversion:history', []);
    }

    protected function saveMetrics(): void
    {
        Cache::put('metrics:conversion:history', $this->history, 86400 * 30);
    }

    public function reset(): void
    {
        $this->metrics = [];
        $this->history = [];
        $keys = ['total_impressions', 'total_clicks', 'total_conversions', 'total_revenue', 'total_cost'];
        foreach ($keys as $key) {
            Cache::forget('metrics:conversion:' . $key);
        }
        Cache::forget('metrics:conversion:history');
        Log::info('[ConversionMetrics] Reset');
    }

    public function getDashboardData(): array
    {
        return [
            'current' => $this->metrics,
            'trends' => $this->getTrends(),
            'history_count' => count($this->history),
        ];
    }
}
