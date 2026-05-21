<?php

namespace App\AI\Reality;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class GlobalSignalCollector
{
    protected string $collectorId;
    protected array $config;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->collectorId = uniqid('global_signal_', true);
        $this->config = array_merge([
            'data_sources' => ['market', 'news', 'social'],
            'update_frequency' => 3600,
        ], $config);
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getCollectorId(): string
    {
        return $this->collectorId;
    }

    public function collect(): array
    {
        Log::info("[GlobalSignalCollector] Collecting global signals", [
            'collector_id' => $this->collectorId,
        ]);

        $signals = [
            'collected_at' => Carbon::now()->toDateTimeString(),
            'collector_id' => $this->collectorId,
        ];

        $signals['market_prices'] = $this->collectMarketPrices();
        $signals['exchange_rates'] = $this->collectExchangeRates();
        $signals['raw_materials'] = $this->collectRawMaterials();
        $signals['commodity_demand'] = $this->collectCommodityDemand();
        $signals['news_events'] = $this->collectNewsEvents();
        $signals['risk_index'] = $this->calculateRiskIndex();

        $this->updatedAt = Carbon::now();

        Log::info("[GlobalSignalCollector] Global signals collected", [
            'signal_count' => count($signals),
            'risk_index' => $signals['risk_index'],
        ]);

        return $signals;
    }

    protected function collectMarketPrices(): array
    {
        return [
            'crude_oil' => 78.40 + (mt_rand(-50, 50) / 10),
            'brent_oil' => 82.50 + (mt_rand(-50, 50) / 10),
            'natural_gas' => 3.25 + (mt_rand(-20, 20) / 100),
            'gold' => 2340.50 + (mt_rand(-200, 200) / 10),
            'silver' => 28.50 + (mt_rand(-20, 20) / 10),
            'copper' => 3.85 + (mt_rand(-20, 20) / 100),
            'aluminum' => 2.45 + (mt_rand(-20, 20) / 100),
        ];
    }

    protected function collectExchangeRates(): array
    {
        return [
            'usd_cny' => 7.12 + (mt_rand(-5, 5) / 100),
            'usd_eur' => 0.92 + (mt_rand(-5, 5) / 100),
            'usd_gbp' => 0.79 + (mt_rand(-5, 5) / 100),
            'usd_jpy' => 147.50 + (mt_rand(-20, 20) / 10),
            'usd_krw' => 1320.00 + (mt_rand(-50, 50)),
            'eur_cny' => 7.73 + (mt_rand(-5, 5) / 100),
        ];
    }

    protected function collectRawMaterials(): array
    {
        return [
            'cotton' => 0.85 + (mt_rand(-10, 10) / 100),
            'polyester' => 0.95 + (mt_rand(-10, 10) / 100),
            'wool' => 12.50 + (mt_rand(-100, 100) / 100),
            'leather' => 8.75 + (mt_rand(-100, 100) / 100),
            'nylon' => 1.25 + (mt_rand(-10, 10) / 100),
        ];
    }

    protected function collectCommodityDemand(): array
    {
        return [
            'apparel' => 0.92 + (mt_rand(-10, 10) / 100),
            'electronics' => 1.05 + (mt_rand(-10, 10) / 100),
            'home_goods' => 0.88 + (mt_rand(-10, 10) / 100),
            'sports_equipment' => 0.95 + (mt_rand(-10, 10) / 100),
            'seasonal_boost' => 1.0 + (mt_rand(-20, 20) / 100),
        ];
    }

    protected function collectNewsEvents(): array
    {
        $events = [];
        $eventTypes = ['economic', 'political', 'trade', 'supply_chain', 'market'];
        $impacts = ['low', 'medium', 'high', 'critical'];

        if (mt_rand(0, 1) === 1) {
            $events[] = [
                'event_id' => uniqid('event_', true),
                'type' => $eventTypes[array_rand($eventTypes)],
                'impact' => $impacts[array_rand($impacts)],
                'timestamp' => Carbon::now()->toDateTimeString(),
                'summary' => 'Market event detected',
            ];
        }

        return $events;
    }

    protected function calculateRiskIndex(): float
    {
        $components = [
            'market_volatility' => 0.35 + (mt_rand(-20, 20) / 100),
            'supply_chain_risk' => 0.28 + (mt_rand(-20, 20) / 100),
            'geopolitical_risk' => 0.42 + (mt_rand(-20, 20) / 100),
            'currency_risk' => 0.18 + (mt_rand(-10, 10) / 100),
        ];

        $riskIndex = array_sum($components) / count($components);
        return max(0.0, min(1.0, $riskIndex));
    }

    public function toArray(): array
    {
        return [
            'collector_id' => $this->collectorId,
            'config' => $this->config,
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        return "【Global Signal Collector】\n" .
               "Collector ID: {$this->collectorId}\n" .
               "Data Sources: " . implode(', ', $this->config['data_sources']) . "\n" .
               "Update Frequency: {$this->config['update_frequency']}s\n";
    }
}
