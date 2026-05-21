<?php

namespace App\AI\Hooks;

use App\AI\Events\TrendCaptureEvent;
use App\AI\Runtime\AIEventBus;

class TrendCaptureHook extends BaseHook
{
    public function captureSocialTrend(string $tenantId, string $source, string $trendName, string $category, array $trendData = [], float $confidence = 0.0, array $context = []): void
    {
        $event = TrendCaptureEvent::captureFromSocial($tenantId, $source, $trendName, $category, $trendData, $confidence, $context);
        $this->publish('fashion.trend_capture', ['event' => $event, 'source' => 'trend_capture']);
    }

    public function captureRunwayTrend(string $tenantId, string $designer, string $season, string $year, array $trends, array $context = []): void
    {
        $event = TrendCaptureEvent::captureFromRunway($tenantId, $designer, $season, $year, $trends, $context);
        $this->publish('fashion.trend_capture', ['event' => $event, 'source' => 'trend_capture']);
    }

    public function captureInternalTrend(string $tenantId, string $category, array $hotProducts, array $risingStyles, array $context = []): void
    {
        $event = TrendCaptureEvent::captureInternal($tenantId, $category, $hotProducts, $risingStyles, $context);
        $this->publish('fashion.trend_capture', ['event' => $event, 'source' => 'trend_capture']);
    }
}
