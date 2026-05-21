<?php

namespace App\AI\Procurement;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class DemandForecastEngine
{
    protected string $engineId;
    protected array $config;
    protected array $metadata;

    public function __construct(array $config = [])
    {
        $this->engineId = uniqid('demand_forecast_', true);
        $this->config = array_merge([
            'moving_average_days' => 7,
            'trend_weight' => 0.3,
            'seasonality_weight' => 0.2,
            'hype_weight' => 0.1,
        ], $config);
        $this->metadata = [];
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getEngineId(): string
    {
        return $this->engineId;
    }

    public function getConfig(): array
    {
        return $this->config;
    }

    public function getMetadata(): array
    {
        return $this->metadata;
    }

    public function setMetadata(array $metadata): self
    {
        $this->metadata = $metadata;
        return $this;
    }

    public function addMetadata(string $key, mixed $value): self
    {
        $this->metadata[$key] = $value;
        return $this;
    }

    public function predict(ProcurementContext $context): array
    {
        Log::info("[DemandForecastEngine] Starting prediction", [
            'engine_id' => $this->engineId,
            'product_id' => $context->getProductId(),
        ]);

        $dailyDemand = $this->calculateDailyDemand($context);
        $growthRate = $this->calculateGrowthRate($context);
        $peakPrediction = $this->calculatePeakPrediction($context, $dailyDemand, $growthRate);
        $daysUntilStockout = $this->calculateDaysUntilStockout($context, $dailyDemand);
        $isHotProduct = $this->isHotProduct($context, $growthRate);

        $forecast = [
            'daily_demand' => round($dailyDemand, 1),
            'growth_rate' => round($growthRate * 100, 1),
            'peak_prediction' => round($peakPrediction, 1),
            'days_until_stockout' => $daysUntilStockout,
            'is_hot_product' => $isHotProduct,
            'confidence' => $this->calculateConfidence($context),
            'generated_at' => Carbon::now()->toDateTimeString(),
        ];

        $this->metadata['forecast'] = $forecast;

        Log::info("[DemandForecastEngine] Prediction complete", $forecast);

        return $forecast;
    }

    protected function calculateDailyDemand(ProcurementContext $context): float
    {
        $historicalSales = $context->getHistoricalSales();
        $days = $this->config['moving_average_days'];

        if (empty($historicalSales)) {
            return $context->getDailySales() ?: 10;
        }

        $recentSales = array_slice($historicalSales, -$days);
        $totalSales = array_sum(array_column($recentSales, 'quantity'));
        $avgSales = $totalSales / count($recentSales);

        return max(1, $avgSales);
    }

    protected function calculateGrowthRate(ProcurementContext $context): float
    {
        $historicalSales = $context->getHistoricalSales();

        if (count($historicalSales) < 14) {
            return 0;
        }

        $recent7Days = array_slice($historicalSales, -7);
        $previous7Days = array_slice($historicalSales, -14, 7);

        $recentAvg = array_sum(array_column($recent7Days, 'quantity')) / 7;
        $previousAvg = array_sum(array_column($previous7Days, 'quantity')) / 7;

        if ($previousAvg <= 0) {
            return 0.1;
        }

        $growthRate = ($recentAvg - $previousAvg) / $previousAvg;

        return max(-0.5, min(2.0, $growthRate));
    }

    protected function calculatePeakPrediction(ProcurementContext $context, float $dailyDemand, float $growthRate): float
    {
        $movingAverage = $dailyDemand;
        $trendFactor = 1 + ($growthRate * $this->config['trend_weight']);
        $seasonalityFactor = 1 + $this->config['seasonality_weight'];
        $hypeFactor = 1 + $this->config['hype_weight'];

        $futureDemand = $movingAverage * $trendFactor * $seasonalityFactor * $hypeFactor;

        return $futureDemand;
    }

    protected function calculateDaysUntilStockout(ProcurementContext $context, float $dailyDemand): int
    {
        if ($dailyDemand <= 0) {
            return 999;
        }

        $currentStock = $context->getCurrentStock();
        $daysUntilStockout = (int) floor($currentStock / $dailyDemand);

        return max(0, $daysUntilStockout);
    }

    protected function isHotProduct(ProcurementContext $context, float $growthRate): bool
    {
        $marketSignals = $context->getMarketSignals();
        $isHotProductSignal = $marketSignals['hot_product'] ?? false;

        $isHighGrowth = $growthRate > 0.3;

        $daysUntilStockout = $this->calculateDaysUntilStockout(
            $context,
            $this->calculateDailyDemand($context)
        );

        $isLowStockoutRisk = $daysUntilStockout < 14;

        return $isHotProductSignal || $isHighGrowth || $isLowStockoutRisk;
    }

    protected function calculateConfidence(ProcurementContext $context): float
    {
        $historicalSales = $context->getHistoricalSales();
        $dataPoints = count($historicalSales);

        if ($dataPoints >= 30) {
            return 0.95;
        } elseif ($dataPoints >= 14) {
            return 0.85;
        } elseif ($dataPoints >= 7) {
            return 0.7;
        } else {
            return 0.5;
        }
    }

    public function toArray(): array
    {
        return [
            'engine_id' => $this->engineId,
            'config' => $this->config,
            'metadata' => $this->metadata,
        ];
    }

    public function toText(): string
    {
        $text = "【Demand Forecast Engine】\n";
        $text .= "Engine ID: {$this->engineId}\n";
        $text .= "Moving Average Days: {$this->config['moving_average_days']}\n";
        $text .= "Trend Weight: {$this->config['trend_weight']}\n";
        $text .= "Seasonality Weight: {$this->config['seasonality_weight']}\n";
        $text .= "Hype Weight: {$this->config['hype_weight']}\n";
        return $text;
    }
}
