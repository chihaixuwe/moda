<?php

namespace App\AI\Collaboration;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class MultiAgentCouncil
{
    protected string $councilId;
    protected ConsensusEngine $consensusEngine;
    protected array $participants;
    protected array $proposalHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->councilId = uniqid('multi_agent_council_', true);
        $this->consensusEngine = ConsensusEngine::make($config['consensus'] ?? []);
        $this->participants = [];
        $this->proposalHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getCouncilId(): string
    {
        return $this->councilId;
    }

    public function propose(string $proposalId, array $proposal, array $participants): array
    {
        $this->participants[$proposalId] = $participants;

        $session = $this->consensusEngine->createProposal($proposalId, $proposal, $participants);
        $this->proposalHistory[$proposalId] = [
            'proposal' => $proposal,
            'participants' => $participants,
            'created_at' => Carbon::now()->toDateTimeString(),
            'status' => 'proposed',
        ];

        $this->updatedAt = Carbon::now();

        return $session;
    }

    public function castOpinion(string $proposalId, string $agentId, string $option, float $confidence = 1.0, float $weight = 1.0): array
    {
        $vote = $this->consensusEngine->collectVote($proposalId, $agentId, $option, $confidence, $weight);
        $this->updatedAt = Carbon::now();
        return $vote;
    }

    public function finalizePlan(string $proposalId): array
    {
        $plan = $this->consensusEngine->finalizeActionPlan($proposalId);

        $this->proposalHistory[$proposalId]['status'] = 'finalized';
        $this->proposalHistory[$proposalId]['final_plan'] = $plan;
        $this->proposalHistory[$proposalId]['finalized_at'] = Carbon::now()->toDateTimeString();
        $this->updatedAt = Carbon::now();

        Log::info('[MultiAgentCouncil] Finalized action plan', [
            'proposal_id' => $proposalId,
            'plan' => $plan,
        ]);

        return $plan;
    }

    public function getProposalHistory(): array
    {
        return $this->proposalHistory;
    }

    public function toArray(): array
    {
        return [
            'council_id' => $this->councilId,
            'participants_count' => count($this->participants),
            'proposal_history_count' => count($this->proposalHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Multi-Agent Council】\n";
        $text .= "Council ID: {$this->councilId}\n";
        $text .= "Participants: " . count($this->participants) . "\n";
        $text .= "Proposal History: " . count($this->proposalHistory) . "\n";
        $text .= "Purpose: 通过多智能体博弈、提案与加权投票生成唯一确定性行动剧本。\n";
        return $text;
    }
}
