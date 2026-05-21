<?php

namespace App\AI\Reality\Truth;

use App\AI\Reality\Core\WorldState;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class TruthEngine
{
    protected string $engineId;
    protected array $config;
    protected array $truthHistory;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->engineId = uniqid('truth_engine_', true);
        $this->config = array_merge([
            'profit_threshold' => 0.0,
            'cost_threshold' => 0.0,
            'enable_alert' => true,
        ], $config);
        $this->truthHistory = [];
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

    public function calculate(WorldState $worldState): array
    {
        Log::info("[TruthEngine] Starting truth calculation", [
            'engine_id' => $this->engineId,
        ]);

        $revenue = $worldState->getRevenue();
        $costs = $worldState->getCosts();
        $profit = $worldState->getProfit();

        $truth = [
            'engine_id' => $this->engineId,
            'calculated_at' => Carbon::now()->toDateTimeString(),
            'revenue' => $revenue,
            'costs' => $costs,
            'profit' => $profit,
            'profit_margin' => $revenue > 0 ? ($profit / $revenue) * 100 : 0,
            'health_score' => $this->calculateHealthScore($revenue, $costs, $profit),
            'alerts' => $this->generateAlerts($revenue, $costs, $profit),
        ];

        $this->truthHistory[] = $truth;
        $this->updatedAt = Carbon::now();

        Log::info("[TruthEngine] Truth calculation complete", $truth);

        return $truth;
    }

    protected function calculateHealthScore(float $revenue, float $costs, float $profit): float
    {
        $score = 0.0;

        if ($profit > 0) {
            $score += 50.0;
        }

        if ($revenue > $costs) {
            $score += 30.0;
        }

        $profitMargin = $revenue > 0 ? ($profit / $revenue) * 100 : 0;
        if ($profitMargin > 10) {
            $score += 20.0;
        } elseif ($profitMargin > 5) {
            $score += 10.0;
        }

        return min(100.0, $score);
    }

    protected function generateAlerts(float $revenue, float $costs, float $profit): array
    {
        $alerts = [];

        if ($profit < $this->config['profit_threshold']) {
            $alerts[] = [
                'type' => 'warning',
                'message' => 'Profit is below threshold',
                'level' => 'high',
            ];
        }

        if ($costs > $revenue) {
            $alerts[] = [
                'type' => 'danger',
                'message' => 'Costs exceed revenue',
                'level' => 'critical',
            ];
        }

        if ($revenue === 0) {
            $alerts[] = [
                'type' => 'warning',
                'message' => 'No revenue detected',
                'level' => 'medium',
            ];
        }

        return $alerts;
    }

    public function getTruthHistory(): array
    {
        return $this->truthHistory;
    }

    public function getLatestTruth(): ?array
    {
        return end($this->truthHistory) ?: null;
    }

    public function toArray(): array
    {
        return [
            'engine_id' => $this->engineId,
            'config' => $this->config,
            'truth_history' => $this->truthHistory,
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $latestTruth = $this->getLatestTruth();

        $text = "【Truth Engine】\n";
        $text .= "Engine ID: {$this->engineId}\n";

        if ($latestTruth) {
            $text .= "\nLatest Truth:\n";
            $text .= "  Revenue: ¥" . number_format($latestTruth['revenue'], 2) . "\n";
            $text .= "  Costs: ¥" . number_format($latestTruth['costs'], 2) . "\n";
            $text .= "  Profit: ¥" . number_format($latestTruth['profit'], 2) . "\n";
            $text .= "  Profit Margin: " . number_format($latestTruth['profit_margin'], 1) . "%\n";
            $text .= "  Health Score: " . number_format($latestTruth['health_score'], 0) . "/100\n";
            $text .= "  Alerts: " . count($latestTruth['alerts']) . "\n";
        }

        return $text;
    }
}
