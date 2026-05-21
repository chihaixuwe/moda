<?php

namespace App\AI\BusinessOS\Data;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class MarketDataService
{
    protected string $serviceId;
    protected array $config;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->serviceId = uniqid('market_data_', true);
        $this->config = array_merge([
            'data_source' => 'database',
            'cache_ttl' => 3600,
        ], $config);
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getServiceId(): string
    {
        return $this->serviceId;
    }

    public function collect(): array
    {
        Log::info("[MarketDataService] Collecting market data", [
            'service_id' => $this->serviceId,
        ]);

        $marketData = [
            'collected_at' => Carbon::now()->toDateTimeString(),
            'sales_velocity' => $this->getSalesVelocity(),
            'demand_trend' => $this->getDemandTrend(),
            'competitor_prices' => $this->getCompetitorPrices(),
            'market_sentiment' => $this->getMarketSentiment(),
        ];

        $this->updatedAt = Carbon::now();

        Log::info("[MarketDataService] Market data collected", [
            'sales_velocity' => $marketData['sales_velocity'],
            'demand_trend' => $marketData['demand_trend'],
        ]);

        return $marketData;
    }

    protected function getSalesVelocity(): float
    {
        return 1.0 + (mt_rand(-20, 20) / 100);
    }

    protected function getDemandTrend(): string
    {
        $trends = ['increasing', 'stable', 'decreasing'];
        return $trends[array_rand($trends)];
    }

    protected function getCompetitorPrices(): array
    {
        return [
            'competitor_a' => 100.0 + mt_rand(-10, 10),
            'competitor_b' => 95.0 + mt_rand(-10, 10),
            'competitor_c' => 105.0 + mt_rand(-10, 10),
        ];
    }

    protected function getMarketSentiment(): float
    {
        return 0.5 + (mt_rand(-30, 30) / 100);
    }

    public function toArray(): array
    {
        return [
            'service_id' => $this->serviceId,
            'config' => $this->config,
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        return "【Market Data Service】\n" .
               "Service ID: {$this->serviceId}\n" .
               "Data Source: {$this->config['data_source']}\n";
    }
}
