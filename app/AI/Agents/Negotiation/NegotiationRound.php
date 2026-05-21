<?php

namespace App\AI\Agents\Negotiation;

use Carbon\Carbon;
use Illuminate\Support\Collection;

class NegotiationRound
{
    protected int $roundNumber;
    protected Collection $proposals;
    protected string $status;
    protected Carbon $startedAt;
    protected ?Carbon $endedAt = null;
    protected ?string $summary = null;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_COMPLETED = 'completed';

    public function __construct(int $roundNumber)
    {
        $this->roundNumber = $roundNumber;
        $this->proposals = new Collection();
        $this->status = self::STATUS_ACTIVE;
        $this->startedAt = Carbon::now();
    }

    public static function make(int $roundNumber): self
    {
        return new self($roundNumber);
    }

    public function getRoundNumber(): int
    {
        return $this->roundNumber;
    }

    public function getProposals(): Collection
    {
        return $this->proposals;
    }

    public function addProposal(Proposal $proposal): self
    {
        $this->proposals->push($proposal);
        return $this;
    }

    public function getProposalByAgent(string $agentId): ?Proposal
    {
        return $this->proposals->first(fn($p) => $p->getAgentId() === $agentId);
    }

    public function hasProposalFrom(string $agentId): bool
    {
        return $this->getProposalByAgent($agentId) !== null;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function complete(?string $summary = null): self
    {
        $this->status = self::STATUS_COMPLETED;
        $this->endedAt = Carbon::now();
        $this->summary = $summary;
        return $this;
    }

    public function getStartedAt(): Carbon
    {
        return $this->startedAt;
    }

    public function getEndedAt(): ?Carbon
    {
        return $this->endedAt;
    }

    public function getSummary(): ?string
    {
        return $this->summary;
    }

    public function getProposalCount(): int
    {
        return $this->proposals->count();
    }

    public function getParticipantCount(): int
    {
        return $this->proposals->map(fn($p) => $p->getAgentId())->unique()->count();
    }

    public function getDuration(): string
    {
        $end = $this->endedAt ?? Carbon::now();
        return $this->startedAt->diffForHumans($end);
    }

    public function getTopProposal(): ?Proposal
    {
        return $this->proposals->sortByDesc(fn($p) => $p->getScore())->first();
    }

    public function toArray(): array
    {
        return [
            'round_number' => $this->roundNumber,
            'proposal_count' => $this->getProposalCount(),
            'participant_count' => $this->getParticipantCount(),
            'proposals' => $this->proposals->map(fn($p) => $p->toArray())->toArray(),
            'status' => $this->status,
            'started_at' => $this->startedAt->toDateTimeString(),
            'ended_at' => $this->endedAt?->toDateTimeString(),
            'summary' => $this->summary,
            'duration' => $this->getDuration(),
        ];
    }

    public function toText(): string
    {
        $text = "【第 {$this->roundNumber} 轮】\n";
        $text .= "状态: " . ($this->isActive() ? '进行中' : '已完成') . "\n";
        $text .= "提案数: {$this->getProposalCount()}\n";
        $text .= "参与者: {$this->getParticipantCount()}\n";
        $text .= "开始时间: {$this->startedAt->toDateTimeString()}\n";
        if ($this->endedAt) {
            $text .= "结束时间: {$this->endedAt->toDateTimeString()}\n";
        }
        $text .= "时长: {$this->getDuration()}\n";

        foreach ($this->proposals as $proposal) {
            $text .= "\n---\n";
            $text .= $proposal->toText();
        }

        if ($this->summary) {
            $text .= "\n---\n";
            $text .= "【本轮总结】\n";
            $text .= "{$this->summary}\n";
        }

        $top = $this->getTopProposal();
        if ($top) {
            $text .= "\n---\n";
            $text .= "【最高分数提案】\n";
            $text .= "Agent: {$top->getAgentId()}\n";
            $text .= "分数: " . round($top->getScore(), 4) . "\n";
        }

        return $text;
    }
}
