<?php

namespace App\AI\Governance;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class PlanetaryGovernanceLayer
{
    protected string $layerId;
    protected array $config;
    protected array $globalPolicies;
    protected array $civilizationTreaties;
    protected array $resourceAllocation;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const POLICY_TYPE_ECONOMIC = 'economic';
    public const POLICY_TYPE_ENVIRONMENTAL = 'environmental';
    public const POLICY_TYPE_TRADE = 'trade';
    public const POLICY_TYPE_SECURITY = 'security';

    public function __construct(array $config = [])
    {
        $this->layerId = uniqid('planetary_governance_', true);
        $this->config = array_merge([
            'governance_mode' => 'decentralized',
            'policy_update_frequency' => 86400,
        ], $config);
        $this->globalPolicies = [];
        $this->civilizationTreaties = [];
        $this->resourceAllocation = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
        $this->initializeDefaultPolicies();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getLayerId(): string
    {
        return $this->layerId;
    }

    protected function initializeDefaultPolicies(): void
    {
        $this->globalPolicies = [
            [
                'policy_id' => 'economic_stability',
                'type' => self::POLICY_TYPE_ECONOMIC,
                'name' => 'Global Economic Stability',
                'priority' => 10,
                'status' => 'active',
                'enacted_at' => Carbon::now()->toDateTimeString(),
            ],
            [
                'policy_id' => 'resource_conservation',
                'type' => self::POLICY_TYPE_ENVIRONMENTAL,
                'name' => 'Planetary Resource Conservation',
                'priority' => 9,
                'status' => 'active',
                'enacted_at' => Carbon::now()->toDateTimeString(),
            ],
            [
                'policy_id' => 'free_trade',
                'type' => self::POLICY_TYPE_TRADE,
                'name' => 'Inter-Civilization Free Trade',
                'priority' => 8,
                'status' => 'active',
                'enacted_at' => Carbon::now()->toDateTimeString(),
            ],
        ];
    }

    public function govern(array $civilizations, array $globalState): array
    {
        Log::info("[PlanetaryGovernanceLayer] Performing planetary governance", [
            'layer_id' => $this->layerId,
            'civilization_count' => count($civilizations),
        ]);

        $governanceResult = [
            'governance_id' => uniqid('governance_', true),
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        $governanceResult['policy_updates'] = $this->evaluatePolicies($civilizations, $globalState);
        $governanceResult['treaty_updates'] = $this->evaluateTreaties($civilizations);
        $governanceResult['resource_allocation'] = $this->allocateResources($civilizations, $globalState);
        $governanceResult['conflict_resolution'] = $this->resolveConflicts($civilizations);

        $this->updatedAt = Carbon::now();

        Log::info("[PlanetaryGovernanceLayer] Planetary governance complete", [
            'policy_updates' => count($governanceResult['policy_updates']),
            'treaty_updates' => count($governanceResult['treaty_updates']),
        ]);

        return $governanceResult;
    }

    protected function evaluatePolicies(array $civilizations, array $globalState): array
    {
        $updates = [];

        foreach ($this->globalPolicies as &$policy) {
            $effectiveness = $this->calculatePolicyEffectiveness($policy, $civilizations, $globalState);
            
            if ($effectiveness < 0.5) {
                $policy['status'] = 'reviewing';
                $updates[] = [
                    'policy_id' => $policy['policy_id'],
                    'action' => 'review',
                    'effectiveness' => $effectiveness,
                    'reason' => 'Policy effectiveness below threshold',
                ];
            }
        }

        return $updates;
    }

    protected function calculatePolicyEffectiveness(array $policy, array $civilizations, array $globalState): float
    {
        return 0.5 + (mt_rand(-30, 30) / 100);
    }

    protected function evaluateTreaties(array $civilizations): array
    {
        $updates = [];

        foreach ($this->civilizationTreaties as &$treaty) {
            $compliance = $this->calculateTreatyCompliance($treaty, $civilizations);
            
            if ($compliance < 0.7) {
                $treaty['status'] = 'violated';
                $updates[] = [
                    'treaty_id' => $treaty['treaty_id'],
                    'action' => 'sanction',
                    'compliance' => $compliance,
                ];
            }
        }

        return $updates;
    }

    protected function calculateTreatyCompliance(array $treaty, array $civilizations): float
    {
        return 0.8 + (mt_rand(-20, 20) / 100);
    }

    protected function allocateResources(array $civilizations, array $globalState): array
    {
        $allocation = [];
        $totalResources = $globalState['total_resources'] ?? 10000;
        
        foreach ($civilizations as $civId => $civ) {
            $share = $this->calculateResourceShare($civ, $civilizations);
            $allocation[$civId] = [
                'share' => $share,
                'amount' => $totalResources * $share,
            ];
        }

        $this->resourceAllocation = $allocation;
        return $allocation;
    }

    protected function calculateResourceShare($civ, array $civilizations): float
    {
        $power = $civ->calculatePower() ?? 1;
        $totalPower = array_sum(array_map(fn($c) => $c->calculatePower() ?? 1, $civilizations));
        return $totalPower > 0 ? $power / $totalPower : 1 / count($civilizations);
    }

    protected function resolveConflicts(array $civilizations): array
    {
        $resolutions = [];

        foreach ($civilizations as $civA) {
            foreach ($civilizations as $civB) {
                if ($civA->id === $civB->id) {
                    continue;
                }

                if (in_array($civB->id, $civA->enemies ?? [])) {
                    $resolution = $this->proposeConflictResolution($civA, $civB);
                    if ($resolution) {
                        $resolutions[] = $resolution;
                    }
                }
            }
        }

        return $resolutions;
    }

    protected function proposeConflictResolution($civA, $civB): ?array
    {
        if (mt_rand(0, 1) === 1) {
            return [
                'resolution_id' => uniqid('resolution_', true),
                'type' => 'mediation',
                'parties' => [$civA->id, $civB->id],
                'proposal' => 'Ceasefire and trade agreement',
                'timestamp' => Carbon::now()->toDateTimeString(),
            ];
        }
        return null;
    }

    public function toArray(): array
    {
        return [
            'layer_id' => $this->layerId,
            'config' => $this->config,
            'global_policies' => $this->globalPolicies,
            'treaty_count' => count($this->civilizationTreaties),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Planetary Governance Layer】\n";
        $text .= "Layer ID: {$this->layerId}\n";
        $text .= "Governance Mode: {$this->config['governance_mode']}\n";
        $text .= "Active Policies: " . count($this->globalPolicies) . "\n";
        $text .= "Active Treaties: " . count($this->civilizationTreaties) . "\n";

        return $text;
    }
}
