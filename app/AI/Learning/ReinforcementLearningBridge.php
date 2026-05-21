<?php

namespace App\AI\Learning;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ReinforcementLearningBridge
{
    protected string $agentId;
    protected array $config;
    protected array $qTable;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(string $agentId, array $config = [])
    {
        $this->agentId = $agentId;
        $this->config = array_merge(config('ai_constraints.reinforcement_learning', []), [
            'epsilon' => 0.15,
            'alpha' => 0.20,
            'gamma' => 0.90,
            'min_epsilon' => 0.05,
            'max_epsilon' => 0.4,
            'decay_rate' => 0.995,
        ], $config);
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
        $this->loadQTable();
    }

    public static function make(string $agentId, array $config = []): self
    {
        return new self($agentId, $config);
    }

    protected function cacheKey(): string
    {
        return "reinforcement_learning_qtable_{$this->agentId}";
    }

    protected function loadQTable(): void
    {
        $this->qTable = Cache::get($this->cacheKey(), []);
    }

    protected function saveQTable(): void
    {
        Cache::forever($this->cacheKey(), $this->qTable);
        $this->updatedAt = Carbon::now();
    }

    public function selectAction(array $state, array $actions): string
    {
        $stateKey = $this->stateKey($state);

        if (!isset($this->qTable[$stateKey])) {
            $this->qTable[$stateKey] = array_fill_keys($actions, 0.0);
            $this->saveQTable();
        }

        if (mt_rand() / mt_getrandmax() < $this->epsilon()) {
            $action = $actions[array_rand($actions)];
            Log::info('[ReinforcementLearningBridge] Exploring action', [
                'agent_id' => $this->agentId,
                'state' => $stateKey,
                'action' => $action,
            ]);
            return $action;
        }

        $values = $this->qTable[$stateKey];
        arsort($values);
        return array_key_first($values);
    }

    public function update(array $state, string $action, float $reward, array $nextState): void
    {
        $stateKey = $this->stateKey($state);
        $nextKey = $this->stateKey($nextState);

        if (!isset($this->qTable[$stateKey])) {
            $this->qTable[$stateKey] = [];
        }
        if (!isset($this->qTable[$nextKey])) {
            $this->qTable[$nextKey] = [];
        }

        $currentValue = $this->qTable[$stateKey][$action] ?? 0.0;
        $nextMax = !empty($this->qTable[$nextKey]) ? max($this->qTable[$nextKey]) : 0.0;

        $newValue = $currentValue + $this->alpha() * ($reward + $this->gamma() * $nextMax - $currentValue);
        $this->qTable[$stateKey][$action] = $newValue;
        $this->decayEpsilon();
        $this->saveQTable();

        Log::info('[ReinforcementLearningBridge] Q-table updated', [
            'agent_id' => $this->agentId,
            'state' => $stateKey,
            'action' => $action,
            'reward' => $reward,
            'new_value' => $newValue,
        ]);
    }

    public function calculateReward(array $businessMetrics): float
    {
        $turnover = $businessMetrics['capital_turnover_rate'] ?? 0.0;
        $margin = $businessMetrics['profit_margin'] ?? 0.0;
        $risk = $businessMetrics['supply_chain_risk'] ?? 0.0;
        $cashSafety = $businessMetrics['cash_reserve_level'] ?? 0.0;

        $reward = ($turnover * 0.4) + ($margin * 0.3) - ($risk * 0.3);
        $reward += min(0.1, max(-0.1, ($cashSafety - 0.2)));

        return round(max(-1.0, min(1.0, $reward)), 4);
    }

    protected function stateKey(array $state): string
    {
        ksort($state);
        return md5(json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    protected function epsilon(): float
    {
        return max($this->config['min_epsilon'], min($this->config['max_epsilon'], $this->config['epsilon']));
    }

    protected function alpha(): float
    {
        return $this->config['alpha'];
    }

    protected function gamma(): float
    {
        return $this->config['gamma'];
    }

    protected function decayEpsilon(): void
    {
        $this->config['epsilon'] = max($this->config['min_epsilon'], $this->config['epsilon'] * $this->config['decay_rate']);
    }

    public function getQTable(): array
    {
        return $this->qTable;
    }

    public function getState(): array
    {
        return [
            'agent_id' => $this->agentId,
            'config' => $this->config,
            'q_table_size' => count($this->qTable),
            'last_updated' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        return "【Reinforcement Learning Bridge】\n" .
            "Agent ID: {$this->agentId}\n" .
            "Q-Table States: " . count($this->qTable) . "\n" .
            "Epsilon: " . number_format($this->epsilon(), 4) . "\n" .
            "Learning Rate: " . number_format($this->alpha(), 4) . "\n" .
            "Discount Factor: " . number_format($this->gamma(), 4) . "\n";
    }
}
