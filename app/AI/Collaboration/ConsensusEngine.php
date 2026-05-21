<?php

namespace App\AI\Collaboration;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ConsensusEngine
{
    protected string $engineId;
    protected array $config;
    protected array $votes;
    protected array $consensusHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const VOTE_APPROVE = 'approve';
    public const VOTE_REJECT = 'reject';
    public const VOTE_ABSTAIN = 'abstain';

    public const CONSENSUS_UNANIMOUS = 'unanimous';
    public const CONSENSUS_SUPER_MAJORITY = 'super_majority';
    public const CONSENSUS_SIMPLE_MAJORITY = 'simple_majority';
    public const CONSENSUS_NO_CONSENSUS = 'no_consensus';

    public function __construct(array $config = [])
    {
        $this->engineId = uniqid('consensus_', true);
        $this->config = array_merge([
            'super_majority_threshold' => 0.666,
            'simple_majority_threshold' => 0.5,
            'weighted_voting' => true,
            'minority_report_enabled' => true,
        ], $config);
        $this->votes = [];
        $this->consensusHistory = [];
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

    public function startVoting(string $proposalId, array $participants, array $proposal): array
    {
        Log::info("[ConsensusEngine] Starting voting", [
            'engine_id' => $this->engineId,
            'proposal_id' => $proposalId,
            'participants' => $participants,
        ]);

        $votingSession = [
            'session_id' => uniqid('voting_session_', true),
            'proposal_id' => $proposalId,
            'proposal' => $proposal,
            'participants' => $participants,
            'votes' => [],
            'started_at' => Carbon::now()->toDateTimeString(),
            'status' => 'voting',
        ];

        $this->votes[$proposalId] = $votingSession;
        $this->updatedAt = Carbon::now();

        return $votingSession;
    }

    public function collectVote(string $proposalId, string $voterId, string $vote, float $confidence = 1.0, float $weight = 1.0): array
    {
        if (!isset($this->votes[$proposalId])) {
            return [
                'status' => 'error',
                'error' => 'Voting session not found',
            ];
        }

        $session = &$this->votes[$proposalId];

        $voteRecord = [
            'voter_id' => $voterId,
            'vote' => $vote,
            'confidence' => $confidence,
            'weight' => $weight,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        $session['votes'][$voterId] = $voteRecord;

        Log::info("[ConsensusEngine] Vote collected", [
            'proposal_id' => $proposalId,
            'voter_id' => $voterId,
            'vote' => $vote,
        ]);

        $this->updatedAt = Carbon::now();

        return $voteRecord;
    }

    public function calculateConfidence(string $proposalId): array
    {
        if (!isset($this->votes[$proposalId])) {
            return [
                'status' => 'error',
                'error' => 'Voting session not found',
            ];
        }

        $session = $this->votes[$proposalId];
        $votes = $session['votes'];

        $totalWeight = 0;
        $approveWeight = 0;
        $rejectWeight = 0;
        $abstainWeight = 0;

        foreach ($votes as $vote) {
            $weightedVote = $vote['weight'] * $vote['confidence'];
            $totalWeight += $weightedVote;

            switch ($vote['vote']) {
                case self::VOTE_APPROVE:
                    $approveWeight += $weightedVote;
                    break;
                case self::VOTE_REJECT:
                    $rejectWeight += $weightedVote;
                    break;
                case self::VOTE_ABSTAIN:
                    $abstainWeight += $weightedVote;
                    break;
            }
        }

        $approvalRatio = $totalWeight > 0 ? $approveWeight / $totalWeight : 0;
        $rejectionRatio = $totalWeight > 0 ? $rejectWeight / $totalWeight : 0;

        $result = [
            'proposal_id' => $proposalId,
            'total_voters' => count($votes),
            'total_weight' => $totalWeight,
            'approve_ratio' => $approvalRatio,
            'reject_ratio' => $rejectionRatio,
            'abstain_ratio' => $totalWeight > 0 ? $abstainWeight / $totalWeight : 0,
            'approve_votes' => $approveWeight,
            'reject_votes' => $rejectWeight,
            'abstain_votes' => $abstainWeight,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        return $result;
    }

    public function weightedConsensus(string $proposalId): array
    {
        $confidence = $this->calculateConfidence($proposalId);
        if (isset($confidence['status']) && $confidence['status'] === 'error') {
            return $confidence;
        }

        $consensus = $confidence;
        $approvalRatio = $confidence['approve_ratio'];

        if ($approvalRatio >= 1.0) {
            $consensus['consensus_type'] = self::CONSENSUS_UNANIMOUS;
        } elseif ($approvalRatio >= $this->config['super_majority_threshold']) {
            $consensus['consensus_type'] = self::CONSENSUS_SUPER_MAJORITY;
        } elseif ($approvalRatio >= $this->config['simple_majority_threshold']) {
            $consensus['consensus_type'] = self::CONSENSUS_SIMPLE_MAJORITY;
        } else {
            $consensus['consensus_type'] = self::CONSENSUS_NO_CONSENSUS;
        }

        $consensus['consensus_reached'] = $consensus['consensus_type'] !== self::CONSENSUS_NO_CONSENSUS;

        if ($this->config['minority_report_enabled']) {
            $consensus['minority_report'] = $this->generateMinorityReport($proposalId);
        }

        $this->consensusHistory[] = [
            'proposal_id' => $proposalId,
            'consensus' => $consensus,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        if (isset($this->votes[$proposalId])) {
            $this->votes[$proposalId]['status'] = $consensus['consensus_reached'] ? 'consensus' : 'no_consensus';
        }

        $this->updatedAt = Carbon::now();

        Log::info("[ConsensusEngine] Consensus calculated", [
            'proposal_id' => $proposalId,
            'consensus_type' => $consensus['consensus_type'],
            'consensus_reached' => $consensus['consensus_reached'],
        ]);

        return $consensus;
    }

    public function createProposal(string $proposalId, array $proposal, array $participants): array
    {
        return $this->startVoting($proposalId, $participants, $proposal);
    }

    public function calculateOptionSupport(string $proposalId): array
    {
        if (!isset($this->votes[$proposalId])) {
            return [
                'status' => 'error',
                'error' => 'Voting session not found',
            ];
        }

        $session = $this->votes[$proposalId];
        $votes = $session['votes'];
        $support = [];
        $totalWeight = 0;

        foreach ($votes as $vote) {
            $weightedVote = $vote['weight'] * $vote['confidence'];
            $totalWeight += $weightedVote;
            if (!isset($support[$vote['vote']])) {
                $support[$vote['vote']] = 0;
            }
            $support[$vote['vote']] += $weightedVote;
        }

        foreach ($support as $option => $value) {
            $support[$option] = $totalWeight > 0 ? $value / $totalWeight : 0;
        }

        return [
            'proposal_id' => $proposalId,
            'support' => $support,
            'total_weight' => $totalWeight,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function finalizeActionPlan(string $proposalId): array
    {
        if (!isset($this->votes[$proposalId])) {
            return [
                'status' => 'error',
                'error' => 'Voting session not found',
            ];
        }

        $session = $this->votes[$proposalId];
        $proposal = $session['proposal'];
        $support = $this->calculateOptionSupport($proposalId);

        if (isset($support['status']) && $support['status'] === 'error') {
            return $support;
        }

        arsort($support['support']);
        $bestOption = array_key_first($support['support']);
        $selectedSupport = $support['support'][$bestOption] ?? 0.0;
        $consensus = $this->weightedConsensus($proposalId);

        $actionPlan = [
            'action_plan_id' => uniqid('action_plan_', true),
            'proposal_id' => $proposalId,
            'selected_option' => $bestOption,
            'selected_option_label' => $proposal['options'][$bestOption] ?? 'unknown',
            'selected_support' => $selectedSupport,
            'consensus' => $consensus,
            'approved' => $consensus['consensus_reached'],
            'plan_generated_at' => Carbon::now()->toDateTimeString(),
        ];

        return $actionPlan;
    }

    protected function generateMinorityReport(string $proposalId): array
    {
        if (!isset($this->votes[$proposalId])) {
            return [];
        }

        $session = $this->votes[$proposalId];
        $minorityVotes = array_filter($session['votes'], fn($v) => $v['vote'] === self::VOTE_REJECT);

        return [
            'minority_voter_count' => count($minorityVotes),
            'minority_voters' => array_keys($minorityVotes),
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function finalizeDecision(string $proposalId): array
    {
        $consensus = $this->weightedConsensus($proposalId);
        if (isset($consensus['status']) && $consensus['status'] === 'error') {
            return $consensus;
        }

        $decision = [
            'decision_id' => uniqid('decision_', true),
            'proposal_id' => $proposalId,
            'consensus' => $consensus,
            'approved' => $consensus['consensus_reached'],
            'finalized_at' => Carbon::now()->toDateTimeString(),
        ];

        Log::info("[ConsensusEngine] Decision finalized", [
            'proposal_id' => $proposalId,
            'approved' => $decision['approved'],
        ]);

        $this->updatedAt = Carbon::now();

        return $decision;
    }

    public function getVotes(): array
    {
        return $this->votes;
    }

    public function getConsensusHistory(): array
    {
        return $this->consensusHistory;
    }

    public function toArray(): array
    {
        return [
            'engine_id' => $this->engineId,
            'config' => $this->config,
            'active_voting_sessions' => count($this->votes),
            'consensus_history_count' => count($this->consensusHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Consensus Engine】\n";
        $text .= "Engine ID: {$this->engineId}\n";
        $text .= "Super Majority Threshold: " . ($this->config['super_majority_threshold'] * 100) . "%\n";
        $text .= "Simple Majority Threshold: " . ($this->config['simple_majority_threshold'] * 100) . "%\n";
        $text .= "Weighted Voting: " . ($this->config['weighted_voting'] ? '✅ Enabled' : '❌ Disabled') . "\n";
        $text .= "Minority Report: " . ($this->config['minority_report_enabled'] ? '✅ Enabled' : '❌ Disabled') . "\n";
        $text .= "Active Voting Sessions: " . count($this->votes) . "\n";
        $text .= "Consensus History: " . count($this->consensusHistory) . "\n";

        return $text;
    }
}
