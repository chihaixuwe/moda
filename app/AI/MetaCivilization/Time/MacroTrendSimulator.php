<?php

namespace App\AI\MetaCivilization\Time;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class MacroTrendSimulator
{
    protected string $simulatorId;
    protected array $config;
    protected array $trendHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->simulatorId = uniqid('macro_trend_simulator_', true);
        $this->config = array_merge([
            'trend_depth' => 10,
            'shock_frequency' => 0.15,
        ], $config);
        $this->trendHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function simulate(array $startingPoints): array
    {
        $trends = [];
        foreach ($startingPoints as $topic => $value) {
            $trend = [
                'topic' => $topic,
                'projected_value' => min(1.0, max(0.0, $value + (mt_rand(-20, 20) / 100))),
                'confidence' => 0.6 + mt_rand(0, 30) / 100,
            ];
            $trends[$topic] = $trend;
        }

        $record = [
            'simulation_id' => uniqid('trend_sim_', true),
            'trends' => $trends,
            'simulated_at' => Carbon::now()->toDateTimeString(),
        ];

        $this->trendHistory[] = $record;
        $this->updatedAt = Carbon::now();

        Log::info('[MacroTrendSimulator] Trend simulation', $record);

        return $record;
    }

    public function getTrendHistory(): array
    {
        return $this->trendHistory;
    }

    public function toArray(): array
    {
        return [
            'simulator_id' => $this->simulatorId,
            'config' => $this->config,
            'trend_history_count' => count($this->trendHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Macro Trend Simulator】\n";
        $text .= "Simulator ID: {$this->simulatorId}\n";
        $text .= "Simulations: " . count($this->trendHistory) . "\n";
        $text .= "🌐 Purpose: 宏观趋势模拟器 - 预测技术、资本、文明长期演变\n";

        return $text;
    }
}
