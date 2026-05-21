<?php

namespace App\AI\BusinessOS\Intelligence;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class BusinessDecisionEngine
{
    protected string $engineId;
    protected array $config;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const ACTION_HOLD = 'hold';
    public const ACTION_BUY_INVENTORY = 'buy_inventory';
    public const ACTION_SCALE_SUPPLY = 'scale_supply';
    public const ACTION_REDUCE_COST = 'reduce_cost';
    public const ACTION_INCREASE_PRICE = 'increase_price';
    public const ACTION_PROMOTE = 'promote';

    public function __construct(array $config = [])
    {
        $this->engineId = uniqid('business_decision_', true);
        $this->config = array_merge([
            'min_stock_level' => 100,
            'target_profit_margin' => 0.15,
            'high_sales_velocity_threshold' => 1.2,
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
        Log::info("[BusinessDecisionEngine] Making business decision", [
            'engine_id' => $this->engineId,
        ]);

        $decision = [
            'decision_id' => uniqid('decision_', true),
            'made_at' => Carbon::now()->toDateTimeString(),
            'action' => self::ACTION_HOLD,
            'confidence' => 0.5,
            'reasoning' => [],
        ];

        $marketData = $data['market'] ?? [];
        $inventoryData = $data['inventory'] ?? [];
        $financialData = $data['financial'] ?? [];

        $stockLevels = $inventoryData['stock_levels'] ?? [];
        $avgStockLevel = !empty($stockLevels) ? array_sum($stockLevels) / count($stockLevels) : 0;
        $outOfStockCount = count($inventoryData['out_of_stock_items'] ?? []);
        $salesVelocity = $marketData['sales_velocity'] ?? 1.0;
        $profitMargin = $financialData['profit_margin'] ?? 0.15;

        if ($outOfStockCount > 0 || $avgStockLevel < $this->config['min_stock_level']) {
            $decision['action'] = self::ACTION_BUY_INVENTORY;
            $decision['confidence'] = 0.9;
            $decision['reasoning'][] = "Stock level too low (avg: {$avgStockLevel}, target: {$this->config['min_stock_level']})";
            $decision['reasoning'][] = "Out of stock items: {$outOfStockCount}";
            $decision['parameters'] = [
                'amount' => 500,
                'priority' => 'high',
            ];
        } elseif ($salesVelocity > $this->config['high_sales_velocity_threshold']) {
            $decision['action'] = self::ACTION_SCALE_SUPPLY;
            $decision['confidence'] = 0.75;
            $decision['reasoning'][] = "High sales velocity: {$salesVelocity}x";
            $decision['parameters'] = [
                'scale_factor' => 1.2,
            ];
        } elseif ($profitMargin < $this->config['target_profit_margin'] * 0.8) {
            $decision['action'] = self::ACTION_REDUCE_COST;
            $decision['confidence'] = 0.7;
            $decision['reasoning'][] = "Low profit margin: " . ($profitMargin * 100) . "%";
            $decision['parameters'] = [
                'cost_reduction_target' => 0.1,
            ];
        } elseif ($salesVelocity < 0.8) {
            $decision['action'] = self::ACTION_PROMOTE;
            $decision['confidence'] = 0.65;
            $decision['reasoning'][] = "Low sales velocity: {$salesVelocity}x";
            $decision['parameters'] = [
                'discount_rate' => 0.1,
            ];
        } else {
            $decision['reasoning'][] = "All metrics within normal range";
        }

        $this->updatedAt = Carbon::now();

        Log::info("[BusinessDecisionEngine] Decision made", [
            'action' => $decision['action'],
            'confidence' => $decision['confidence'],
        ]);

        return $decision;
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
        return "【Business Decision Engine】\n" .
               "Engine ID: {$this->engineId}\n" .
               "Min Stock Level: {$this->config['min_stock_level']}\n" .
               "Target Profit Margin: " . ($this->config['target_profit_margin'] * 100) . "%\n";
    }
}
