<?php

namespace App\AI\Civilization\Society;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class SocialStructureEngine
{
    protected string $engineId;
    protected array $config;
    protected array $agents;
    protected array $hierarchy;
    protected array $coalitions;
    protected array $trustNetwork;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const ROLE_LEADER = 'leader';
    public const ROLE_COORDINATOR = 'coordinator';
    public const ROLE_SPECIALIST = 'specialist';
    public const ROLE_WORKER = 'worker';

    public function __construct(array $config = [])
    {
        $this->engineId = uniqid('social_structure_', true);
        $this->config = array_merge([
            'auto_hierarchy_formation' => true,
            'trust_decay_rate' => 0.01,
            'coalition_formation_threshold' => 0.7,
            'optimization_interval' => 3600,
        ], $config);
        $this->agents = [];
        $this->hierarchy = [];
        $this->coalitions = [];
        $this->trustNetwork = [];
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

    public function registerAgent(string $agentId, array $agentData = []): array
    {
        Log::info("[SocialStructureEngine] Registering agent", [
            'engine_id' => $this->engineId,
            'agent_id' => $agentId,
        ]);

        $agent = array_merge([
            'agent_id' => $agentId,
            'registered_at' => Carbon::now()->toDateTimeString(),
            'role' => self::ROLE_WORKER,
            'influence' => 0.5,
            'reputation' => 0.5,
            'trust_score' => 0.5,
        ], $agentData);

        $this->agents[$agentId] = $agent;
        $this->initializeTrustScores($agentId);
        $this->updatedAt = Carbon::now();

        return $agent;
    }

    protected function initializeTrustScores(string $newAgentId): void
    {
        foreach ($this->agents as $agentId => $agent) {
            if ($agentId !== $newAgentId) {
                $this->trustNetwork[$newAgentId][$agentId] = 0.5;
                $this->trustNetwork[$agentId][$newAgentId] = 0.5;
            }
        }
    }

    public function formHierarchy(): array
    {
        Log::info("[SocialStructureEngine] Forming hierarchy", [
            'engine_id' => $this->engineId,
        ]);

        $sortedAgents = $this->agents;
        usort($sortedAgents, fn($a, $b) => ($b['influence'] * $b['reputation']) <=> ($a['influence'] * $a['reputation']));

        $hierarchy = [
            'hierarchy_id' => uniqid('hierarchy_', true),
            'formed_at' => Carbon::now()->toDateTimeString(),
            'levels' => [],
        ];

        if (count($sortedAgents) > 0) {
            $hierarchy['levels']['leader'] = [$sortedAgents[0]];
            $this->agents[$sortedAgents[0]['agent_id']]['role'] = self::ROLE_LEADER;
        }

        if (count($sortedAgents) > 1) {
            $coordinators = array_slice($sortedAgents, 1, min(3, count($sortedAgents) - 1));
            $hierarchy['levels']['coordinators'] = $coordinators;
            foreach ($coordinators as $coord) {
                $this->agents[$coord['agent_id']]['role'] = self::ROLE_COORDINATOR;
            }
        }

        if (count($sortedAgents) > 4) {
            $specialists = array_slice($sortedAgents, 4, min(5, count($sortedAgents) - 4));
            $hierarchy['levels']['specialists'] = $specialists;
            foreach ($specialists as $spec) {
                $this->agents[$spec['agent_id']]['role'] = self::ROLE_SPECIALIST;
            }
        }

        if (count($sortedAgents) > 9) {
            $workers = array_slice($sortedAgents, 9);
            $hierarchy['levels']['workers'] = $workers;
        }

        $this->hierarchy = $hierarchy;
        $this->updatedAt = Carbon::now();

        return $hierarchy;
    }

    public function assignInfluence(string $agentId, float $influence): array
    {
        if (!isset($this->agents[$agentId])) {
            return [
                'status' => 'error',
                'error' => 'Agent not found',
            ];
        }

        $oldInfluence = $this->agents[$agentId]['influence'];
        $this->agents[$agentId]['influence'] = max(0.0, min(1.0, $influence));

        if ($this->config['auto_hierarchy_formation']) {
            $this->formHierarchy();
        }

        $this->updatedAt = Carbon::now();

        return [
            'agent_id' => $agentId,
            'old_influence' => $oldInfluence,
            'new_influence' => $this->agents[$agentId]['influence'],
        ];
    }

    public function calculateTrust(string $agentA, string $agentB): float
    {
        if (!isset($this->trustNetwork[$agentA][$agentB])) {
            return 0.5;
        }
        return $this->trustNetwork[$agentA][$agentB];
    }

    public function updateTrust(string $agentA, string $agentB, float $delta): array
    {
        if (!isset($this->trustNetwork[$agentA])) {
            $this->trustNetwork[$agentA] = [];
        }

        $currentTrust = $this->trustNetwork[$agentA][$agentB] ?? 0.5;
        $newTrust = max(0.0, min(1.0, $currentTrust + $delta));
        $this->trustNetwork[$agentA][$agentB] = $newTrust;

        $this->agents[$agentA]['trust_score'] = $this->calculateAverageTrust($agentA);

        $this->updatedAt = Carbon::now();

        return [
            'agent_a' => $agentA,
            'agent_b' => $agentB,
            'old_trust' => $currentTrust,
            'new_trust' => $newTrust,
            'delta' => $delta,
        ];
    }

    protected function calculateAverageTrust(string $agentId): float
    {
        if (!isset($this->trustNetwork[$agentId])) {
            return 0.5;
        }

        $trustScores = array_values($this->trustNetwork[$agentId]);
        return !empty($trustScores) ? array_sum($trustScores) / count($trustScores) : 0.5;
    }

    public function detectCoalitions(): array
    {
        Log::info("[SocialStructureEngine] Detecting coalitions", [
            'engine_id' => $this->engineId,
        ]);

        $coalitions = [];

        foreach ($this->agents as $agentId => $agent) {
            $trustedAgents = [];
            foreach ($this->agents as $otherId => $other) {
                if ($agentId !== $otherId) {
                    $trust = $this->calculateTrust($agentId, $otherId);
                    if ($trust >= $this->config['coalition_formation_threshold']) {
                        $trustedAgents[] = $otherId;
                    }
                }
            }

            if (count($trustedAgents) >= 2) {
                $coalitionId = uniqid('coalition_', true);
                $coalitions[$coalitionId] = [
                    'coalition_id' => $coalitionId,
                    'founder' => $agentId,
                    'members' => array_merge([$agentId], $trustedAgents),
                    'size' => count($trustedAgents) + 1,
                    'detected_at' => Carbon::now()->toDateTimeString(),
                ];
            }
        }

        $this->coalitions = $coalitions;
        $this->updatedAt = Carbon::now();

        return $coalitions;
    }

    public function optimizeOrganization(): array
    {
        Log::info("[SocialStructureEngine] Optimizing organization", [
            'engine_id' => $this->engineId,
        ]);

        $optimization = [
            'optimization_id' => uniqid('opt_', true),
            'timestamp' => Carbon::now()->toDateTimeString(),
            'actions' => [],
        ];

        $hierarchy = $this->formHierarchy();
        $optimization['actions'][] = 'hierarchy_reformed';

        $coalitions = $this->detectCoalitions();
        $optimization['actions'][] = 'coalitions_updated';

        $optimization['resulting_hierarchy'] = $hierarchy;
        $optimization['resulting_coalitions'] = $coalitions;

        $this->updatedAt = Carbon::now();

        return $optimization;
    }

    public function getAgents(): array
    {
        return $this->agents;
    }

    public function getHierarchy(): array
    {
        return $this->hierarchy;
    }

    public function getCoalitions(): array
    {
        return $this->coalitions;
    }

    public function getTrustNetwork(): array
    {
        return $this->trustNetwork;
    }

    public function toArray(): array
    {
        return [
            'engine_id' => $this->engineId,
            'config' => $this->config,
            'agents_count' => count($this->agents),
            'coalitions_count' => count($this->coalitions),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Social Structure Engine】\n";
        $text .= "Engine ID: {$this->engineId}\n";
        $text .= "Agents: " . count($this->agents) . "\n";
        $text .= "Hierarchy Formed: " . (!empty($this->hierarchy) ? '✅ Yes' : '❌ No') . "\n";
        $text .= "Coalitions: " . count($this->coalitions) . "\n";
        $text .= "Auto Hierarchy: " . ($this->config['auto_hierarchy_formation'] ? '✅ Enabled' : '❌ Disabled') . "\n";
        $text .= "🌌 Purpose: AI forms social structure - alliances, factions, power centers, trust networks\n";

        return $text;
    }
}
