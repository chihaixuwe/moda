<?php

namespace App\AI\Agents\Consensus;

use Carbon\Carbon;

class ConsensusResult
{
    public const STATUS_CONSENSUS = 'consensus';
    public const STATUS_NEEDS_REVIEW = 'needs_review';
    public const STATUS_DEADLOCK = 'deadlock';

    protected string $consensusId;
    protected string $topic;
    protected string $status;
    protected ?array $finalDecision = null;
    protected float $confidence;
    protected ?string $winningAgent = null;
    protected ?array $winningProposal = null;
    protected array $allScores;
    protected bool $hasConflict;
    protected ?string $resolutionReason = null;
    protected int $votingRounds;
    protected array $metadata;
    protected Carbon $createdAt;
    protected ?Carbon $resolvedAt = null;

    public function __construct(
        string $topic,
        string $status = self::STATUS_CONSENSUS
    ) {
        $this->consensusId = uniqid('cons_', true);
        $this->topic = $topic;
        $this->status = $status;
        $this->confidence = 0.0;
        $this->allScores = [];
        $this->hasConflict = false;
        $this->votingRounds = 0;
        $this->metadata = [];
        $this->createdAt = Carbon::now();
    }

    public static function make(string $topic): self
    {
        return new self($topic);
    }

    public function getConsensusId(): string
    {
        return $this->consensusId;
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

    public function getStatus(): string
    {
        return $this->status;
    }

    public function isConsensus(): bool
    {
        return $this->status === self::STATUS_CONSENSUS;
    }

    public function isNeedsReview(): bool
    {
        return $this->status === self::STATUS_NEEDS_REVIEW;
    }

    public function isDeadlock(): bool
    {
        return $this->status === self::STATUS_DEADLOCK;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;
        return $this;
    }

    public function getFinalDecision(): ?array
    {
        return $this->finalDecision;
    }

    public function setFinalDecision(array $finalDecision): self
    {
        $this->finalDecision = $finalDecision;
        $this->resolvedAt = Carbon::now();
        return $this;
    }

    public function hasFinalDecision(): bool
    {
        return $this->finalDecision !== null;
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

    public function getWinningAgent(): ?string
    {
        return $this->winningAgent;
    }

    public function setWinningAgent(string $winningAgent): self
    {
        $this->winningAgent = $winningAgent;
        return $this;
    }

    public function getWinningProposal(): ?array
    {
        return $this->winningProposal;
    }

    public function setWinningProposal(array $winningProposal): self
    {
        $this->winningProposal = $winningProposal;
        return $this;
    }

    public function getAllScores(): array
    {
        return $this->allScores;
    }

    public function setAllScores(array $allScores): self
    {
        $this->allScores = $allScores;
        return $this;
    }

    public function addScore(string $agentId, float $score): self
    {
        $this->allScores[$agentId] = $score;
        return $this;
    }

    public function hasConflict(): bool
    {
        return $this->hasConflict;
    }

    public function setHasConflict(bool $hasConflict): self
    {
        $this->hasConflict = $hasConflict;
        return $this;
    }

    public function getResolutionReason(): ?string
    {
        return $this->resolutionReason;
    }

    public function setResolutionReason(string $resolutionReason): self
    {
        $this->resolutionReason = $resolutionReason;
        return $this;
    }

    public function getVotingRounds(): int
    {
        return $this->votingRounds;
    }

    public function setVotingRounds(int $votingRounds): self
    {
        $this->votingRounds = $votingRounds;
        return $this;
    }

    public function incrementVotingRounds(): self
    {
        $this->votingRounds++;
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

    public function addMetadata(string $key, $value): self
    {
        $this->metadata[$key] = $value;
        return $this;
    }

    public function get(string $key, $default = null)
    {
        return $this->metadata[$key] ?? $default;
    }

    public function has(string $key): bool
    {
        return isset($this->metadata[$key]);
    }

    public function getCreatedAt(): Carbon
    {
        return $this->createdAt;
    }

    public function getResolvedAt(): ?Carbon
    {
        return $this->resolvedAt;
    }

    public function getDuration(): string
    {
        $end = $this->resolvedAt ?? Carbon::now();
        return $this->createdAt->diffForHumans($end);
    }

    public function toArray(): array
    {
        return [
            'consensus_id' => $this->consensusId,
            'topic' => $this->topic,
            'status' => $this->status,
            'final_decision' => $this->finalDecision,
            'confidence' => $this->confidence,
            'winning_agent' => $this->winningAgent,
            'winning_proposal' => $this->winningProposal,
            'all_scores' => $this->allScores,
            'has_conflict' => $this->hasConflict,
            'resolution_reason' => $this->resolutionReason,
            'voting_rounds' => $this->votingRounds,
            'metadata' => $this->metadata,
            'created_at' => $this->createdAt->toDateTimeString(),
            'resolved_at' => $this->resolvedAt?->toDateTimeString(),
            'duration' => $this->getDuration(),
        ];
    }

    public function toText(): string
    {
        $text = "【AI 共识结果】{$this->topic}\n";
        $text .= "共识 ID: {$this->consensusId}\n";
        $text .= "状态: " . $this->getStatusLabel() . "\n";
        $text .= "置信度: " . round($this->confidence * 100, 1) . "%\n";
        $text .= "投票轮次: {$this->votingRounds}\n";
        $text .= "有冲突: " . ($this->hasConflict ? '是' : '否') . "\n";
        $text .= "创建时间: {$this->createdAt->toDateTimeString()}\n";
        if ($this->resolvedAt) {
            $text .= "解决时间: {$this->resolvedAt->toDateTimeString()}\n";
        }
        $text .= "时长: {$this->getDuration()}\n";

        if ($this->winningAgent) {
            $text .= "\n---\n";
            $text .= "【获胜者】\n";
            $text .= "Agent: {$this->winningAgent}\n";
        }

        if (!empty($this->allScores)) {
            $text .= "\n---\n";
            $text .= "【所有分数】\n";
            foreach ($this->allScores as $agent => $score) {
                $text .= "  - {$agent}: " . round($score, 4) . "\n";
            }
        }

        if ($this->finalDecision) {
            $text .= "\n---\n";
            $text .= "【最终决策】\n";
            if (isset($this->finalDecision['quantity'])) {
                $text .= "数量: {$this->finalDecision['quantity']}\n";
            }
            foreach ($this->finalDecision as $key => $value) {
                if ($key !== 'quantity') {
                    $text .= "{$key}: {$value}\n";
                }
            }
        }

        if ($this->resolutionReason) {
            $text .= "\n---\n";
            $text .= "【解决原因】\n";
            $text .= "{$this->resolutionReason}\n";
        }

        return $text;
    }

    protected function getStatusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_CONSENSUS => '已达成共识',
            self::STATUS_NEEDS_REVIEW => '需要人工审核',
            self::STATUS_DEADLOCK => '死锁',
            default => $this->status,
        };
    }
}
