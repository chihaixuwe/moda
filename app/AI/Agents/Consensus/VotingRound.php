<?php

namespace App\AI\Agents\Consensus;

use Carbon\Carbon;
use Illuminate\Support\Collection;

class VotingRound
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_COMPLETED = 'completed';

    protected int $roundNumber;
    protected string $status;
    protected Collection $votes;
    protected array $weights;
    protected ?array $roundWinner = null;
    protected Carbon $startedAt;
    protected ?Carbon $endedAt = null;
    protected ?string $summary = null;

    public function __construct(int $roundNumber, array $weights = [])
    {
        $this->roundNumber = $roundNumber;
        $this->status = self::STATUS_ACTIVE;
        $this->votes = new Collection();
        $this->weights = $weights;
        $this->startedAt = Carbon::now();
    }

    public static function make(int $roundNumber, array $weights = []): self
    {
        return new self($roundNumber, $weights);
    }

    public function getRoundNumber(): int
    {
        return $this->roundNumber;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function complete(?array $roundWinner = null, ?string $summary = null): self
    {
        $this->status = self::STATUS_COMPLETED;
        $this->endedAt = Carbon::now();
        $this->roundWinner = $roundWinner;
        $this->summary = $summary;
        return $this;
    }

    public function getVotes(): Collection
    {
        return $this->votes;
    }

    public function addVote(string $agentId, array $proposal, float $score): self
    {
        $weight = $this->weights[$agentId] ?? 0.1;
        $weightedScore = $score * $weight;

        $this->votes->push([
            'agent_id' => $agentId,
            'proposal' => $proposal,
            'score' => $score,
            'weight' => $weight,
            'weighted_score' => $weightedScore,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ]);

        return $this;
    }

    public function getVoteByAgent(string $agentId): ?array
    {
        return $this->votes->first(fn($v) => ($v['agent_id'] ?? '') === $agentId);
    }

    public function hasVoteFrom(string $agentId): bool
    {
        return $this->getVoteByAgent($agentId) !== null;
    }

    public function getWeights(): array
    {
        return $this->weights;
    }

    public function setWeights(array $weights): self
    {
        $this->weights = $weights;
        return $this;
    }

    public function getWeight(string $agentId): float
    {
        return $this->weights[$agentId] ?? 0.1;
    }

    public function getRoundWinner(): ?array
    {
        return $this->roundWinner;
    }

    public function computeRoundWinner(): ?array
    {
        if ($this->votes->isEmpty()) {
            return null;
        }

        $sorted = $this->votes->sortByDesc(fn($v) => $v['weighted_score'] ?? 0);
        $winner = $sorted->first();

        $this->roundWinner = $winner;
        return $winner;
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

    public function getVoteCount(): int
    {
        return $this->votes->count();
    }

    public function getParticipantCount(): int
    {
        return $this->votes->map(fn($v) => $v['agent_id'] ?? '')->unique()->count();
    }

    public function getDuration(): string
    {
        $end = $this->endedAt ?? Carbon::now();
        return $this->startedAt->diffForHumans($end);
    }

    public function toArray(): array
    {
        return [
            'round_number' => $this->roundNumber,
            'status' => $this->status,
            'vote_count' => $this->getVoteCount(),
            'participant_count' => $this->getParticipantCount(),
            'votes' => $this->votes->toArray(),
            'weights' => $this->weights,
            'round_winner' => $this->roundWinner,
            'started_at' => $this->startedAt->toDateTimeString(),
            'ended_at' => $this->endedAt?->toDateTimeString(),
            'summary' => $this->summary,
            'duration' => $this->getDuration(),
        ];
    }

    public function toText(): string
    {
        $text = "【第 {$this->roundNumber} 轮投票】\n";
        $text .= "状态: " . ($this->isActive() ? '进行中' : '已完成') . "\n";
        $text .= "投票数: {$this->getVoteCount()}\n";
        $text .= "参与者: {$this->getParticipantCount()}\n";
        $text .= "开始时间: {$this->startedAt->toDateTimeString()}\n";
        if ($this->endedAt) {
            $text .= "结束时间: {$this->endedAt->toDateTimeString()}\n";
        }
        $text .= "时长: {$this->getDuration()}\n";

        if (!empty($this->weights)) {
            $text .= "\n---\n";
            $text .= "【权重】\n";
            foreach ($this->weights as $agent => $weight) {
                $text .= "  - {$agent}: " . round($weight * 100, 1) . "%\n";
            }
        }

        if ($this->votes->count() > 0) {
            $text .= "\n---\n";
            $text .= "【投票详情】\n";
            foreach ($this->votes as $vote) {
                $agent = $vote['agent_id'] ?? 'unknown';
                $score = $vote['score'] ?? 0;
                $weight = $vote['weight'] ?? 0;
                $weightedScore = $vote['weighted_score'] ?? 0;
                $quantity = isset($vote['proposal']['quantity']) ? ", Qty: {$vote['proposal']['quantity']}" : '';

                $text .= "  [{$agent}] Score: " . round($score, 4);
                $text .= ", Weight: " . round($weight * 100, 1) . "%";
                $text .= ", Weighted: " . round($weightedScore, 4) . "{$quantity}\n";
            }
        }

        if ($this->roundWinner) {
            $text .= "\n---\n";
            $text .= "【本轮获胜者】\n";
            $winnerAgent = $this->roundWinner['agent_id'] ?? 'unknown';
            $winnerScore = $this->roundWinner['weighted_score'] ?? 0;
            $text .= "Agent: {$winnerAgent}\n";
            $text .= "加权分数: " . round($winnerScore, 4) . "\n";
        }

        if ($this->summary) {
            $text .= "\n---\n";
            $text .= "【本轮总结】\n";
            $text .= "{$this->summary}\n";
        }

        return $text;
    }
}
