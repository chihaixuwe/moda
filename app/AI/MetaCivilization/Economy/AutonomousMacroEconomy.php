<?php

namespace App\AI\MetaCivilization\Economy;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class AutonomousMacroEconomy
{
    protected string $engineId;
    protected GlobalCapitalMesh $capitalMesh;
    protected InterCivilizationTradeEngine $tradeEngine;
    protected PlanetaryResourceBalancer $resourceBalancer;
    protected array $macroHistory;
    protected array $config;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->engineId = uniqid('autonomous_macro_economy_', true);
        $this->config = array_merge([
            'optimization_cycle' => 60,
            'imbalanced_threshold' => 0.2,
        ], $config);
        $this->capitalMesh = GlobalCapitalMesh::make($config);
        $this->tradeEngine = InterCivilizationTradeEngine::make($config);
        $this->resourceBalancer = PlanetaryResourceBalancer::make($config);
        $this->macroHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function optimize(array $targets): array
    {
        Log::info('[AutonomousMacroEconomy] Optimizing macro economy', [
            'engine_id' => $this->engineId,
            'targets' => $targets,
        ]);

        $capitalAdjustments = [];
        foreach ($targets['capital'] ?? [] as $source => $allocation) {
            $capitalAdjustments[] = $this->capitalMesh->allocateCapital($source, $allocation['target'], $allocation['amount'], $allocation['options'] ?? []);
        }

        $tradeResults = [];
        foreach ($targets['trade'] ?? [] as $proposal) {
            $tradeResults[] = $this->tradeEngine->settleTrade($proposal);
        }

        $resourceAdjustments = $this->resourceBalancer->rebalance($targets['resource'] ?? []);

        $record = [
            'timestamp' => Carbon::now()->toDateTimeString(),
            'capital_adjustments' => $capitalAdjustments,
            'trade_results' => $tradeResults,
            'resource_adjustments' => $resourceAdjustments,
        ];

        $this->macroHistory[] = $record;
        $this->updatedAt = Carbon::now();

        return $record;
    }

    public function getMacroHistory(): array
    {
        return $this->macroHistory;
    }

    public function toArray(): array
    {
        return [
            'engine_id' => $this->engineId,
            'config' => $this->config,
            'macro_history_count' => count($this->macroHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Autonomous Macro Economy】\n";
        $text .= "Engine ID: {$this->engineId}\n";
        $text .= "Optimization Cycles: " . count($this->macroHistory) . "\n";
        $text .= "🌌 Purpose: 自动宏观经济引擎 - 平衡全球资本、贸易、资源与供需\n";

        return $text;
    }
}
