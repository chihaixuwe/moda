<?php

namespace App\AI\Production\Core;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class ProfitController
{
    protected string $controllerId;
    protected array $config;
    protected array $profitHistory;
    protected float $totalProfit;
    protected float $totalRevenue;
    protected float $totalCost;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->controllerId = uniqid('profit_controller_', true);
        $this->config = array_merge([
            'target_profit_margin' => 0.15,
            'database_table' => 'ai_profit_log',
            'enable_db_logging' => false,
        ], $config);
        $this->profitHistory = [];
        $this->totalProfit = 0;
        $this->totalRevenue = 0;
        $this->totalCost = 0;
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getControllerId(): string
    {
        return $this->controllerId;
    }

    public function record(array $result): float
    {
        Log::info("[ProfitController] Recording profit result", [
            'controller_id' => $this->controllerId,
        ]);

        $revenue = $result['revenue'] ?? 0;
        $cost = $result['cost'] ?? 0;
        $profit = $revenue - $cost;
        $profitMargin = $revenue > 0 ? $profit / $revenue : 0;

        $record = [
            'record_id' => uniqid('profit_record_', true),
            'recorded_at' => Carbon::now()->toDateTimeString(),
            'revenue' => $revenue,
            'cost' => $cost,
            'profit' => $profit,
            'profit_margin' => $profitMargin,
            'result' => $result,
        ];

        $this->profitHistory[] = $record;
        $this->totalRevenue += $revenue;
        $this->totalCost += $cost;
        $this->totalProfit += $profit;

        if ($this->config['enable_db_logging']) {
            try {
                DB::table($this->config['database_table'])->insert([
                    'revenue' => $revenue,
                    'cost' => $cost,
                    'profit' => $profit,
                    'profit_margin' => $profitMargin,
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                ]);
            } catch (\Exception $e) {
                Log::error("[ProfitController] Database logging failed", [
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->updatedAt = Carbon::now();

        Log::info("[ProfitController] Profit recorded", [
            'revenue' => $revenue,
            'cost' => $cost,
            'profit' => $profit,
            'profit_margin' => $profitMargin,
        ]);

        return $profit;
    }

    public function getTotalProfit(): float
    {
        return $this->totalProfit;
    }

    public function getTotalRevenue(): float
    {
        return $this->totalRevenue;
    }

    public function getTotalCost(): float
    {
        return $this->totalCost;
    }

    public function getAverageProfitMargin(): float
    {
        $count = count($this->profitHistory);
        if ($count === 0) {
            return 0;
        }

        $totalMargin = 0;
        foreach ($this->profitHistory as $record) {
            $totalMargin += $record['profit_margin'];
        }

        return $totalMargin / $count;
    }

    public function getProfitHistory(): array
    {
        return $this->profitHistory;
    }

    public function getLatestProfit(): ?array
    {
        return end($this->profitHistory) ?: null;
    }

    public function isProfitable(): bool
    {
        return $this->totalProfit > 0;
    }

    public function meetsTargetMargin(): bool
    {
        $avgMargin = $this->getAverageProfitMargin();
        return $avgMargin >= $this->config['target_profit_margin'];
    }

    public function toArray(): array
    {
        return [
            'controller_id' => $this->controllerId,
            'config' => $this->config,
            'total_revenue' => $this->totalRevenue,
            'total_cost' => $this->totalCost,
            'total_profit' => $this->totalProfit,
            'average_profit_margin' => $this->getAverageProfitMargin(),
            'is_profitable' => $this->isProfitable(),
            'meets_target_margin' => $this->meetsTargetMargin(),
            'profit_history_count' => count($this->profitHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Profit Controller】\n";
        $text .= "Controller ID: {$this->controllerId}\n";
        $text .= "Total Revenue: ¥" . number_format($this->totalRevenue, 2) . "\n";
        $text .= "Total Cost: ¥" . number_format($this->totalCost, 2) . "\n";
        $text .= "Total Profit: ¥" . number_format($this->totalProfit, 2) . "\n";
        $text .= "Average Profit Margin: " . number_format($this->getAverageProfitMargin() * 100, 2) . "%\n";
        $text .= "Target Margin: " . ($this->config['target_profit_margin'] * 100) . "%\n";
        $text .= "Status: " . ($this->isProfitable() ? '✅ Profitable' : '❌ Not Profitable') . "\n";
        $text .= "Meets Target: " . ($this->meetsTargetMargin() ? '✅ Yes' : '❌ No') . "\n";
        $text .= "Profit Records: " . count($this->profitHistory) . "\n";

        return $text;
    }
}
