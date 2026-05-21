<?php

namespace App\AI\Core;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Collection;

class LearningEngine
{
    protected string $engineId;
    protected array $config;
    protected Collection $memory;
    protected array $metadata;

    public function __construct(array $config = [])
    {
        $this->engineId = uniqid('learning_engine_', true);
        $this->config = array_merge([
            'memory_limit' => 1000,
            'learning_rate' => 0.1,
            'decay_factor' => 0.95,
        ], $config);
        $this->memory = collect();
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

    public function getMemory(): Collection
    {
        return $this->memory;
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

    public function record(array $decision, array $result): array
    {
        Log::info("[LearningEngine] Recording decision and result", [
            'engine_id' => $this->engineId,
            'decision_id' => $decision['decision_id'] ?? 'unknown',
        ]);

        $record = [
            'record_id' => uniqid('learning_record_', true),
            'decision' => $decision,
            'result' => $result,
            'accuracy' => $this->calculateAccuracy($decision, $result),
            'deviation' => $this->calculateDeviation($decision, $result),
            'roi' => $this->calculateROI($decision, $result),
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        $this->memory->push($record);

        if ($this->memory->count() > $this->config['memory_limit']) {
            $this->memory->shift();
        }

        $this->metadata['last_record'] = $record;
        $this->metadata['total_records'] = $this->memory->count();

        Log::info("[LearningEngine] Record saved", [
            'record_id' => $record['record_id'],
            'accuracy' => $record['accuracy'],
            'roi' => $record['roi'],
        ]);

        return $record;
    }

    protected function calculateAccuracy(array $decision, array $result): float
    {
        $shouldPurchase = $decision['should_purchase'] ?? false;
        $actualOutcome = $result['success'] ?? false;

        if ($shouldPurchase === $actualOutcome) {
            return 1.0;
        }

        $recommendedQty = $decision['recommended_quantity'] ?? 0;
        $actualQty = $result['actual_quantity'] ?? $recommendedQty;

        if ($recommendedQty > 0 && $actualQty > 0) {
            $ratio = min($recommendedQty, $actualQty) / max($recommendedQty, $actualQty);
            return $ratio;
        }

        return 0.5;
    }

    protected function calculateDeviation(array $decision, array $result): float
    {
        $expectedProfit = $decision['expected_profit_impact'] ?? 0;
        $actualProfit = $result['actual_profit'] ?? $expectedProfit;

        if ($expectedProfit === 0) {
            return 0;
        }

        return abs(($actualProfit - $expectedProfit) / $expectedProfit);
    }

    protected function calculateROI(array $decision, array $result): float
    {
        $expectedProfit = $decision['expected_profit_impact'] ?? 0;
        $actualProfit = $result['actual_profit'] ?? 0;
        $cost = $result['total_cost'] ?? 1;

        if ($cost <= 0) {
            return 0;
        }

        return $actualProfit / $cost;
    }

    public function getAverageAccuracy(): float
    {
        if ($this->memory->isEmpty()) {
            return 0.5;
        }

        return $this->memory->avg('accuracy');
    }

    public function getAverageDeviation(): float
    {
        if ($this->memory->isEmpty()) {
            return 0;
        }

        return $this->memory->avg('deviation');
    }

    public function getAverageROI(): float
    {
        if ($this->memory->isEmpty()) {
            return 0;
        }

        return $this->memory->avg('roi');
    }

    public function getRecentRecords(int $limit = 10): Collection
    {
        return $this->memory->reverse()->take($limit)->values();
    }

    public function learn(): array
    {
        Log::info("[LearningEngine] Starting learning cycle", [
            'engine_id' => $this->engineId,
            'memory_count' => $this->memory->count(),
        ]);

        $avgAccuracy = $this->getAverageAccuracy();
        $avgDeviation = $this->getAverageDeviation();
        $avgROI = $this->getAverageROI();

        $insights = [
            'should_improve_accuracy' => $avgAccuracy < 0.8,
            'should_reduce_deviation' => $avgDeviation > 0.2,
            'should_optimize_roi' => $avgROI < 1.5,
            'recommended_actions' => $this->generateRecommendations($avgAccuracy, $avgDeviation, $avgROI),
        ];

        $this->metadata['learning_insights'] = $insights;
        $this->metadata['learned_at'] = Carbon::now()->toDateTimeString();

        Log::info("[LearningEngine] Learning complete", $insights);

        return [
            'engine_id' => $this->engineId,
            'average_accuracy' => round($avgAccuracy, 4),
            'average_deviation' => round($avgDeviation, 4),
            'average_roi' => round($avgROI, 4),
            'total_records' => $this->memory->count(),
            'insights' => $insights,
        ];
    }

    protected function generateRecommendations(float $accuracy, float $deviation, float $roi): array
    {
        $recommendations = [];

        if ($accuracy < 0.8) {
            $recommendations[] = 'Increase sample size for demand forecasting';
            $recommendations[] = 'Review supplier scoring weights';
        }

        if ($deviation > 0.2) {
            $recommendations[] = 'Adjust profit estimation factors';
            $recommendations[] = 'Add more risk factors to calculations';
        }

        if ($roi < 1.5) {
            $recommendations[] = 'Optimize purchase quantity calculations';
            $recommendations[] = 'Review supplier pricing strategy';
        }

        if (empty($recommendations)) {
            $recommendations[] = 'System performing well - continue current strategy';
        }

        return $recommendations;
    }

    public function toArray(): array
    {
        return [
            'engine_id' => $this->engineId,
            'config' => $this->config,
            'memory_count' => $this->memory->count(),
            'average_accuracy' => $this->getAverageAccuracy(),
            'average_deviation' => $this->getAverageDeviation(),
            'average_roi' => $this->getAverageROI(),
            'metadata' => $this->metadata,
        ];
    }

    public function toText(): string
    {
        $text = "【Learning Engine】\n";
        $text .= "Engine ID: {$this->engineId}\n";
        $text .= "Memory Limit: {$this->config['memory_limit']}\n";
        $text .= "Learning Rate: {$this->config['learning_rate']}\n";
        $text .= "Decay Factor: {$this->config['decay_factor']}\n";
        $text .= "Total Records: {$this->memory->count()}\n";
        $text .= "Average Accuracy: " . round($this->getAverageAccuracy() * 100, 1) . "%\n";
        $text .= "Average Deviation: " . round($this->getAverageDeviation() * 100, 1) . "%\n";
        $text .= "Average ROI: " . round($this->getAverageROI(), 2) . "x\n";
        return $text;
    }
}
