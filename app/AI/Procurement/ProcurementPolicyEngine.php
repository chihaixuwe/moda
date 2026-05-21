<?php

namespace App\AI\Procurement;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ProcurementPolicyEngine
{
    public const MODE_CONSERVATIVE = 'conservative';
    public const MODE_BALANCED = 'balanced';
    public const MODE_AGGRESSIVE = 'aggressive';
    public const MODE_CASHFLOW_FIRST = 'cashflow_first';

    protected string $mode;
    protected array $policyConfig;
    protected array $metadata;

    public function __construct(string $mode = self::MODE_BALANCED)
    {
        $this->mode = $mode;
        $this->policyConfig = $this->getDefaultPolicyConfig($mode);
        $this->metadata = [];
    }

    public static function make(string $mode = self::MODE_BALANCED): self
    {
        return new self($mode);
    }

    public function getMode(): string
    {
        return $this->mode;
    }

    public function setMode(string $mode): self
    {
        $this->mode = $mode;
        $this->policyConfig = $this->getDefaultPolicyConfig($mode);
        return $this;
    }

    public function getPolicyConfig(): array
    {
        return $this->policyConfig;
    }

    public function setPolicyConfig(array $config): self
    {
        $this->policyConfig = array_merge($this->policyConfig, $config);
        return $this;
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

    protected function getDefaultPolicyConfig(string $mode): array
    {
        return match ($mode) {
            self::MODE_CONSERVATIVE => [
                'name' => '保守策略',
                'description' => '少买，防风险',
                'safety_stock_multiplier' => 1.5,
                'reorder_point_multiplier' => 1.3,
                'target_stock_days' => 60,
                'max_order_quantity' => 500,
                'risk_tolerance' => 0.3,
                'cashflow_priority' => 0.7,
            ],
            self::MODE_BALANCED => [
                'name' => '平衡策略',
                'description' => '平衡库存',
                'safety_stock_multiplier' => 1.0,
                'reorder_point_multiplier' => 1.0,
                'target_stock_days' => 45,
                'max_order_quantity' => 1000,
                'risk_tolerance' => 0.5,
                'cashflow_priority' => 0.5,
            ],
            self::MODE_AGGRESSIVE => [
                'name' => '激进策略',
                'description' => '快速扩张',
                'safety_stock_multiplier' => 0.7,
                'reorder_point_multiplier' => 0.8,
                'target_stock_days' => 90,
                'max_order_quantity' => 2000,
                'risk_tolerance' => 0.8,
                'cashflow_priority' => 0.3,
            ],
            self::MODE_CASHFLOW_FIRST => [
                'name' => '现金流优先策略',
                'description' => '优先现金流',
                'safety_stock_multiplier' => 0.5,
                'reorder_point_multiplier' => 0.6,
                'target_stock_days' => 30,
                'max_order_quantity' => 300,
                'risk_tolerance' => 0.2,
                'cashflow_priority' => 0.9,
            ],
            default => $this->getDefaultPolicyConfig(self::MODE_BALANCED),
        };
    }

    public function applyPolicy(array $decision): array
    {
        Log::info("[ProcurementPolicyEngine] Applying policy", [
            'mode' => $this->mode,
            'decision_id' => $decision['decision_id'] ?? 'unknown',
        ]);

        $decision = $this->adjustSafetyStock($decision);
        $decision = $this->adjustReorderPoint($decision);
        $decision = $this->adjustQuantity($decision);
        $decision = $this->applyRiskTolerance($decision);
        $decision['policy_applied'] = $this->mode;
        $decision['policy_config'] = $this->policyConfig;

        return $decision;
    }

    protected function adjustSafetyStock(array $decision): array
    {
        $multiplier = $this->policyConfig['safety_stock_multiplier'] ?? 1.0;

        if (isset($decision['safety_stock'])) {
            $decision['safety_stock'] = round($decision['safety_stock'] * $multiplier);
        }

        return $decision;
    }

    protected function adjustReorderPoint(array $decision): array
    {
        $multiplier = $this->policyConfig['reorder_point_multiplier'] ?? 1.0;

        if (isset($decision['reorder_point'])) {
            $decision['reorder_point'] = round($decision['reorder_point'] * $multiplier);
        }

        return $decision;
    }

    protected function adjustQuantity(array $decision): array
    {
        $maxQuantity = $this->policyConfig['max_order_quantity'] ?? 1000;

        if (isset($decision['quantity_to_order'])) {
            $decision['quantity_to_order'] = min(
                $decision['quantity_to_order'],
                $maxQuantity
            );
        }

        if (isset($decision['target_quantity'])) {
            $decision['target_quantity'] = min(
                $decision['target_quantity'],
                $maxQuantity * 2
            );
        }

        return $decision;
    }

    protected function applyRiskTolerance(array $decision): array
    {
        $riskTolerance = $this->policyConfig['risk_tolerance'] ?? 0.5;
        $stockoutRisk = $decision['stockout_risk'] ?? 0;

        if ($stockoutRisk > $riskTolerance && $this->mode !== self::MODE_AGGRESSIVE) {
            $decision['urgency'] = 'HIGH';
            $decision['quantity_to_order'] = ($decision['quantity_to_order'] ?? 0) * 1.2;
        }

        return $decision;
    }

    public function shouldOrder(array $decision): bool
    {
        $urgency = $decision['urgency'] ?? 'LOW';
        $cashflowPriority = $this->policyConfig['cashflow_priority'] ?? 0.5;

        if ($this->mode === self::MODE_CASHFLOW_FIRST && $urgency === 'LOW') {
            return false;
        }

        if ($this->mode === self::MODE_CONSERVATIVE && $urgency === 'LOW') {
            return false;
        }

        return true;
    }

    public function toArray(): array
    {
        return [
            'mode' => $this->mode,
            'policy_config' => $this->policyConfig,
            'metadata' => $this->metadata,
        ];
    }

    public function toText(): string
    {
        $text = "【Procurement Policy Engine】\n";
        $text .= "模式: {$this->mode}\n";
        $text .= "策略名称: {$this->policyConfig['name']}\n";
        $text .= "策略描述: {$this->policyConfig['description']}\n";

        $text .= "\n策略参数:\n";
        $text .= "  安全库存乘数: {$this->policyConfig['safety_stock_multiplier']}\n";
        $text .= "  补货点乘数: {$this->policyConfig['reorder_point_multiplier']}\n";
        $text .= "  目标库存天数: {$this->policyConfig['target_stock_days']}天\n";
        $text .= "  最大采购数量: {$this->policyConfig['max_order_quantity']}\n";
        $text .= "  风险承受度: " . ($this->policyConfig['risk_tolerance'] * 100) . "%\n";
        $text .= "  现金流优先级: " . ($this->policyConfig['cashflow_priority'] * 100) . "%\n";

        return $text;
    }
}
