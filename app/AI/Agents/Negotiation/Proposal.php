<?php

namespace App\AI\Agents\Negotiation;

use Carbon\Carbon;

class Proposal
{
    public const TYPE_RESTOCK = 'restock';
    public const TYPE_PURCHASE = 'purchase';
    public const TYPE_HOLD = 'hold';
    public const TYPE_REDUCE = 'reduce';
    public const TYPE_INCREASE = 'increase';
    public const TYPE_APPROVE = 'approve';
    public const TYPE_REJECT = 'reject';
    public const TYPE_MODIFY = 'modify';

    protected string $proposalId;
    protected string $agentId;
    protected string $type;
    protected array $payload;
    protected float $confidence;
    protected float $riskScore;
    protected float $priority;
    protected array $arguments;
    protected ?string $parentProposalId = null;
    protected Carbon $createdAt;

    public function __construct(
        string $agentId,
        string $type,
        array $payload = [],
        float $confidence = 0.8,
        float $riskScore = 0.5,
        float $priority = 0.5,
        array $arguments = []
    ) {
        $this->proposalId = uniqid('prop_', true);
        $this->agentId = $agentId;
        $this->type = $type;
        $this->payload = $payload;
        $this->confidence = $confidence;
        $this->riskScore = $riskScore;
        $this->priority = $priority;
        $this->arguments = $arguments;
        $this->createdAt = Carbon::now();
    }

    public static function make(
        string $agentId,
        string $type,
        array $payload = [],
        float $confidence = 0.8,
        float $riskScore = 0.5,
        float $priority = 0.5,
        array $arguments = []
    ): self {
        return new self($agentId, $type, $payload, $confidence, $riskScore, $priority, $arguments);
    }

    public function getProposalId(): string
    {
        return $this->proposalId;
    }

    public function getAgentId(): string
    {
        return $this->agentId;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function isType(string $type): bool
    {
        return $this->type === $type;
    }

    public function getPayload(): array
    {
        return $this->payload;
    }

    public function get(string $key, $default = null)
    {
        return $this->payload[$key] ?? $default;
    }

    public function has(string $key): bool
    {
        return isset($this->payload[$key]);
    }

    public function getConfidence(): float
    {
        return $this->confidence;
    }

    public function setConfidence(float $confidence): self
    {
        $this->confidence = min(1.0, max(0.0, $confidence));
        return $this;
    }

    public function getRiskScore(): float
    {
        return $this->riskScore;
    }

    public function setRiskScore(float $riskScore): self
    {
        $this->riskScore = min(1.0, max(0.0, $riskScore));
        return $this;
    }

    public function getPriority(): float
    {
        return $this->priority;
    }

    public function setPriority(float $priority): self
    {
        $this->priority = min(1.0, max(0.0, $priority));
        return $this;
    }

    public function getArguments(): array
    {
        return $this->arguments;
    }

    public function addArgument(string $argument): self
    {
        $this->arguments[] = $argument;
        return $this;
    }

    public function getParentProposalId(): ?string
    {
        return $this->parentProposalId;
    }

    public function setParentProposalId(string $parentProposalId): self
    {
        $this->parentProposalId = $parentProposalId;
        return $this;
    }

    public function hasParent(): bool
    {
        return $this->parentProposalId !== null;
    }

    public function getCreatedAt(): Carbon
    {
        return $this->createdAt;
    }

    public function getScore(): float
    {
        return ($this->confidence * $this->priority) - $this->riskScore;
    }

    public function toArray(): array
    {
        return [
            'proposal_id' => $this->proposalId,
            'agent_id' => $this->agentId,
            'type' => $this->type,
            'payload' => $this->payload,
            'confidence' => $this->confidence,
            'risk_score' => $this->riskScore,
            'priority' => $this->priority,
            'arguments' => $this->arguments,
            'parent_proposal_id' => $this->parentProposalId,
            'score' => $this->getScore(),
            'created_at' => $this->createdAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $typeLabel = $this->getTypeLabel();
        $quantity = $this->get('quantity');
        $reason = $this->get('reason', 'No reason');

        $text = "【提案】{$this->proposalId}\n";
        $text .= "Agent: {$this->agentId}\n";
        $text .= "类型: {$typeLabel}\n";
        if ($quantity !== null) {
            $text .= "数量: {$quantity}\n";
        }
        $text .= "置信度: " . round($this->confidence * 100, 1) . "%\n";
        $text .= "风险: " . round($this->riskScore * 100, 1) . "%\n";
        $text .= "优先级: " . round($this->priority * 100, 1) . "%\n";
        $text .= "分数: " . round($this->getScore(), 4) . "\n";
        $text .= "原因: {$reason}\n";

        if (!empty($this->arguments)) {
            $text .= "论据:\n";
            foreach ($this->arguments as $arg) {
                $text .= "  - {$arg}\n";
            }
        }

        return $text;
    }

    protected function getTypeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_RESTOCK => '补货',
            self::TYPE_PURCHASE => '采购',
            self::TYPE_HOLD => '保持',
            self::TYPE_REDUCE => '减少',
            self::TYPE_INCREASE => '增加',
            self::TYPE_APPROVE => '批准',
            self::TYPE_REJECT => '拒绝',
            self::TYPE_MODIFY => '修改',
            default => $this->type,
        };
    }
}
