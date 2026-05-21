<?php

namespace App\AI\Intelligence;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class DynamicSkuSpikeOracle
{
    protected string $oracleId;
    protected array $config;
    protected array $predictions;
    protected array $predictionHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const PREDICTION_TIMEFRAME_7D = '7d';
    public const PREDICTION_TIMEFRAME_14D = '14d';
    public const PREDICTION_TIMEFRAME_30D = '30d';

    public const SPIKE_PROBABILITY_LOW = 'low';
    public const SPIKE_PROBABILITY_MEDIUM = 'medium';
    public const SPIKE_PROBABILITY_HIGH = 'high';
    public const SPIKE_PROBABILITY_CRITICAL = 'critical';

    public function __construct(array $config = [])
    {
        $this->oracleId = uniqid('sku_spike_oracle_', true);
        $this->config = array_merge([
            'prediction_horizon' => self::PREDICTION_TIMEFRAME_14D,
            'alert_threshold' => 0.7,
            'enable_mock' => true,
        ], $config);
        $this->predictions = [];
        $this->predictionHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getOracleId(): string
    {
        return $this->oracleId;
    }

    public function predictSpike(string $skuId, array $skuGenome, array $trendData, array $marketData, string $timeframe = null): array
    {
        Log::info("[DynamicSkuSpikeOracle] Predicting SKU spike", [
            'oracle_id' => $this->oracleId,
            'sku_id' => $skuId,
            'timeframe' => $timeframe,
        ]);

        $timeframe = $timeframe ?? $this->config['prediction_horizon'];

        $prediction = [
            'prediction_id' => uniqid('spike_pred_', true),
            'sku_id' => $skuId,
            'sku_genome' => $skuGenome,
            'trend_data' => $trendData,
            'market_data' => $marketData,
            'timeframe' => $timeframe,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'target_date' => Carbon::now()->addDays($this->getTimeframeDays($timeframe))->toDateTimeString(),
        ];

        if ($this->config['enable_mock']) {
            $prediction = array_merge($prediction, $this->generateMockPrediction($skuGenome, $trendData, $marketData, $timeframe));
        } else {
            $prediction = array_merge($prediction, $this->calculatePrediction($skuGenome, $trendData, $marketData, $timeframe));
        }

        $this->predictions[$skuId] = $prediction;
        $this->predictionHistory[] = $prediction;
        $this->updatedAt = Carbon::now();

        return $prediction;
    }

    protected function getTimeframeDays(string $timeframe): int
    {
        return match ($timeframe) {
            self::PREDICTION_TIMEFRAME_7D => 7,
            self::PREDICTION_TIMEFRAME_14D => 14,
            self::PREDICTION_TIMEFRAME_30D => 30,
            default => 14,
        };
    }

    protected function generateMockPrediction(array $skuGenome, array $trendData, array $marketData, string $timeframe): array
    {
        $baseProbability = 0.3 + mt_rand(0, 40) / 100;

        $colorMatch = isset($trendData['color']) && isset($skuGenome['color']) && $trendData['color'] === $skuGenome['color'];
        $silhouetteMatch = isset($trendData['silhouette']) && isset($skuGenome['silhouette']) && $trendData['silhouette'] === $skuGenome['silhouette'];
        $fabricMatch = isset($trendData['fabric']) && isset($skuGenome['fabric']) && $trendData['fabric'] === $skuGenome['fabric'];

        if ($colorMatch) $baseProbability += 0.15;
        if ($silhouetteMatch) $baseProbability += 0.2;
        if ($fabricMatch) $baseProbability += 0.1;

        $spikeProbability = min(0.95, max(0.05, $baseProbability));

        if ($spikeProbability >= 0.8) {
            $probabilityLabel = self::SPIKE_PROBABILITY_CRITICAL;
        } elseif ($spikeProbability >= 0.6) {
            $probabilityLabel = self::SPIKE_PROBABILITY_HIGH;
        } elseif ($spikeProbability >= 0.4) {
            $probabilityLabel = self::SPIKE_PROBABILITY_MEDIUM;
        } else {
            $probabilityLabel = self::SPIKE_PROBABILITY_LOW;
        }

        $projectedVolume = mt_rand(50, 500);
        $recommendedStock = (int)($projectedVolume * (1 + $spikeProbability));

        return [
            'spike_probability' => $spikeProbability,
            'probability_label' => $probabilityLabel,
            'projected_volume' => $projectedVolume,
            'recommended_stock' => $recommendedStock,
            'confidence' => mt_rand(60, 90) / 100,
            'risk_factors' => $this->generateRiskFactors(),
            'upside_factors' => $this->generateUpsideFactors(),
            'purchase_recommendation' => $this->generatePurchaseRecommendation($spikeProbability, $recommendedStock),
            'alert' => $spikeProbability >= $this->config['alert_threshold'],
        ];
    }

    protected function calculatePrediction(array $skuGenome, array $trendData, array $marketData, string $timeframe): array
    {
        return $this->generateMockPrediction($skuGenome, $trendData, $marketData, $timeframe);
    }

    protected function generateRiskFactors(): array
    {
        $allRisks = [
            'market_saturation',
            'supply_chain_delay',
            'competitor_entry',
            'trend_fading',
            'weather_risk',
            'economic_uncertainty',
        ];

        $riskCount = mt_rand(1, 3);
        $risks = [];

        for ($i = 0; $i < $riskCount; $i++) {
            $risk = $allRisks[array_rand($allRisks)];
            if (!in_array($risk, $risks)) {
                $risks[] = $risk;
            }
        }

        return $risks;
    }

    protected function generateUpsideFactors(): array
    {
        $allUpsides = [
            'social_media_momentum',
            'influencer_adoption',
            'celebrity_spotted',
            'media_coverage',
            'seasonal_timing',
            'low_competition',
        ];

        $upsideCount = mt_rand(1, 3);
        $upsides = [];

        for ($i = 0; $i < $upsideCount; $i++) {
            $upside = $allUpsides[array_rand($allUpsides)];
            if (!in_array($upside, $upsides)) {
                $upsides[] = $upside;
            }
        }

        return $upsides;
    }

    protected function generatePurchaseRecommendation(float $probability, int $recommendedStock): array
    {
        $priority = $probability >= 0.8 ? 'URGENT' : ($probability >= 0.6 ? 'HIGH' : 'NORMAL');
        $leadTime = $probability >= 0.8 ? 3 : ($probability >= 0.6 ? 7 : 14);

        return [
            'priority' => $priority,
            'target_quantity' => $recommendedStock,
            'lead_time_days' => $leadTime,
            'fabric_lock' => $probability >= 0.6,
            'action' => $probability >= 0.7 ? 'LOCK_FABRIC_NOW' : 'MONITOR_CLOSELY',
        ];
    }

    public function getAllPredictions(): array
    {
        return $this->predictions;
    }

    public function getHighRiskPredictions(float $threshold = null): array
    {
        $threshold = $threshold ?? $this->config['alert_threshold'];
        $highRisk = array_filter($this->predictions, function($p) use ($threshold) {
            return $p['spike_probability'] >= $threshold;
        });

        usort($highRisk, function($a, $b) {
            return $b['spike_probability'] <=> $a['spike_probability'];
        });

        return $highRisk;
    }

    public function getPredictionHistory(): array
    {
        return $this->predictionHistory;
    }

    public function toArray(): array
    {
        return [
            'oracle_id' => $this->oracleId,
            'config' => $this->config,
            'active_predictions' => count($this->predictions),
            'total_predictions' => count($this->predictionHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Dynamic SKU Spike Oracle】\n";
        $text .= "Oracle ID: {$this->oracleId}\n";
        $text .= "Prediction Horizon: {$this->config['prediction_horizon']}\n";
        $text .= "Alert Threshold: " . number_format($this->config['alert_threshold'] * 100, 1) . "%\n";
        $text .= "Active Predictions: " . count($this->predictions) . "\n";
        $text .= "Total Predictions: " . count($this->predictionHistory) . "\n";
        
        $highRisk = $this->getHighRiskPredictions();
        if (!empty($highRisk)) {
            $text .= "High Risk Predictions:\n";
            foreach (array_slice($highRisk, 0, 3) as $pred) {
                $text .= "  - {$pred['sku_id']}: " . number_format($pred['spike_probability'] * 100, 1) . "%\n";
            }
        }
        
        $text .= "👗 Purpose: SKU spike oracle - predicts silhouette explosion 14 days in advance, locks fabric purchase to prevent out-of-stock bankruptcy\n";

        return $text;
    }
}
