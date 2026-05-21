<?php

namespace App\AI\Agents\Consensus;

use App\AI\Agents\Negotiation\AgentNegotiation;
use App\AI\Agents\Negotiation\Proposal;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class ConsensusEngine
{
    public const STRATEGY_WEIGHTED_SCORE = 'weighted_score';
    public const STRATEGY_HIGHEST_SCORE = 'highest_score';
    public const STRATEGY_CEO_VETO = 'ceo_veto';
    public const STRATEGY_FINANCE_VETO = 'finance_veto';

    protected string $consensusStrategy;
    protected WeightCalculator $weightCalculator;
    protected Collection $proposals;
    protected array $votingRounds;
    protected ?array $finalDecision = null;
    protected ?ConsensusResult $result = null;

    public function __construct(
        string $strategy = self::STRATEGY_WEIGHTED_SCORE,
        ?WeightCalculator $weightCalculator = null
    ) {
        $this->consensusStrategy = $strategy;
        $this->weightCalculator = $weightCalculator ?? WeightCalculator::make();
        $this->proposals = new Collection();
        $this->votingRounds = [];
    }

    public static function make(
        string $strategy = self::STRATEGY_WEIGHTED_SCORE,
        ?WeightCalculator $weightCalculator = null
    ): self {
        return new self($strategy, $weightCalculator);
    }

    public static function fromNegotiation(
        AgentNegotiation $negotiation,
        string $strategy = self::STRATEGY_WEIGHTED_SCORE
    ): self {
        $engine = new self($strategy);

        foreach ($negotiation->getProposals() as $proposal) {
            $engine->addProposal($proposal);
        }

        return $engine;
    }

    public function getConsensusStrategy(): string
    {
        return $this->consensusStrategy;
    }

    public function setConsensusStrategy(string $strategy): self
    {
        $this->consensusStrategy = $strategy;
        return $this;
    }

    public function getWeightCalculator(): WeightCalculator
    {
        return $this->weightCalculator;
    }

    public function setWeightCalculator(WeightCalculator $weightCalculator): self
    {
        $this->weightCalculator = $weightCalculator;
        return $this;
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

    public function addProposals(array $proposals): self
    {
        foreach ($proposals as $proposal) {
            if ($proposal instanceof Proposal) {
                $this->addProposal($proposal);
            }
        }
        return $this;
    }

    public function getVotingRounds(): array
    {
        return $this->votingRounds;
    }

    public function getCurrentVotingRound(): ?VotingRound
    {
        return end($this->votingRounds) ?: null;
    }

    public function startVotingRound(string $scenario = WeightCalculator::SCENARIO_NORMAL): VotingRound
    {
        $weights = $this->weightCalculator->calculateForScenario($scenario);
        $round = VotingRound::make(count($this->votingRounds) + 1, $weights);
        $this->votingRounds[] = $round;
        return $round;
    }

    public function computeProposalScore(Proposal $proposal): float
    {
        $confidence = $proposal->getConfidence();
        $priority = $proposal->getPriority();
        $riskScore = $proposal->getRiskScore();

        $baseScore = ($confidence * 0.4) + ($priority * 0.3) + ((1 - $riskScore) * 0.3);

        return $baseScore;
    }

    public function computeAllScores(array $weights = []): array
    {
        if (empty($weights)) {
            $weights = $this->weightCalculator->getBaseWeights();
        }

        $scores = [];
        foreach ($this->proposals as $proposal) {
            $agentId = $proposal->getAgentId();
            $baseScore = $this->computeProposalScore($proposal);
            $agentWeight = $weights[$agentId] ?? 0.1;
            $weightedScore = $baseScore * $agentWeight;

            $scores[$agentId] = [
                'proposal' => $proposal->toArray(),
                'base_score' => $baseScore,
                'agent_weight' => $agentWeight,
                'weighted_score' => $weightedScore,
            ];
        }

        return $scores;
    }

    public function runVoting(string $scenario = WeightCalculator::SCENARIO_NORMAL): VotingRound
    {
        $weights = $this->weightCalculator->calculateForScenario($scenario);
        $round = $this->startVotingRound($scenario);

        foreach ($this->proposals as $proposal) {
            $agentId = $proposal->getAgentId();
            $score = $this->computeProposalScore($proposal);
            $round->addVote($agentId, $proposal->toArray(), $score);
        }

        $winner = $round->computeRoundWinner();
        $round->complete($winner, "Voting round {$round->getRoundNumber()} completed");

        return $round;
    }

    public function achieveConsensus(string $scenario = WeightCalculator::SCENARIO_NORMAL): ConsensusResult
    {
        $result = ConsensusResult::make(
            $this->proposals->isNotEmpty()
                ? ($this->proposals->first()->get('product_name') ?? 'Consensus')
                : 'Consensus'
        );

        if ($this->proposals->isEmpty()) {
            $result->setStatus(ConsensusResult::STATUS_DEADLOCK);
            $result->setResolutionReason('No proposals available');
            $this->result = $result;
            return $result;
        }

        $result->incrementVotingRounds();

        $round1 = $this->runVoting($scenario);
        $result->setVotingRounds(1);

        $weights = $this->weightCalculator->calculateForScenario($scenario);
        $allScores = $this->computeAllScores($weights);

        $resultScores = [];
        foreach ($allScores as $agentId => $scoreData) {
            $resultScores[$agentId] = $scoreData['weighted_score'] ?? 0;
        }
        $result->setAllScores($resultScores);

        $winner = $round1->getRoundWinner();

        if ($winner) {
            $winningAgent = $winner['agent_id'] ?? null;
            $winningProposal = $winner['proposal'] ?? null;
            $confidence = $winner['weighted_score'] ?? 0;

            $result->setWinningAgent($winningAgent);
            $result->setWinningProposal($winningProposal);
            $result->setConfidence(min(1.0, $confidence));

            $finalDecision = $winningProposal;
            if (isset($finalDecision['payload'])) {
                $finalDecision = $finalDecision['payload'];
            }
            $result->setFinalDecision($finalDecision);

            $result->setStatus(ConsensusResult::STATUS_CONSENSUS);
            $result->setResolutionReason('Consensus achieved via weighted voting');
        } else {
            $result->setStatus(ConsensusResult::STATUS_DEADLOCK);
            $result->setResolutionReason('No winner found');
        }

        $this->result = $result;
        $this->finalDecision = $result->getFinalDecision();

        return $result;
    }

    public function getFinalDecision(): ?array
    {
        return $this->finalDecision;
    }

    public function getResult(): ?ConsensusResult
    {
        return $this->result;
    }

    public function toArray(): array
    {
        return [
            'strategy' => $this->consensusStrategy,
            'weight_calculator' => $this->weightCalculator->toArray(),
            'proposal_count' => $this->proposals->count(),
            'voting_round_count' => count($this->votingRounds),
            'proposals' => $this->proposals->map(fn($p) => $p->toArray())->toArray(),
            'voting_rounds' => array_map(fn($r) => $r->toArray(), $this->votingRounds),
            'final_decision' => $this->finalDecision,
            'result' => $this->result?->toArray(),
        ];
    }

    public function toText(): string
    {
        $text = "【AI 共识引擎】\n";
        $text .= "策略: " . $this->getStrategyLabel() . "\n";
        $text .= "提案数: {$this->proposals->count()}\n";
        $text .= "投票轮次: " . count($this->votingRounds) . "\n";

        $text .= "\n---\n";
        $text .= $this->weightCalculator->toText();

        foreach ($this->votingRounds as $round) {
            $text .= "\n---\n";
            $text .= $round->toText();
        }

        if ($this->result) {
            $text .= "\n---\n";
            $text .= $this->result->toText();
        }

        return $text;
    }

    protected function getStrategyLabel(): string
    {
        return match ($this->consensusStrategy) {
            self::STRATEGY_WEIGHTED_SCORE => '加权评分',
            self::STRATEGY_HIGHEST_SCORE => '最高分数',
            self::STRATEGY_CEO_VETO => 'CEO 一票否决',
            self::STRATEGY_FINANCE_VETO => '财务一票否决',
            default => $this->consensusStrategy,
        };
    }
}
