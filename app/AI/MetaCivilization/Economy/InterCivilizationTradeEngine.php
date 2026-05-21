<?php

namespace App\AI\MetaCivilization\Economy;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class InterCivilizationTradeEngine
{
    protected string $engineId;
    protected array $tradeCorridors;
    protected array $tradeHistory;
    protected array $config;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->engineId = uniqid('inter_civilization_trade_', true);
        $this->config = array_merge([
            'default_trust' => 0.5,
            'max_trade_imbalance' => 0.25,
            'auto_settle' => true,
        ], $config);
        $this->tradeCorridors = [];
        $this->tradeHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function registerCorridor(string $sourceCivilization, string $targetCivilization, array $metadata = []): array
    {
        $corridorId = uniqid('corridor_', true);
        $corridor = array_merge([
            'corridor_id' => $corridorId,
            'source' => $sourceCivilization,
            'target' => $targetCivilization,
            'created_at' => Carbon::now()->toDateTimeString(),
            'trust' => $metadata['trust'] ?? $this->config['default_trust'],
        ], $metadata);

        $this->tradeCorridors[$corridorId] = $corridor;
        $this->updatedAt = Carbon::now();

        return $corridor;
    }

    public function evaluateTrade(array $proposal): array
    {
        $score = 0.0;
        $score += ($proposal['value'] ?? 0) * 0.4;
        $score += ($proposal['priority'] === 'strategic' ? 0.3 : 0.1);
        $score += ($proposal['trust'] ?? $this->config['default_trust']) * 0.3;
        $score = min(1.0, $score);

        return [
            'proposal' => $proposal,
            'score' => round($score, 2),
            'approved' => $score >= 0.5,
            'evaluated_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function settleTrade(array $proposal): array
    {
        $evaluation = $this->evaluateTrade($proposal);
        $settlement = [
            'settlement_id' => uniqid('settlement_', true),
            'proposal' => $proposal,
            'evaluation' => $evaluation,
            'settled_at' => Carbon::now()->toDateTimeString(),
        ];

        if ($evaluation['approved'] && $this->config['auto_settle']) {
            $settlement['status'] = 'settled';
        } else {
            $settlement['status'] = 'rejected';
            $settlement['reason'] = $evaluation['approved'] ? null : 'trade score below threshold';
        }

        $this->tradeHistory[] = $settlement;
        $this->updatedAt = Carbon::now();

        Log::info('[InterCivilizationTradeEngine] Trade settlement', $settlement);

        return $settlement;
    }

    public function getTradeHistory(): array
    {
        return $this->tradeHistory;
    }

    public function getCorridors(): array
    {
        return array_values($this->tradeCorridors);
    }

    public function toArray(): array
    {
        return [
            'engine_id' => $this->engineId,
            'config' => $this->config,
            'corridor_count' => count($this->tradeCorridors),
            'trade_history_count' => count($this->tradeHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Inter Civilization Trade Engine】\n";
        $text .= "Engine ID: {$this->engineId}\n";
        $text .= "Trade Corridors: " . count($this->tradeCorridors) . "\n";
        $text .= "Settlements: " . count($this->tradeHistory) . "\n";
        $text .= "🌐 Purpose: 跨文明贸易引擎 - 发现与结算全球资本与资源流动\n";

        return $text;
    }
}
