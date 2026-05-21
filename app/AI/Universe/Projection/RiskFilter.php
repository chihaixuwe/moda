<?php

namespace App\AI\Universe\Projection;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class RiskFilter
{
    protected string $filterId;
    protected array $config;
    protected array $filterHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->filterId = uniqid('risk_filter_', true);
        $this->config = array_merge([
            'max_allowed_risk' => 0.85,
            'require_approval' => true,
        ], $config);
        $this->filterHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getFilterId(): string
    {
        return $this->filterId;
    }

    public function filter(array $projection): ?array
    {
        Log::info("[RiskFilter] Starting risk filter", [
            'filter_id' => $this->filterId,
        ]);

        $filterResult = [
            'filter_id' => uniqid('filter_result_', true),
            'projection' => $projection,
            'started_at' => Carbon::now()->toDateTimeString(),
        ];

        $riskScore = $this->calculateRiskScore($projection);
        $filterResult['risk_score'] = $riskScore;

        if ($riskScore > $this->config['max_allowed_risk']) {
            $filterResult['approved'] = false;
            $filterResult['reason'] = "Risk score {$riskScore} exceeds threshold {$this->config['max_allowed_risk']}";
            $filterResult['action'] = 'blocked';
            $filterResult['completed_at'] = Carbon::now()->toDateTimeString();

            $this->filterHistory[] = $filterResult;
            $this->updatedAt = Carbon::now();

            Log::info("[RiskFilter] Projection blocked", [
                'filter_id' => $this->filterId,
                'risk_score' => $riskScore,
            ]);

            return null;
        }

        $filterResult['approved'] = true;
        $filterResult['reason'] = "Risk score {$riskScore} within threshold";
        $filterResult['action'] = 'approved';
            $filterResult['completed_at'] = Carbon::now()->toDateTimeString();

        $this->filterHistory[] = $filterResult;
        $this->updatedAt = Carbon::now();

        Log::info("[RiskFilter] Projection approved", [
            'filter_id' => $this->filterId,
            'risk_score' => $riskScore,
        ]);

        return $projection;
    }

    protected function calculateRiskScore(array $projection): float
    {
        $riskSignals = $projection['risk_signals'] ?? [];
        $riskScore = 0;

        foreach ($riskSignals as $signal) {
            $severity = $signal['severity'] ?? 'low';
            $weight = match ($severity) {
                'critical' => 0.4,
                'high' => 0.25,
                'medium' => 0.15,
                'low' => 0.05,
                default => 0.1,
            };
            $riskScore += $weight;
        }

        $economicTrends = $projection['economic_trends'] ?? [];
        $scarcityIndex = $economicTrends['scarcity_index'] ?? 0;
        $riskScore += $scarcityIndex * 0.3;

        return min(1.0, max(0.0, $riskScore));
    }

    public function getFilterHistory(): array
    {
        return $this->filterHistory;
    }

    public function getLatestFilter(): ?array
    {
        return end($this->filterHistory) ?: null;
    }

    public function toArray(): array
    {
        return [
            'filter_id' => $this->filterId,
            'config' => $this->config,
            'filter_history_count' => count($this->filterHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Risk Filter】\n";
        $text .= "Filter ID: {$this->filterId}\n";
        $text .= "Max Allowed Risk: " . ($this->config['max_allowed_risk'] * 100) . "%\n";
        $text .= "Filter History: " . count($this->filterHistory) . "\n";

        return $text;
    }
}
