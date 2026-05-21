<?php

namespace App\AI\Civilization\Society;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ReputationSystem
{
    protected string $systemId;
    protected array $config;
    protected array $reputations;
    protected array $history;
    protected array $authorityScores;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const REPUTATION_CHANGE_SUCCESS = 'success';
    public const REPUTATION_CHANGE_FAILURE = 'failure';
    public const REPUTATION_CHANGE_COLLABORATION = 'collaboration';
    public const REPUTATION_CHANGE_INNOVATION = 'innovation';

    public function __construct(array $config = [])
    {
        $this->systemId = uniqid('reputation_', true);
        $this->config = array_merge([
            'decay_rate' => 0.001,
            'success_bonus' => 0.05,
            'failure_penalty' => 0.08,
            'collaboration_bonus' => 0.03,
            'innovation_bonus' => 0.07,
            'max_reputation' => 1.0,
            'min_reputation' => 0.0,
        ], $config);
        $this->reputations = [];
        $this->history = [];
        $this->authorityScores = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getSystemId(): string
    {
        return $this->systemId;
    }

    public function initializeReputation(string $agentId, float $initialReputation = 0.5): array
    {
        Log::info("[ReputationSystem] Initializing reputation", [
            'system_id' => $this->systemId,
            'agent_id' => $agentId,
        ]);

        $this->reputations[$agentId] = [
            'agent_id' => $agentId,
            'current_reputation' => max($this->config['min_reputation'], min($this->config['max_reputation'], $initialReputation)),
            'reliability' => 0.5,
            'success_count' => 0,
            'failure_count' => 0,
            'total_interactions' => 0,
            'initialized_at' => Carbon::now()->toDateTimeString(),
        ];

        $this->authorityScores[$agentId] = $this->calculateAuthority($agentId);
        $this->updatedAt = Carbon::now();

        return $this->reputations[$agentId];
    }

    public function increaseReputation(string $agentId, string $reason = self::REPUTATION_CHANGE_SUCCESS, float $amount = null): array
    {
        if (!isset($this->reputations[$agentId])) {
            $this->initializeReputation($agentId);
        }

        $delta = $amount ?? match ($reason) {
            self::REPUTATION_CHANGE_SUCCESS => $this->config['success_bonus'],
            self::REPUTATION_CHANGE_COLLABORATION => $this->config['collaboration_bonus'],
            self::REPUTATION_CHANGE_INNOVATION => $this->config['innovation_bonus'],
            default => $this->config['success_bonus'],
        };

        $oldReputation = $this->reputations[$agentId]['current_reputation'];
        $newReputation = min($this->config['max_reputation'], $oldReputation + $delta);

        $this->reputations[$agentId]['current_reputation'] = $newReputation;
        $this->reputations[$agentId]['total_interactions']++;

        if ($reason === self::REPUTATION_CHANGE_SUCCESS) {
            $this->reputations[$agentId]['success_count']++;
        }

        $this->recordChange($agentId, 'increase', $reason, $oldReputation, $newReputation, $delta);
        $this->updateReliability($agentId);
        $this->authorityScores[$agentId] = $this->calculateAuthority($agentId);
        $this->updatedAt = Carbon::now();

        return [
            'agent_id' => $agentId,
            'old_reputation' => $oldReputation,
            'new_reputation' => $newReputation,
            'delta' => $delta,
            'reason' => $reason,
        ];
    }

    public function decreaseReputation(string $agentId, string $reason = self::REPUTATION_CHANGE_FAILURE, float $amount = null): array
    {
        if (!isset($this->reputations[$agentId])) {
            $this->initializeReputation($agentId);
        }

        $delta = $amount ?? match ($reason) {
            self::REPUTATION_CHANGE_FAILURE => -$this->config['failure_penalty'],
            default => -$this->config['failure_penalty'],
        };

        $oldReputation = $this->reputations[$agentId]['current_reputation'];
        $newReputation = max($this->config['min_reputation'], $oldReputation + $delta);

        $this->reputations[$agentId]['current_reputation'] = $newReputation;
        $this->reputations[$agentId]['total_interactions']++;

        if ($reason === self::REPUTATION_CHANGE_FAILURE) {
            $this->reputations[$agentId]['failure_count']++;
        }

        $this->recordChange($agentId, 'decrease', $reason, $oldReputation, $newReputation, $delta);
        $this->updateReliability($agentId);
        $this->authorityScores[$agentId] = $this->calculateAuthority($agentId);
        $this->updatedAt = Carbon::now();

        return [
            'agent_id' => $agentId,
            'old_reputation' => $oldReputation,
            'new_reputation' => $newReputation,
            'delta' => $delta,
            'reason' => $reason,
        ];
    }

    protected function recordChange(string $agentId, string $direction, string $reason, float $oldVal, float $newVal, float $delta): void
    {
        $this->history[] = [
            'history_id' => uniqid('rep_hist_', true),
            'agent_id' => $agentId,
            'direction' => $direction,
            'reason' => $reason,
            'old_value' => $oldVal,
            'new_value' => $newVal,
            'delta' => $delta,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        if (count($this->history) > 10000) {
            array_shift($this->history);
        }
    }

    protected function updateReliability(string $agentId): void
    {
        $agent = $this->reputations[$agentId];
        $total = $agent['success_count'] + $agent['failure_count'];
        
        if ($total > 0) {
            $this->reputations[$agentId]['reliability'] = $agent['success_count'] / $total;
        }
    }

    public function calculateAuthority(string $agentId): float
    {
        if (!isset($this->reputations[$agentId])) {
            return 0.5;
        }

        $agent = $this->reputations[$agentId];
        
        $authority = 0;
        $authority += $agent['current_reputation'] * 0.4;
        $authority += $agent['reliability'] * 0.3;
        $authority += min(1.0, $agent['total_interactions'] / 100) * 0.2;
        $authority += min(1.0, $agent['success_count'] / 50) * 0.1;

        return max(0.0, min(1.0, $authority));
    }

    public function trackReliability(string $agentId, bool $success): array
    {
        if ($success) {
            return $this->increaseReputation($agentId, self::REPUTATION_CHANGE_SUCCESS);
        } else {
            return $this->decreaseReputation($agentId, self::REPUTATION_CHANGE_FAILURE);
        }
    }

    public function detectManipulation(string $agentId): array
    {
        $agentHistory = array_filter($this->history, fn($h) => $h['agent_id'] === $agentId);
        
        $suspiciousPatterns = [];
        $rapidChanges = 0;

        foreach ($agentHistory as $change) {
            if (abs($change['delta']) > 0.2) {
                $rapidChanges++;
                $suspiciousPatterns[] = [
                    'type' => 'rapid_change',
                    'delta' => $change['delta'],
                    'timestamp' => $change['timestamp'],
                ];
            }
        }

        return [
            'agent_id' => $agentId,
            'suspicious' => $rapidChanges > 3,
            'suspicious_patterns' => $suspiciousPatterns,
            'risk_score' => min(1.0, $rapidChanges / 10),
        ];
    }

    public function getReputation(string $agentId): ?array
    {
        return $this->reputations[$agentId] ?? null;
    }

    public function getAuthority(string $agentId): float
    {
        return $this->authorityScores[$agentId] ?? 0.5;
    }

    public function getTopAgents(int $limit = 10): array
    {
        $agents = $this->reputations;
        usort($agents, fn($a, $b) => $b['current_reputation'] <=> $a['current_reputation']);
        return array_slice($agents, 0, $limit);
    }

    public function getHistory(): array
    {
        return $this->history;
    }

    public function toArray(): array
    {
        return [
            'system_id' => $this->systemId,
            'config' => $this->config,
            'agents_count' => count($this->reputations),
            'history_count' => count($this->history),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Reputation System】\n";
        $text .= "System ID: {$this->systemId}\n";
        $text .= "Agents Tracked: " . count($this->reputations) . "\n";
        $text .= "History Records: " . count($this->history) . "\n";
        $text .= "Success Bonus: +" . ($this->config['success_bonus'] * 100) . "%\n";
        $text .= "Failure Penalty: -" . ($this->config['failure_penalty'] * 100) . "%\n";
        $text .= "🌌 Purpose: High reputation agents have higher decision-making authority\n";

        return $text;
    }
}
