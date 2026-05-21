<?php

namespace App\AI\Reality;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class EconomicPulseEngine
{
    protected string $engineId;
    protected array $config;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const PULSE_HEALTHY = 'healthy';
    public const PULSE_WARNING = 'warning';
    public const PULSE_CRITICAL = 'critical';

    public function __construct(array $config = [])
    {
        $this->engineId = uniqid('economic_pulse_', true);
        $this->config = array_merge([
            'pulse_interval' => 3600,
            'healthy_threshold' => 0.7,
            'warning_threshold' => 0.4,
        ], $config);
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getEngineId(): string
    {
        return $this->engineId;
    }

    public function pulse(): array
    {
        Log::info("[EconomicPulseEngine] Calculating world economic pulse", [
            'engine_id' => $this->engineId,
        ]);

        $pulse = [
            'pulse_id' => uniqid('pulse_', true),
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        $pulse['global_growth'] = $this->calculateGlobalGrowth();
        $pulse['inflation_pressure'] = $this->calculateInflationPressure();
        $pulse['consumer_strength'] = $this->calculateConsumerStrength();
        $pulse['supply_stability'] = $this->calculateSupplyStability();
        $pulse['market_sentiment'] = $this->calculateMarketSentiment();
        $pulse['liquidity_index'] = $this->calculateLiquidityIndex();

        $pulse['overall_health'] = $this->calculateOverallHealth($pulse);
        $pulse['pulse_status'] = $this->determinePulseStatus($pulse['overall_health']);

        $this->updatedAt = Carbon::now();

        Log::info("[EconomicPulseEngine] Economic pulse calculated", [
            'overall_health' => $pulse['overall_health'],
            'pulse_status' => $pulse['pulse_status'],
        ]);

        return $pulse;
    }

    protected function calculateGlobalGrowth(): float
    {
        $baseGrowth = 0.031;
        $variation = (mt_rand(-10, 15) / 1000);
        return max(-0.05, min(0.10, $baseGrowth + $variation));
    }

    protected function calculateInflationPressure(): float
    {
        $baseInflation = 0.042;
        $variation = (mt_rand(-15, 15) / 1000);
        return max(0.01, min(0.15, $baseInflation + $variation));
    }

    protected function calculateConsumerStrength(): float
    {
        $baseStrength = 0.77;
        $variation = (mt_rand(-20, 20) / 100);
        return max(0.2, min(1.0, $baseStrength + $variation));
    }

    protected function calculateSupplyStability(): float
    {
        $baseStability = 0.68;
        $variation = (mt_rand(-25, 25) / 100);
        return max(0.1, min(1.0, $baseStability + $variation));
    }

    protected function calculateMarketSentiment(): float
    {
        $baseSentiment = 0.55;
        $variation = (mt_rand(-30, 30) / 100);
        return max(0.0, min(1.0, $baseSentiment + $variation));
    }

    protected function calculateLiquidityIndex(): float
    {
        $baseLiquidity = 0.72;
        $variation = (mt_rand(-20, 20) / 100);
        return max(0.1, min(1.0, $baseLiquidity + $variation));
    }

    protected function calculateOverallHealth(array $pulse): float
    {
        $components = [
            'global_growth' => 0.2,
            'consumer_strength' => 0.2,
            'supply_stability' => 0.2,
            'market_sentiment' => 0.2,
            'liquidity_index' => 0.15,
            'inflation_pressure' => 0.05,
        ];

        $health = 0;
        foreach ($components as $key => $weight) {
            $value = $pulse[$key] ?? 0.5;
            if ($key === 'inflation_pressure') {
                $value = 1 - min(1.0, $value / 0.10);
            }
            $health += $value * $weight;
        }

        return max(0.0, min(1.0, $health));
    }

    protected function determinePulseStatus(float $health): string
    {
        if ($health >= $this->config['healthy_threshold']) {
            return self::PULSE_HEALTHY;
        } elseif ($health >= $this->config['warning_threshold']) {
            return self::PULSE_WARNING;
        }
        return self::PULSE_CRITICAL;
    }

    public function toArray(): array
    {
        return [
            'engine_id' => $this->engineId,
            'config' => $this->config,
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        return "【Economic Pulse Engine】\n" .
               "Engine ID: {$this->engineId}\n" .
               "Healthy Threshold: " . ($this->config['healthy_threshold'] * 100) . "%\n" .
               "Warning Threshold: " . ($this->config['warning_threshold'] * 100) . "%\n";
    }
}
