<?php

namespace App\AI\Reality;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class RealityStateEngine
{
    protected string $engineId;
    public array $markets;
    public array $currencies;
    public array $supplyChains;
    public array $consumerDemand;
    public array $riskSignals;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct()
    {
        $this->engineId = uniqid('reality_state_', true);
        $this->markets = [];
        $this->currencies = [];
        $this->supplyChains = [];
        $this->consumerDemand = [];
        $this->riskSignals = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(): self
    {
        return new self();
    }

    public function getEngineId(): string
    {
        return $this->engineId;
    }

    public function capture(): array
    {
        Log::info("[RealityStateEngine] Capturing unified reality state", [
            'engine_id' => $this->engineId,
        ]);

        $this->markets = $this->captureMarkets();
        $this->currencies = $this->captureCurrencies();
        $this->supplyChains = $this->captureSupplyChains();
        $this->consumerDemand = $this->captureConsumerDemand();
        $this->riskSignals = $this->captureRiskSignals();

        $this->updatedAt = Carbon::now();

        $state = [
            'engine_id' => $this->engineId,
            'captured_at' => Carbon::now()->toDateTimeString(),
            'markets' => $this->markets,
            'currencies' => $this->currencies,
            'supply_chains' => $this->supplyChains,
            'consumer_demand' => $this->consumerDemand,
            'risk_signals' => $this->riskSignals,
        ];

        Log::info("[RealityStateEngine] Reality state captured", [
            'market_count' => count($this->markets),
            'risk_signal_count' => count($this->riskSignals),
        ]);

        return $state;
    }

    protected function captureMarkets(): array
    {
        return [
            'stock_market' => [
                'sp500' => 5120.50 + (mt_rand(-100, 100) / 10),
                'nasdaq' => 16200.75 + (mt_rand(-200, 200) / 10),
                'shanghai' => 3150.25 + (mt_rand(-50, 50) / 10),
            ],
            'commodities' => [
                'oil' => 78.40 + (mt_rand(-50, 50) / 10),
                'gold' => 2340.50 + (mt_rand(-200, 200) / 10),
                'copper' => 3.85 + (mt_rand(-20, 20) / 100),
            ],
            'cryptocurrency' => [
                'btc' => 62500.00 + (mt_rand(-2000, 2000)),
                'eth' => 3450.00 + (mt_rand(-200, 200)),
            ],
        ];
    }

    protected function captureCurrencies(): array
    {
        return [
            'usd_cny' => 7.12 + (mt_rand(-5, 5) / 100),
            'eur_usd' => 1.08 + (mt_rand(-5, 5) / 100),
            'gbp_usd' => 1.26 + (mt_rand(-5, 5) / 100),
            'jpy_usd' => 0.0068 + (mt_rand(-2, 2) / 10000),
        ];
    }

    protected function captureSupplyChains(): array
    {
        return [
            'shipping_rates' => [
                'baltic_dry' => 1320 + mt_rand(-200, 200),
                'china_us_west' => 2800 + mt_rand(-300, 300),
            ],
            'port_congestion' => [
                'los_angeles' => 0.42 + (mt_rand(-20, 20) / 100),
                'shanghai' => 0.28 + (mt_rand(-20, 20) / 100),
            ],
            'inventory_levels' => [
                'electronics' => 0.75 + (mt_rand(-20, 20) / 100),
                'apparel' => 0.68 + (mt_rand(-20, 20) / 100),
            ],
        ];
    }

    protected function captureConsumerDemand(): array
    {
        return [
            'consumer_confidence' => 0.72 + (mt_rand(-10, 10) / 100),
            'retail_sales' => 1.03 + (mt_rand(-5, 5) / 100),
            'e_commerce_growth' => 1.08 + (mt_rand(-5, 5) / 100),
            'seasonal_demand' => [
                'apparel' => 0.85 + (mt_rand(-20, 20) / 100),
                'electronics' => 0.92 + (mt_rand(-20, 20) / 100),
            ],
        ];
    }

    protected function captureRiskSignals(): array
    {
        $signals = [];

        $fearIndex = 0.42 + (mt_rand(-20, 20) / 100);
        if ($fearIndex > 0.6) {
            $signals[] = [
                'type' => 'market_fear',
                'severity' => 'high',
                'value' => $fearIndex,
                'message' => 'High market fear detected',
            ];
        }

        $supplyRisk = 0.35 + (mt_rand(-20, 20) / 100);
        if ($supplyRisk > 0.5) {
            $signals[] = [
                'type' => 'supply_chain',
                'severity' => 'medium',
                'value' => $supplyRisk,
                'message' => 'Supply chain disruption risk',
            ];
        }

        $currencyVolatility = 0.18 + (mt_rand(-10, 10) / 100);
        if ($currencyVolatility > 0.3) {
            $signals[] = [
                'type' => 'currency_volatility',
                'severity' => 'medium',
                'value' => $currencyVolatility,
                'message' => 'High currency volatility',
            ];
        }

        return $signals;
    }

    public function toArray(): array
    {
        return [
            'engine_id' => $this->engineId,
            'markets' => $this->markets,
            'currencies' => $this->currencies,
            'supply_chains' => $this->supplyChains,
            'consumer_demand' => $this->consumerDemand,
            'risk_signals' => $this->riskSignals,
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Reality State Engine】\n";
        $text .= "Engine ID: {$this->engineId}\n";
        $text .= "Markets: " . count($this->markets) . " categories\n";
        $text .= "Risk Signals: " . count($this->riskSignals) . " active\n";
        $text .= "Last Updated: {$this->updatedAt->toDateTimeString()}\n";

        return $text;
    }
}
