<?php

namespace App\AI\Agents\Negotiation;

class NegotiationStrategy
{
    public const STRATEGY_CONSERVATIVE = 'conservative';
    public const STRATEGY_BALANCED = 'balanced';
    public const STRATEGY_AGGRESSIVE = 'aggressive';

    protected string $strategy;
    protected array $agentWeights;
    protected array $riskThresholds;

    public function __construct(string $strategy = self::STRATEGY_BALANCED)
    {
        $this->strategy = $strategy;
        $this->agentWeights = $this->getDefaultWeights();
        $this->riskThresholds = $this->getDefaultRiskThresholds();
    }

    public static function conservative(): self
    {
        return new self(self::STRATEGY_CONSERVATIVE);
    }

    public static function balanced(): self
    {
        return new self(self::STRATEGY_BALANCED);
    }

    public static function aggressive(): self
    {
        return new self(self::STRATEGY_AGGRESSIVE);
    }

    public function getStrategy(): string
    {
        return $this->strategy;
    }

    public function isConservative(): bool
    {
        return $this->strategy === self::STRATEGY_CONSERVATIVE;
    }

    public function isBalanced(): bool
    {
        return $this->strategy === self::STRATEGY_BALANCED;
    }

    public function isAggressive(): bool
    {
        return $this->strategy === self::STRATEGY_AGGRESSIVE;
    }

    public function getAgentWeight(string $agentId): float
    {
        return $this->agentWeights[$agentId] ?? 0.1;
    }

    public function setAgentWeight(string $agentId, float $weight): self
    {
        $this->agentWeights[$agentId] = min(1.0, max(0.0, $weight));
        $this->normalizeWeights();
        return $this;
    }

    public function getAgentWeights(): array
    {
        return $this->agentWeights;
    }

    public function setAgentWeights(array $weights): self
    {
        $this->agentWeights = $weights;
        $this->normalizeWeights();
        return $this;
    }

    public function getRiskThreshold(string $agentId): float
    {
        return $this->riskThresholds[$agentId] ?? 0.5;
    }

    public function getRiskThresholds(): array
    {
        return $this->riskThresholds;
    }

    public function applyToProposal(Proposal $proposal): Proposal
    {
        $agentId = $proposal->getAgentId();
        $weight = $this->getAgentWeight($agentId);
        $riskThreshold = $this->getRiskThreshold($agentId);

        $adjustedConfidence = $proposal->getConfidence() * $weight;
        $adjustedPriority = $proposal->getPriority() * $weight;

        if ($this->isConservative()) {
            $adjustedConfidence *= 0.8;
            $adjustedPriority *= 0.9;
        } elseif ($this->isAggressive()) {
            $adjustedConfidence = min(1.0, $adjustedConfidence * 1.2);
            $adjustedPriority = min(1.0, $adjustedPriority * 1.15);
        }

        $cloned = clone $proposal;
        $cloned->setConfidence($adjustedConfidence);
        $cloned->setPriority($adjustedPriority);

        return $cloned;
    }

    public function applyToRounds(array $rounds): array
    {
        return array_map(function ($round) {
            if ($round instanceof NegotiationRound) {
                $cloned = NegotiationRound::make($round->getRoundNumber());
                foreach ($round->getProposals() as $proposal) {
                    $cloned->addProposal($this->applyToProposal($proposal));
                }
                return $cloned;
            }
            return $round;
        }, $rounds);
    }

    protected function getDefaultWeights(): array
    {
        return [
            'ceo-agent' => 0.25,
            'finance-agent' => 0.25,
            'inventory-agent' => 0.2,
            'purchase-agent' => 0.2,
            'sales-agent' => 0.15,
            'customer-agent' => 0.1,
        ];
    }

    protected function getDefaultRiskThresholds(): array
    {
        return [
            'ceo-agent' => 0.7,
            'finance-agent' => 0.3,
            'inventory-agent' => 0.6,
            'purchase-agent' => 0.5,
            'sales-agent' => 0.7,
            'customer-agent' => 0.8,
        ];
    }

    protected function normalizeWeights(): void
    {
        $total = array_sum($this->agentWeights);
        if ($total > 0) {
            foreach ($this->agentWeights as $key => $weight) {
                $this->agentWeights[$key] = $weight / $total;
            }
        }
    }

    public function getStrategyLabel(): string
    {
        return match ($this->strategy) {
            self::STRATEGY_CONSERVATIVE => '保守型（财务优先）',
            self::STRATEGY_BALANCED => '平衡型',
            self::STRATEGY_AGGRESSIVE => '激进型（增长优先）',
            default => $this->strategy,
        };
    }

    public function toArray(): array
    {
        return [
            'strategy' => $this->strategy,
            'strategy_label' => $this->getStrategyLabel(),
            'agent_weights' => $this->agentWeights,
            'risk_thresholds' => $this->riskThresholds,
        ];
    }

    public function toText(): string
    {
        $text = "【协商策略】\n";
        $text .= "策略: {$this->getStrategyLabel()}\n";
        $text .= "\nAgent 权重:\n";

        foreach ($this->agentWeights as $agent => $weight) {
            $text .= "  - {$agent}: " . round($weight * 100, 1) . "%\n";
        }

        $text .= "\n风险阈值:\n";
        foreach ($this->riskThresholds as $agent => $threshold) {
            $text .= "  - {$agent}: " . round($threshold * 100, 1) . "%\n";
        }

        return $text;
    }
}
