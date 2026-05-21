<?php

namespace App\AI\Production\Core;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class LiveDecisionEngine
{
    protected string $engineId;
    protected array $config;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const ACTION_HOLD = 'hold';
    public const ACTION_RESTOCK = 'restock';
    public const ACTION_OPTIMIZE_MARGIN = 'optimize_margin';
    public const ACTION_PROMOTE = 'promote';

    public function __construct(array $config = [])
    {
        $this->engineId = uniqid('live_decision_', true);
        $this->config = array_merge([
            'min_cash_threshold' => 1000,
            'min_inventory_threshold' => 50,
            'max_restock_budget_ratio' => 0.2,
            'default_restock_amount' => 500,
            'risk_tolerance' => 'conservative',
        ], $config);
        $this->createdAt = Carbon::now();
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

    public function decide(array $data): array
    {
        Log::info("[LiveDecisionEngine] Making live production decision", [
            'engine_id' => $this->engineId,
            'data_summary' => $this->summarizeData($data),
        ]);

        $decision = [
            'decision_id' => uniqid('live_decision_', true),
            'made_at' => Carbon::now()->toDateTimeString(),
            'action' => self::ACTION_HOLD,
            'confidence' => 0.5,
            'parameters' => [],
            'reasoning' => [],
        ];

        $cash = $data['cash_balance'] ?? 0;
        $inventory = $data['avg_stock_level'] ?? 100;
        $profitMargin = $data['profit_margin'] ?? 0.15;
        $salesVelocity = $data['sales_velocity'] ?? 1.0;

        if ($cash < $this->config['min_cash_threshold']) {
            $decision['action'] = self::ACTION_HOLD;
            $decision['confidence'] = 0.95;
            $decision['reasoning'][] = "Cash balance (¥{$cash}) below minimum threshold (¥{$this->config['min_cash_threshold']})";
            $decision['reasoning'][] = "Conservative strategy - holding position to preserve capital";
        } elseif ($inventory < $this->config['min_inventory_threshold']) {
            $decision['action'] = self::ACTION_RESTOCK;
            $decision['confidence'] = 0.9;
            $restockBudget = min(
                $this->config['default_restock_amount'],
                $cash * $this->config['max_restock_budget_ratio']
            );
            $decision['parameters'] = [
                'budget' => $restockBudget,
                'priority' => 'high',
                'reason' => 'low_inventory',
            ];
            $decision['reasoning'][] = "Inventory level ({$inventory}) below minimum threshold ({$this->config['min_inventory_threshold']})";
            $decision['reasoning'][] = "Restocking with budget: ¥{$restockBudget}";
        } elseif ($profitMargin < 0.12) {
            $decision['action'] = self::ACTION_OPTIMIZE_MARGIN;
            $decision['confidence'] = 0.75;
            $decision['parameters'] = [
                'target_margin' => 0.15,
                'strategy' => 'cost_reduction',
            ];
            $decision['reasoning'][] = "Profit margin (" . ($profitMargin * 100) . "%) below target";
            $decision['reasoning'][] = "Optimizing margin through cost reduction";
        } elseif ($salesVelocity > 1.3) {
            $decision['action'] = self::ACTION_RESTOCK;
            $decision['confidence'] = 0.7;
            $restockBudget = min(
                $this->config['default_restock_amount'] * 1.5,
                $cash * $this->config['max_restock_budget_ratio']
            );
            $decision['parameters'] = [
                'budget' => $restockBudget,
                'priority' => 'medium',
                'reason' => 'high_demand',
            ];
            $decision['reasoning'][] = "High sales velocity ({$salesVelocity}x) detected";
            $decision['reasoning'][] = "Proactive restocking to meet demand";
        } else {
            $decision['reasoning'][] = "All metrics within normal ranges";
            $decision['reasoning'][] = "Conservative strategy - holding position";
        }

        $this->updatedAt = Carbon::now();

        Log::info("[LiveDecisionEngine] Live decision made", [
            'action' => $decision['action'],
            'confidence' => $decision['confidence'],
        ]);

        return $decision;
    }

    protected function summarizeData(array $data): array
    {
        return [
            'cash' => $data['cash_balance'] ?? 0,
            'inventory' => $data['avg_stock_level'] ?? 0,
            'margin' => ($data['profit_margin'] ?? 0) * 100,
            'velocity' => $data['sales_velocity'] ?? 1,
        ];
    }

    public function toArray(): array
    {
        return [
            'engine_id' => $this->engineId,
            'config' => $this->config,
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        return "【Live Decision Engine】\n" .
               "Engine ID: {$this->engineId}\n" .
               "Risk Tolerance: {$this->config['risk_tolerance']}\n" .
               "Min Cash Threshold: ¥{$this->config['min_cash_threshold']}\n" .
               "Min Inventory Threshold: {$this->config['min_inventory_threshold']}\n";
    }
}
