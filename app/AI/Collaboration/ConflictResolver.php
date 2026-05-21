<?php

namespace App\AI\Collaboration;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ConflictResolver
{
    protected string $resolverId;
    protected array $config;
    protected array $activeConflicts;
    protected array $resolutionHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const CONFLICT_TYPE_RESOURCE = 'resource';
    public const CONFLICT_TYPE_PRIORITY = 'priority';
    public const CONFLICT_TYPE_STRATEGY = 'strategy';
    public const CONFLICT_TYPE_PERSONALITY = 'personality';
    public const CONFLICT_TYPE_GOAL = 'goal';

    public const RESOLUTION_MEDIATION = 'mediation';
    public const RESOLUTION_COMPROMISE = 'compromise';
    public const RESOLUTION_ARBITRATION = 'arbitration';
    public const RESOLUTION_ESCALATION = 'escalation';

    public function __construct(array $config = [])
    {
        $this->resolverId = uniqid('conflict_resolver_', true);
        $this->config = array_merge([
            'auto_resolution' => true,
            'escalation_threshold' => 0.8,
            'mediation_attempts' => 3,
            'ceo_escalation_enabled' => true,
        ], $config);
        $this->activeConflicts = [];
        $this->resolutionHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getResolverId(): string
    {
        return $this->resolverId;
    }

    public function detectConflict(string $conflictId, array $participants, array $context): array
    {
        Log::info("[ConflictResolver] Detecting conflict", [
            'resolver_id' => $this->resolverId,
            'conflict_id' => $conflictId,
            'participants' => $participants,
        ]);

        $conflict = [
            'conflict_id' => $conflictId,
            'detected_at' => Carbon::now()->toDateTimeString(),
            'participants' => $participants,
            'context' => $context,
            'type' => $this->determineConflictType($context),
            'severity' => $this->calculateSeverity($context),
            'status' => 'detected',
            'mediation_attempts' => 0,
        ];

        $this->activeConflicts[$conflictId] = $conflict;
        $this->updatedAt = Carbon::now();

        if ($this->config['auto_resolution']) {
            $resolution = $this->resolve($conflictId);
            $conflict['auto_resolution'] = $resolution;
        }

        return $conflict;
    }

    protected function determineConflictType(array $context): string
    {
        if (isset($context['resource_conflict'])) {
            return self::CONFLICT_TYPE_RESOURCE;
        }
        if (isset($context['priority_conflict'])) {
            return self::CONFLICT_TYPE_PRIORITY;
        }
        if (isset($context['strategy_conflict'])) {
            return self::CONFLICT_TYPE_STRATEGY;
        }
        if (isset($context['goal_conflict'])) {
            return self::CONFLICT_TYPE_GOAL;
        }
        return self::CONFLICT_TYPE_PERSONALITY;
    }

    protected function calculateSeverity(array $context): float
    {
        $severity = 0.3;
        $severity += ($context['tension'] ?? 0.3);
        $severity += ($context['impact_scope'] ?? 0.2);
        $severity += ($context['time_pressure'] ?? 0.2);
        return max(0.0, min(1.0, $severity));
    }

    public function resolve(string $conflictId): array
    {
        if (!isset($this->activeConflicts[$conflictId])) {
            return [
                'status' => 'error',
                'error' => 'Conflict not found',
            ];
        }

        $conflict = &$this->activeConflicts[$conflictId];

        Log::info("[ConflictResolver] Resolving conflict", [
            'resolver_id' => $this->resolverId,
            'conflict_id' => $conflictId,
            'type' => $conflict['type'],
            'severity' => $conflict['severity'],
        ]);

        if ($conflict['severity'] >= $this->config['escalation_threshold']) {
            if ($this->config['ceo_escalation_enabled']) {
                return $this->escalateToCEO($conflictId);
            }
        }

        $conflict['mediation_attempts']++;

        if ($conflict['mediation_attempts'] <= $this->config['mediation_attempts']) {
            $resolution = $this->mediate($conflictId);
        } else {
            $resolution = $this->arbitrate($conflictId);
        }

        $resolutionRecord = [
            'resolution_id' => uniqid('resolution_', true),
            'conflict_id' => $conflictId,
            'conflict' => $conflict,
            'resolution' => $resolution,
            'resolved_at' => Carbon::now()->toDateTimeString(),
        ];

        $this->resolutionHistory[] = $resolutionRecord;
        $conflict['status'] = 'resolved';
        $this->updatedAt = Carbon::now();

        Log::info("[ConflictResolver] Conflict resolved", [
            'conflict_id' => $conflictId,
            'resolution_type' => $resolution['type'],
        ]);

        return $resolutionRecord;
    }

    public function mediate(string $conflictId): array
    {
        $conflict = $this->activeConflicts[$conflictId];

        $mediation = [
            'type' => self::RESOLUTION_MEDIATION,
            'mediation_attempt' => $conflict['mediation_attempts'],
            'proposed_solution' => $this->generateCompromise($conflict),
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        return $mediation;
    }

    public function arbitrate(string $conflictId): array
    {
        $conflict = $this->activeConflicts[$conflictId];

        $arbitration = [
            'type' => self::RESOLUTION_ARBITRATION,
            'binding_decision' => $this->generateBindingDecision($conflict),
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        return $arbitration;
    }

    public function escalateToCEO(string $conflictId): array
    {
        $conflict = $this->activeConflicts[$conflictId];

        Log::critical("[ConflictResolver] CONFLICT ESCALATED TO CEO", [
            'conflict_id' => $conflictId,
            'severity' => $conflict['severity'],
        ]);

        $escalation = [
            'type' => self::RESOLUTION_ESCALATION,
            'escalated_to' => 'CEO',
            'reason' => 'Conflict severity exceeds escalation threshold',
            'severity' => $conflict['severity'],
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        $conflict['status'] = 'escalated';
        $this->updatedAt = Carbon::now();

        return $escalation;
    }

    protected function generateCompromise(array $conflict): array
    {
        return [
            'compromise_type' => 'split_difference',
            'split_ratio' => 0.5,
            'conditions' => [],
            'duration' => 'temporary',
        ];
    }

    protected function generateBindingDecision(array $conflict): array
    {
        return [
            'decision' => 'binding_arbitration',
            'winner' => $conflict['participants'][0] ?? null,
            'rationale' => 'Based on conflict analysis and system priorities',
        ];
    }

    public function calculateRisk(string $conflictId): array
    {
        if (!isset($this->activeConflicts[$conflictId])) {
            return [
                'status' => 'error',
                'error' => 'Conflict not found',
            ];
        }

        $conflict = $this->activeConflicts[$conflictId];

        $risk = [
            'conflict_id' => $conflictId,
            'operational_risk' => $conflict['severity'] * 0.4,
            'financial_risk' => $conflict['severity'] * 0.3,
            'reputational_risk' => $conflict['severity'] * 0.3,
            'total_risk' => $conflict['severity'],
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        return $risk;
    }

    public function getActiveConflicts(): array
    {
        return $this->activeConflicts;
    }

    public function getResolutionHistory(): array
    {
        return $this->resolutionHistory;
    }

    public function toArray(): array
    {
        return [
            'resolver_id' => $this->resolverId,
            'config' => $this->config,
            'active_conflicts_count' => count($this->activeConflicts),
            'resolution_history_count' => count($this->resolutionHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Conflict Resolver】\n";
        $text .= "Resolver ID: {$this->resolverId}\n";
        $text .= "Auto Resolution: " . ($this->config['auto_resolution'] ? '✅ Enabled' : '❌ Disabled') . "\n";
        $text .= "Escalation Threshold: " . ($this->config['escalation_threshold'] * 100) . "%\n";
        $text .= "Mediation Attempts: {$this->config['mediation_attempts']}\n";
        $text .= "CEO Escalation: " . ($this->config['ceo_escalation_enabled'] ? '✅ Enabled' : '❌ Disabled') . "\n";
        $text .= "Active Conflicts: " . count($this->activeConflicts) . "\n";
        $text .= "Resolution History: " . count($this->resolutionHistory) . "\n";

        return $text;
    }
}
