<?php

namespace App\AI\Agents\Cognitive;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class NegotiationAgent
{
    protected string $agentId;
    protected array $config;
    protected array $negotiationHistory;
    protected array $activeSessions;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const STATUS_INITIATED = 'initiated';
    public const STATUS_PROPOSING = 'proposing';
    public const STATUS_NEGOTIATING = 'negotiating';
    public const STATUS_CONSENSUS = 'consensus';
    public const STATUS_DEADLOCK = 'deadlock';
    public const STATUS_FAILED = 'failed';

    public function __construct(array $config = [])
    {
        $this->agentId = uniqid('negotiation_', true);
        $this->config = array_merge([
            'max_rounds' => 10,
            'timeout_seconds' => 300,
            'consensus_threshold' => 0.8,
            'compromise_rate' => 0.1,
        ], $config);
        $this->negotiationHistory = [];
        $this->activeSessions = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getAgentId(): string
    {
        return $this->agentId;
    }

    public function negotiate(string $sessionId, array $participants, array $initialPosition): array
    {
        Log::info("[NegotiationAgent] Starting negotiation", [
            'agent_id' => $this->agentId,
            'session_id' => $sessionId,
            'participants' => $participants,
        ]);

        $session = [
            'session_id' => $sessionId,
            'status' => self::STATUS_INITIATED,
            'participants' => $participants,
            'initial_positions' => [],
            'rounds' => [],
            'current_round' => 0,
            'started_at' => Carbon::now()->toDateTimeString(),
        ];

        foreach ($participants as $participantId => $participant) {
            $session['initial_positions'][$participantId] = $initialPosition[$participantId] ?? [];
        }

        $this->activeSessions[$sessionId] = $session;

        $result = $this->runNegotiationRounds($sessionId);

        $this->negotiationHistory[] = [
            'session_id' => $sessionId,
            'result' => $result,
            'completed_at' => Carbon::now()->toDateTimeString(),
        ];

        $this->updatedAt = Carbon::now();

        Log::info("[NegotiationAgent] Negotiation complete", [
            'session_id' => $sessionId,
            'status' => $result['status'],
        ]);

        return $result;
    }

    protected function runNegotiationRounds(string $sessionId): array
    {
        $session = &$this->activeSessions[$sessionId];
        $session['status'] = self::STATUS_NEGOTIATING;

        for ($round = 1; $round <= $this->config['max_rounds']; $round++) {
            $session['current_round'] = $round;

            $roundResult = $this->runNegotiationRound($sessionId, $round);
            $session['rounds'][] = $roundResult;

            if ($roundResult['consensus_reached']) {
                $session['status'] = self::STATUS_CONSENSUS;
                break;
            }

            if ($roundResult['deadlock']) {
                $session['status'] = self::STATUS_DEADLOCK;
                break;
            }
        }

        if ($session['status'] === self::STATUS_NEGOTIATING) {
            $session['status'] = $this->config['max_rounds'] > 0 ? self::STATUS_DEADLOCK : self::STATUS_FAILED;
        }

        return [
            'session_id' => $sessionId,
            'status' => $session['status'],
            'rounds_completed' => $session['current_round'],
            'final_positions' => $this->extractFinalPositions($session),
            'consensus' => $session['status'] === self::STATUS_CONSENSUS,
            'consensus_agreement' => $session['status'] === self::STATUS_CONSENSUS ? $this->generateConsensusAgreement($session) : null,
        ];
    }

    protected function runNegotiationRound(string $sessionId, int $round): array
    {
        $session = &$this->activeSessions[$sessionId];
        $roundResult = [
            'round' => $round,
            'proposals' => [],
            'counter_offers' => [],
            'consensus_reached' => false,
            'deadlock' => false,
            'consensus_score' => 0,
        ];

        foreach ($session['participants'] as $participantId => $participant) {
            $proposal = $this->propose($sessionId, $participantId, $round);
            $roundResult['proposals'][$participantId] = $proposal;
        }

        $consensusScore = $this->calculateConsensus($roundResult['proposals']);
        $roundResult['consensus_score'] = $consensusScore;

        if ($consensusScore >= $this->config['consensus_threshold']) {
            $roundResult['consensus_reached'] = true;
            return $roundResult;
        }

        foreach ($session['participants'] as $participantId => $participant) {
            $counterOffer = $this->counterOffer($sessionId, $participantId, $roundResult['proposals']);
            $roundResult['counter_offers'][$participantId] = $counterOffer;
        }

        $roundResult['deadlock'] = $this->detectDeadlock($session);

        return $roundResult;
    }

    public function propose(string $sessionId, string $participantId, int $round): array
    {
        $session = $this->activeSessions[$sessionId];
        $initialPosition = $session['initial_positions'][$participantId] ?? [];

        $compromiseFactor = 1 - ($round * $this->config['compromise_rate']);
        $compromiseFactor = max(0.3, $compromiseFactor);

        $proposal = [
            'proposer' => $participantId,
            'round' => $round,
            'position' => [],
            'compromise_factor' => $compromiseFactor,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        foreach ($initialPosition as $key => $value) {
            if (is_numeric($value)) {
                $proposal['position'][$key] = $value * $compromiseFactor;
            } else {
                $proposal['position'][$key] = $value;
            }
        }

        return $proposal;
    }

    public function counterOffer(string $sessionId, string $participantId, array $allProposals): array
    {
        $session = $this->activeSessions[$sessionId];
        $myProposal = $allProposals[$participantId] ?? null;

        $averagePosition = $this->calculateAveragePosition($allProposals);

        $counterOffer = [
            'participant' => $participantId,
            'type' => 'counter_offer',
            'position' => $averagePosition,
            'in_response_to' => array_keys($allProposals),
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        return $counterOffer;
    }

    protected function calculateAveragePosition(array $proposals): array
    {
        $average = [];
        $allKeys = [];

        foreach ($proposals as $proposal) {
            if (isset($proposal['position'])) {
                $allKeys = array_merge($allKeys, array_keys($proposal['position']));
            }
        }
        $allKeys = array_unique($allKeys);

        foreach ($allKeys as $key) {
            $values = [];
            foreach ($proposals as $proposal) {
                if (isset($proposal['position'][$key]) && is_numeric($proposal['position'][$key])) {
                    $values[] = $proposal['position'][$key];
                }
            }
            if (!empty($values)) {
                $average[$key] = array_sum($values) / count($values);
            }
        }

        return $average;
    }

    protected function calculateConsensus(array $proposals): float
    {
        if (count($proposals) < 2) {
            return 1.0;
        }

        $totalDistance = 0;
        $comparisons = 0;
        $proposalList = array_values($proposals);

        for ($i = 0; $i < count($proposalList); $i++) {
            for ($j = $i + 1; $j < count($proposalList); $j++) {
                $distance = $this->calculatePositionDistance(
                    $proposalList[$i]['position'] ?? [],
                    $proposalList[$j]['position'] ?? []
                );
                $totalDistance += $distance;
                $comparisons++;
            }
        }

        $avgDistance = $comparisons > 0 ? $totalDistance / $comparisons : 0;
        return max(0.0, min(1.0, 1 - $avgDistance));
    }

    protected function calculatePositionDistance(array $pos1, array $pos2): float
    {
        $allKeys = array_unique(array_merge(array_keys($pos1), array_keys($pos2)));
        $totalDistance = 0;
        $keyCount = 0;

        foreach ($allKeys as $key) {
            if (isset($pos1[$key]) && isset($pos2[$key]) && is_numeric($pos1[$key]) && is_numeric($pos2[$key])) {
                $distance = abs($pos1[$key] - $pos2[$key]);
                $maxValue = max(abs($pos1[$key]), abs($pos2[$key]), 1);
                $totalDistance += $distance / $maxValue;
                $keyCount++;
            }
        }

        return $keyCount > 0 ? $totalDistance / $keyCount : 0.5;
    }

    protected function detectDeadlock(array $session): bool
    {
        if (count($session['rounds']) < 3) {
            return false;
        }

        $recentRounds = array_slice($session['rounds'], -3);
        $scores = array_column($recentRounds, 'consensus_score');
        $variance = $this->calculateVariance($scores);

        return $variance < 0.01;
    }

    protected function calculateVariance(array $values): float
    {
        if (count($values) < 2) {
            return 0;
        }

        $mean = array_sum($values) / count($values);
        $variance = 0;

        foreach ($values as $value) {
            $variance += pow($value - $mean, 2);
        }

        return $variance / count($values);
    }

    protected function extractFinalPositions(array $session): array
    {
        $finalPositions = [];

        foreach ($session['participants'] as $participantId => $participant) {
            $finalPositions[$participantId] = $session['initial_positions'][$participantId] ?? [];
        }

        if (!empty($session['rounds'])) {
            $lastRound = end($session['rounds']);
            if (!empty($lastRound['counter_offers'])) {
                foreach ($lastRound['counter_offers'] as $participantId => $counterOffer) {
                    $finalPositions[$participantId] = $counterOffer['position'] ?? $finalPositions[$participantId];
                }
            }
        }

        return $finalPositions;
    }

    protected function generateConsensusAgreement(array $session): array
    {
        return [
            'agreement_id' => uniqid('consensus_', true),
            'session_id' => $session['session_id'],
            'participants' => array_keys($session['participants']),
            'agreed_positions' => $this->extractFinalPositions($session),
            'rounds' => $session['current_round'],
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function resolveConflict(string $sessionId, array $participants, array $conflict): array
    {
        Log::info("[NegotiationAgent] Resolving conflict", [
            'agent_id' => $this->agentId,
            'session_id' => $sessionId,
        ]);

        $resolution = [
            'resolution_id' => uniqid('resolution_', true),
            'session_id' => $sessionId,
            'conflict' => $conflict,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        $compromise = $this->generateCompromise($conflict);
        $resolution['compromise'] = $compromise;
        $resolution['status'] = 'resolved';

        $this->updatedAt = Carbon::now();

        return $resolution;
    }

    protected function generateCompromise(array $conflict): array
    {
        return [
            'type' => 'split_difference',
            'compromise_factor' => 0.5,
            'positions' => [],
        ];
    }

    public function getNegotiationHistory(): array
    {
        return $this->negotiationHistory;
    }

    public function getActiveSessions(): array
    {
        return $this->activeSessions;
    }

    public function toArray(): array
    {
        return [
            'agent_id' => $this->agentId,
            'config' => $this->config,
            'negotiation_history_count' => count($this->negotiationHistory),
            'active_sessions_count' => count($this->activeSessions),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Negotiation Agent】\n";
        $text .= "Agent ID: {$this->agentId}\n";
        $text .= "Negotiation History: " . count($this->negotiationHistory) . " sessions\n";
        $text .= "Active Sessions: " . count($this->activeSessions) . "\n";
        $text .= "Max Rounds: {$this->config['max_rounds']}\n";
        $text .= "Consensus Threshold: " . ($this->config['consensus_threshold'] * 100) . "%\n";
        $text .= "Compromise Rate: " . ($this->config['compromise_rate'] * 100) . "% per round\n";

        return $text;
    }
}
