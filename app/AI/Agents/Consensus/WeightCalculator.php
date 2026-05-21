<?php

namespace App\AI\Agents\Consensus;

class WeightCalculator
{
    public const SCENARIO_NORMAL = 'normal';
    public const SCENARIO_CASHFLOW_RISK = 'cashflow_risk';
    public const SCENARIO_SALES_SPIKE = 'sales_spike';
    public const SCENARIO_INVENTORY_CRISIS = 'inventory_crisis';
    public const SCENARIO_CEO_URGENT = 'ceo_urgent';

    protected array $baseWeights;

    public function __construct(array $baseWeights = [])
    {
        $this->baseWeights = empty($baseWeights) ? $this->getDefaultWeights() : $baseWeights;
    }

    public static function make(array $baseWeights = []): self
    {
        return new self($baseWeights);
    }

    public function getBaseWeights(): array
    {
        return $this->baseWeights;
    }

    public function setBaseWeights(array $weights): self
    {
        $this->baseWeights = $weights;
        $this->normalizeWeights($this->baseWeights);
        return $this;
    }

    public function calculateForScenario(string $scenario): array
    {
        $weights = $this->baseWeights;

        switch ($scenario) {
            case self::SCENARIO_CASHFLOW_RISK:
                $weights = $this->applyCashflowRisk($weights);
                break;
            case self::SCENARIO_SALES_SPIKE:
                $weights = $this->applySalesSpike($weights);
                break;
            case self::SCENARIO_INVENTORY_CRISIS:
                $weights = $this->applyInventoryCrisis($weights);
                break;
            case self::SCENARIO_CEO_URGENT:
                $weights = $this->applyCEOUrgent($weights);
                break;
            case self::SCENARIO_NORMAL:
            default:
                // Keep base weights
                break;
        }

        $this->normalizeWeights($weights);
        return $weights;
    }

    protected function applyCashflowRisk(array $weights): array
    {
        if (isset($weights['finance-agent'])) {
            $weights['finance-agent'] = min(1.0, $weights['finance-agent'] * 1.5);
        }
        if (isset($weights['ceo-agent'])) {
            $weights['ceo-agent'] = min(1.0, $weights['ceo-agent'] * 1.2);
        }
        if (isset($weights['inventory-agent'])) {
            $weights['inventory-agent'] = $weights['inventory-agent'] * 0.8;
        }
        if (isset($weights['purchase-agent'])) {
            $weights['purchase-agent'] = $weights['purchase-agent'] * 0.8;
        }
        return $weights;
    }

    protected function applySalesSpike(array $weights): array
    {
        if (isset($weights['inventory-agent'])) {
            $weights['inventory-agent'] = min(1.0, $weights['inventory-agent'] * 1.5);
        }
        if (isset($weights['sales-agent'])) {
            $weights['sales-agent'] = min(1.0, $weights['sales-agent'] * 1.3);
        }
        if (isset($weights['purchase-agent'])) {
            $weights['purchase-agent'] = min(1.0, $weights['purchase-agent'] * 1.2);
        }
        return $weights;
    }

    protected function applyInventoryCrisis(array $weights): array
    {
        if (isset($weights['inventory-agent'])) {
            $weights['inventory-agent'] = min(1.0, $weights['inventory-agent'] * 2.0);
        }
        if (isset($weights['ceo-agent'])) {
            $weights['ceo-agent'] = min(1.0, $weights['ceo-agent'] * 1.3);
        }
        return $weights;
    }

    protected function applyCEOUrgent(array $weights): array
    {
        if (isset($weights['ceo-agent'])) {
            $weights['ceo-agent'] = min(1.0, $weights['ceo-agent'] * 2.5);
        }
        return $weights;
    }

    public function adjustWeight(string $agentId, float $multiplier): array
    {
        $weights = $this->baseWeights;
        if (isset($weights[$agentId])) {
            $weights[$agentId] = min(1.0, max(0.0, $weights[$agentId] * $multiplier));
        }
        $this->normalizeWeights($weights);
        return $weights;
    }

    public function setWeight(string $agentId, float $weight): array
    {
        $weights = $this->baseWeights;
        $weights[$agentId] = min(1.0, max(0.0, $weight));
        $this->normalizeWeights($weights);
        return $weights;
    }

    protected function normalizeWeights(array &$weights): void
    {
        $total = array_sum($weights);
        if ($total > 0) {
            foreach ($weights as $key => &$weight) {
                $weight = $weight / $total;
            }
        }
    }

    protected function getDefaultWeights(): array
    {
        return [
            'ceo-agent' => 0.35,
            'finance-agent' => 0.30,
            'inventory-agent' => 0.20,
            'purchase-agent' => 0.15,
        ];
    }

    public function toArray(): array
    {
        return [
            'base_weights' => $this->baseWeights,
            'scenarios' => [
                self::SCENARIO_NORMAL => $this->calculateForScenario(self::SCENARIO_NORMAL),
                self::SCENARIO_CASHFLOW_RISK => $this->calculateForScenario(self::SCENARIO_CASHFLOW_RISK),
                self::SCENARIO_SALES_SPIKE => $this->calculateForScenario(self::SCENARIO_SALES_SPIKE),
                self::SCENARIO_INVENTORY_CRISIS => $this->calculateForScenario(self::SCENARIO_INVENTORY_CRISIS),
                self::SCENARIO_CEO_URGENT => $this->calculateForScenario(self::SCENARIO_CEO_URGENT),
            ],
        ];
    }

    public function toText(): string
    {
        $text = "【权重计算器】\n";
        $text .= "\n基础权重:\n";
        foreach ($this->baseWeights as $agent => $weight) {
            $text .= "  - {$agent}: " . round($weight * 100, 1) . "%\n";
        }

        $text .= "\n---\n";
        $text .= "场景权重:\n";

        $scenarios = [
            self::SCENARIO_NORMAL => '正常',
            self::SCENARIO_CASHFLOW_RISK => '现金流风险（财务权重↑）',
            self::SCENARIO_SALES_SPIKE => '销售暴涨（库存/销售权重↑）',
            self::SCENARIO_INVENTORY_CRISIS => '库存危机（库存权重↑↑）',
            self::SCENARIO_CEO_URGENT => 'CEO 紧急（CEO 权重↑↑）',
        ];

        foreach ($scenarios as $scenario => $label) {
            $text .= "\n  [{$label}]\n";
            $weights = $this->calculateForScenario($scenario);
            foreach ($weights as $agent => $weight) {
                $text .= "    - {$agent}: " . round($weight * 100, 1) . "%\n";
            }
        }

        return $text;
    }
}
