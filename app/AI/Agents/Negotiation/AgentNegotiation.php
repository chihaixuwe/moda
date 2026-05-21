<?php

namespace App\AI\Agents\Negotiation;

use App\AI\Agents\Collaboration\AgentConversation;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AgentNegotiation
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_CONVERGING = 'converging';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_DEADLOCK = 'deadlock';

    protected string $negotiationId;
    protected string $topic;
    protected array $participants;
    protected Collection $proposals;
    protected array $rounds;
    protected string $status;
    protected NegotiationStrategy $strategy;
    protected Carbon $startedAt;
    protected ?Carbon $endedAt = null;
    protected ?array $finalDecision = null;
    protected ?string $conversationId = null;

    public function __construct(
        string $topic,
        array $participants = [],
        ?NegotiationStrategy $strategy = null
    ) {
        $this->negotiationId = uniqid('neg_', true);
        $this->topic = $topic;
        $this->participants = $participants;
        $this->proposals = new Collection();
        $this->rounds = [];
        $this->status = self::STATUS_ACTIVE;
        $this->strategy = $strategy ?? NegotiationStrategy::balanced();
        $this->startedAt = Carbon::now();

        $this->startRound();
    }

    public static function make(
        string $topic,
        array $participants = [],
        ?NegotiationStrategy $strategy = null
    ): self {
        return new self($topic, $participants, $strategy);
    }

    public static function fromConversation(
        AgentConversation $conversation,
        ?NegotiationStrategy $strategy = null
    ): self {
        $negotiation = new self(
            $conversation->getTopic(),
            $conversation->getParticipants(),
            $strategy
        );
        $negotiation->setConversationId($conversation->getConversationId());

        foreach ($conversation->getMessages() as $msg) {
            if (isset($msg['payload']) && !empty($msg['payload'])) {
                $type = Proposal::TYPE_HOLD;
                if (isset($msg['payload']['action'])) {
                    $action = strtolower($msg['payload']['action']);
                    $type = match ($action) {
                        'restock' => Proposal::TYPE_RESTOCK,
                        'purchase' => Proposal::TYPE_PURCHASE,
                        'hold' => Proposal::TYPE_HOLD,
                        'reduce' => Proposal::TYPE_REDUCE,
                        'increase' => Proposal::TYPE_INCREASE,
                        'approve' => Proposal::TYPE_APPROVE,
                        'reject' => Proposal::TYPE_REJECT,
                        default => Proposal::TYPE_HOLD,
                    };
                }

                $proposal = Proposal::make(
                    $msg['from'] ?? 'unknown',
                    $type,
                    $msg['payload'] ?? [],
                    0.8,
                    0.5,
                    0.5,
                    [isset($msg['content']) ? $msg['content'] : '']
                );

                $negotiation->addProposal($proposal);
            }
        }

        return $negotiation;
    }

    public function getNegotiationId(): string
    {
        return $this->negotiationId;
    }

    public function getTopic(): string
    {
        return $this->topic;
    }

    public function setTopic(string $topic): self
    {
        $this->topic = $topic;
        return $this;
    }

    public function getParticipants(): array
    {
        return $this->participants;
    }

    public function addParticipant(string $agentId): self
    {
        if (!in_array($agentId, $this->participants, true)) {
            $this->participants[] = $agentId;
        }
        return $this;
    }

    public function hasParticipant(string $agentId): bool
    {
        return in_array($agentId, $this->participants, true);
    }

    public function getProposals(): Collection
    {
        return $this->proposals;
    }

    public function getRounds(): array
    {
        return $this->rounds;
    }

    public function getCurrentRound(): ?NegotiationRound
    {
        return end($this->rounds) ?: null;
    }

    public function getRoundCount(): int
    {
        return count($this->rounds);
    }

    public function startRound(): NegotiationRound
    {
        $round = NegotiationRound::make(count($this->rounds) + 1);
        $this->rounds[] = $round;
        return $round;
    }

    public function completeCurrentRound(?string $summary = null): self
    {
        $current = $this->getCurrentRound();
        if ($current) {
            $current->complete($summary);
        }
        return $this;
    }

    public function addProposal(Proposal $proposal): self
    {
        $proposal = $this->strategy->applyToProposal($proposal);

        $this->proposals->push($proposal);

        $current = $this->getCurrentRound();
        if ($current) {
            $current->addProposal($proposal);
        }

        if (!in_array($proposal->getAgentId(), $this->participants, true)) {
            $this->addParticipant($proposal->getAgentId());
        }

        $this->evaluateStatus();

        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isConverging(): bool
    {
        return $this->status === self::STATUS_CONVERGING;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isDeadlocked(): bool
    {
        return $this->status === self::STATUS_DEADLOCK;
    }

    public function getStrategy(): NegotiationStrategy
    {
        return $this->strategy;
    }

    public function setStrategy(NegotiationStrategy $strategy): self
    {
        $this->strategy = $strategy;
        return $this;
    }

    public function getConversationId(): ?string
    {
        return $this->conversationId;
    }

    public function setConversationId(string $conversationId): self
    {
        $this->conversationId = $conversationId;
        return $this;
    }

    public function hasConversationId(): bool
    {
        return $this->conversationId !== null;
    }

    public function getStartedAt(): Carbon
    {
        return $this->startedAt;
    }

    public function getEndedAt(): ?Carbon
    {
        return $this->endedAt;
    }

    public function getFinalDecision(): ?array
    {
        return $this->finalDecision;
    }

    public function computeBalance(): array
    {
        if ($this->proposals->isEmpty()) {
            return [];
        }

        $weightedQuantities = [];
        $totalWeight = 0;

        foreach ($this->proposals as $proposal) {
            $agentId = $proposal->getAgentId();
            $weight = $this->strategy->getAgentWeight($agentId);
            $quantity = $proposal->get('quantity', 0);

            if ($quantity > 0) {
                $weightedQuantities[] = $quantity * $weight;
                $totalWeight += $weight;
            }
        }

        if ($totalWeight > 0) {
            $finalQuantity = array_sum($weightedQuantities) / $totalWeight;
        } else {
            $finalQuantity = 0;
        }

        $topProposal = $this->getTopProposal();

        return [
            'final_quantity' => round($finalQuantity),
            'weighted_average' => $finalQuantity,
            'total_weight' => $totalWeight,
            'top_proposal' => $topProposal ? $topProposal->toArray() : null,
            'proposal_count' => $this->proposals->count(),
            'round_count' => $this->getRoundCount(),
        ];
    }

    public function evaluateConflict(): array
    {
        if ($this->proposals->count() < 2) {
            return [
                'has_conflict' => false,
                'type' => null,
            ];
        }

        $quantities = [];
        foreach ($this->proposals as $proposal) {
            $qty = $proposal->get('quantity');
            if ($qty !== null) {
                $quantities[] = $qty;
            }
        }

        if (count($quantities) < 2) {
            return [
                'has_conflict' => false,
                'type' => null,
            ];
        }

        $minQty = min($quantities);
        $maxQty = max($quantities);
        $diff = $maxQty - $minQty;
        $avgQty = array_sum($quantities) / count($quantities);

        $conflictType = null;
        if ($diff > $avgQty * 0.5) {
            $conflictType = 'quantity_disagreement';
        } elseif ($diff > $avgQty * 0.2) {
            $conflictType = 'moderate_quantity_disagreement';
        }

        return [
            'has_conflict' => $conflictType !== null,
            'type' => $conflictType,
            'min_quantity' => $minQty,
            'max_quantity' => $maxQty,
            'difference' => $diff,
            'difference_percent' => $avgQty > 0 ? round(($diff / $avgQty) * 100, 1) : 0,
        ];
    }

    public function getTopProposal(): ?Proposal
    {
        return $this->proposals->sortByDesc(fn($p) => $p->getScore())->first();
    }

    public function getProposalsByAgent(string $agentId): Collection
    {
        return $this->proposals->filter(fn($p) => $p->getAgentId() === $agentId)->values();
    }

    public function complete(?array $finalDecision = null): self
    {
        if ($finalDecision === null) {
            $finalDecision = $this->computeBalance();
        }

        $this->finalDecision = $finalDecision;
        $this->status = self::STATUS_COMPLETED;
        $this->endedAt = Carbon::now();
        $this->completeCurrentRound('Negotiation completed');

        return $this;
    }

    public function declareDeadlock(string $reason = 'Deadlock'): self
    {
        $this->status = self::STATUS_DEADLOCK;
        $this->endedAt = Carbon::now();
        $this->finalDecision = [
            'status' => 'deadlock',
            'reason' => $reason,
        ];
        $this->completeCurrentRound("Deadlock declared: {$reason}");

        return $this;
    }

    protected function evaluateStatus(): void
    {
        if ($this->isCompleted() || $this->isDeadlocked()) {
            return;
        }

        $conflict = $this->evaluateConflict();
        $roundCount = $this->getRoundCount();

        if ($roundCount >= 10) {
            $this->status = self::STATUS_DEADLOCK;
        } elseif ($conflict['has_conflict']) {
            if ($conflict['difference_percent'] < 30) {
                $this->status = self::STATUS_CONVERGING;
            } else {
                $this->status = self::STATUS_ACTIVE;
            }
        } else {
            $this->status = self::STATUS_CONVERGING;
        }
    }

    public function getDuration(): string
    {
        $end = $this->endedAt ?? Carbon::now();
        return $this->startedAt->diffForHumans($end);
    }

    public function toArray(): array
    {
        return [
            'negotiation_id' => $this->negotiationId,
            'topic' => $this->topic,
            'participants' => $this->participants,
            'proposal_count' => $this->proposals->count(),
            'round_count' => $this->getRoundCount(),
            'status' => $this->status,
            'strategy' => $this->strategy->toArray(),
            'started_at' => $this->startedAt->toDateTimeString(),
            'ended_at' => $this->endedAt?->toDateTimeString(),
            'final_decision' => $this->finalDecision,
            'conversation_id' => $this->conversationId,
            'duration' => $this->getDuration(),
            'conflict' => $this->evaluateConflict(),
            'balance' => $this->computeBalance(),
            'top_proposal' => $this->getTopProposal()?->toArray(),
            'proposals' => $this->proposals->map(fn($p) => $p->toArray())->toArray(),
            'rounds' => array_map(fn($r) => $r->toArray(), $this->rounds),
        ];
    }

    public function toText(): string
    {
        $text = "【Agent 协商】{$this->topic}\n";
        $text .= "协商 ID: {$this->negotiationId}\n";
        $text .= "参与者: " . implode(', ', $this->participants) . "\n";
        $text .= "状态: " . $this->getStatusLabel() . "\n";
        $text .= "策略: {$this->strategy->getStrategyLabel()}\n";
        $text .= "提案数: {$this->proposals->count()}\n";
        $text .= "轮次数: {$this->getRoundCount()}\n";
        $text .= "开始时间: {$this->startedAt->toDateTimeString()}\n";
        if ($this->endedAt) {
            $text .= "结束时间: {$this->endedAt->toDateTimeString()}\n";
        }
        $text .= "时长: {$this->getDuration()}\n";

        $conflict = $this->evaluateConflict();
        if ($conflict['has_conflict']) {
            $text .= "\n---\n";
            $text .= "【冲突检测】\n";
            $text .= "有冲突: 是\n";
            $text .= "类型: {$conflict['type']}\n";
            $text .= "最小: {$conflict['min_quantity']}\n";
            $text .= "最大: {$conflict['max_quantity']}\n";
            $text .= "差异: {$conflict['difference']} ({$conflict['difference_percent']}%)\n";
        }

        $balance = $this->computeBalance();
        if (!empty($balance)) {
            $text .= "\n---\n";
            $text .= "【加权平衡】\n";
            $text .= "最终数量: {$balance['final_quantity']}\n";
            $text .= "加权平均: " . round($balance['weighted_average'], 2) . "\n";
        }

        $top = $this->getTopProposal();
        if ($top) {
            $text .= "\n---\n";
            $text .= "【最高分数提案】\n";
            $text .= $top->toText();
        }

        if ($this->finalDecision) {
            $text .= "\n---\n";
            $text .= "【最终决策】\n";
            if (isset($this->finalDecision['final_quantity'])) {
                $text .= "最终数量: {$this->finalDecision['final_quantity']}\n";
            }
            if (isset($this->finalDecision['status'])) {
                $text .= "状态: {$this->finalDecision['status']}\n";
            }
            if (isset($this->finalDecision['reason'])) {
                $text .= "原因: {$this->finalDecision['reason']}\n";
            }
        }

        foreach ($this->rounds as $round) {
            $text .= "\n---\n";
            $text .= $round->toText();
        }

        return $text;
    }

    protected function getStatusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_ACTIVE => '进行中',
            self::STATUS_CONVERGING => '收敛中',
            self::STATUS_COMPLETED => '已完成',
            self::STATUS_DEADLOCK => '死锁',
            default => $this->status,
        };
    }
}
