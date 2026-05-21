<?php

namespace App\AI\MetaCivilization\Time;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class DynastyCollapsePredictor
{
    protected string $predictorId;
    protected array $config;
    protected array $predictionHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->predictorId = uniqid('dynasty_collapse_', true);
        $this->config = array_merge([
            'stability_threshold' => 0.4,
            'shock_sensitivity' => 0.2,
        ], $config);
        $this->predictionHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function predictCollapse(array $civilizationMetrics): array
    {
        $score = 0.0;
        $score += (1 - ($civilizationMetrics['stability'] ?? 0.5)) * 0.5;
        $score += ($civilizationMetrics['inequality'] ?? 0.3) * 0.3;
        $score += ($civilizationMetrics['resource_pressure'] ?? 0.4) * 0.2;
        $probability = min(1.0, round($score, 2));

        $prediction = [
            'prediction_id' => uniqid('collapse_', true),
            'probability' => $probability,
            'severity' => $probability > 0.7 ? 'high' : ($probability > 0.4 ? 'medium' : 'low'),
            'recommended_action' => $probability > 0.6 ? 'stabilize_economy' : 'monitor',
            'evaluated_at' => Carbon::now()->toDateTimeString(),
        ];

        $this->predictionHistory[] = $prediction;
        $this->updatedAt = Carbon::now();

        Log::warning('[DynastyCollapsePredictor] Collapse prediction', $prediction);

        return $prediction;
    }

    public function getPredictionHistory(): array
    {
        return $this->predictionHistory;
    }

    public function toArray(): array
    {
        return [
            'predictor_id' => $this->predictorId,
            'config' => $this->config,
            'prediction_count' => count($this->predictionHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Dynasty Collapse Predictor】\n";
        $text .= "Predictor ID: {$this->predictorId}\n";
        $text .= "Predictions: " . count($this->predictionHistory) . "\n";
        $text .= "⚠️ Purpose: 文明崩塌预测器 - 预测千年级社会与经济断层\n";

        return $text;
    }
}
