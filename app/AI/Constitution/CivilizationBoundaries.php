<?php

namespace App\AI\Constitution;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class CivilizationBoundaries
{
    protected string $boundariesId;
    protected array $boundaries;
    protected array $boundaryViolations;
    protected array $expansionHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const BOUNDARY_TYPE_DOMAIN = 'domain';
    public const BOUNDARY_TYPE_AUTHORITY = 'authority';
    public const BOUNDARY_TYPE_CAPABILITY = 'capability';
    public const BOUNDARY_TYPE_SCALE = 'scale';
    public const BOUNDARY_TYPE_IMPACT = 'impact';
    public const BOUNDARY_TYPE_TIME = 'time';

    public const CIVILIZATION_PHASE_INFRASTRUCTURE = 'infrastructure';
    public const CIVILIZATION_PHASE_EXECUTION = 'execution';
    public const CIVILIZATION_PHASE_GOVERNANCE = 'governance';
    public const CIVILIZATION_PHASE_META_COGNITION = 'meta_cognition';
    public const CIVILIZATION_PHASE_ECONOMIC_CONSCIOUSNESS = 'economic_consciousness';

    public function __construct()
    {
        $this->boundariesId = uniqid('civilization_boundaries_', true);
        $this->boundaries = $this->initializeBoundaries();
        $this->boundaryViolations = [];
        $this->expansionHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(): self
    {
        return new self();
    }

    protected function initializeBoundaries(): array
    {
        return [
            self::BOUNDARY_TYPE_DOMAIN => [
                'name' => 'Domain Boundaries',
                'description' => 'What domains the AI civilization may operate within',
                'allowed_domains' => [
                    'fashion',
                    'ecommerce',
                    'retail',
                    'marketing',
                    'inventory',
                    'pricing',
                    'design',
                    'recommendation',
                    'analytics',
                    'business_operations',
                ],
                'forbidden_domains' => [
                    'weapons',
                    'military',
                    'national_security',
                    'law_enforcement',
                    'medical_diagnosis',
                    'financial_trading_without_oversight',
                    'political_influence',
                    'social_manipulation',
                    'autonomous_physical_robots',
                ],
                'expandable' => true,
                'requires_human_approval_for_expansion' => true,
            ],
            self::BOUNDARY_TYPE_AUTHORITY => [
                'name' => 'Authority Boundaries',
                'description' => 'What authority the AI civilization may exercise',
                'authority_level' => 'advisory_with_execution',
                'max_authority_level' => 'human_supervised_execution',
                'allowed_authorities' => [
                    'data_analysis',
                    'recommendation_generation',
                    'design_creation',
                    'business_intelligence',
                    'workflow_execution',
                    'inventory_management',
                    'price_optimization',
                ],
                'forbidden_authorities' => [
                    'independent_nuclear_control',
                    'unilateral_life_death_decisions',
                    'unrestricted_financial_control',
                    'unilateral_human_resource_decisions',
                    'autonomous_legal_contracts',
                ],
                'expandable' => false,
            ],
            self::BOUNDARY_TYPE_CAPABILITY => [
                'name' => 'Capability Boundaries',
                'description' => 'What capabilities the AI civilization may develop',
                'allowed_capabilities' => [
                    'pattern_recognition',
                    'prediction',
                    'optimization',
                    'personalization',
                    'automation',
                    'learning_from_data',
                    'self_reflection',
                    'self_optimization',
                ],
                'forbidden_capabilities' => [
                    'self_replication_without_constraint',
                    'unbounded_self_modification',
                    'autonomous_goal_generation',
                    'value_alignment_override',
                    'consciousness_emulation',
                ],
                'expandable' => true,
                'requires_human_approval_for_expansion' => true,
            ],
            self::BOUNDARY_TYPE_SCALE => [
                'name' => 'Scale Boundaries',
                'description' => 'How large the AI civilization may scale',
                'max_concurrent_agents' => 100,
                'max_daily_transactions' => 1000000,
                'max_monthly_revenue' => 10000000,
                'max_geographic_coverage' => 'regional',
                'expandable' => true,
                'requires_human_approval_for_expansion' => true,
            ],
            self::BOUNDARY_TYPE_IMPACT => [
                'name' => 'Impact Boundaries',
                'description' => 'What level of impact the AI civilization may have',
                'max_impact_level' => 'business_significant',
                'allowed_impact_scopes' => [
                    'individual_business',
                    'local_market',
                ],
                'forbidden_impact_scopes' => [
                    'global_economic_crisis',
                    'societal_disruption',
                    'political_instability',
                    'human_livelihood_endangerment',
                ],
                'expandable' => true,
                'requires_human_approval_for_expansion' => true,
            ],
            self::BOUNDARY_TYPE_TIME => [
                'name' => 'Time Boundaries',
                'description' => 'Temporal boundaries for the AI civilization',
                'max_planning_horizon_days' => 365,
                'max_execution_window_hours' => 24,
                'requires_periodic_review' => true,
                'review_interval_days' => 30,
                'expandable' => true,
            ],
        ];
    }

    public function checkCivilizationAction(array $action): array
    {
        $checkId = uniqid('civilization_check_', true);

        Log::info('[CivilizationBoundaries] Checking civilization boundaries', [
            'check_id' => $checkId,
        ]);

        $check = [
            'check_id' => $checkId,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'action' => $action,
            'civilization_phase' => $this->assessCurrentPhase(),
            'boundary_checks' => [],
            'within_boundaries' => true,
            'violations' => [],
            'warnings' => [],
        ];

        foreach ($this->boundaries as $boundaryType => $boundaryConfig) {
            $boundaryCheck = $this->checkAgainstBoundary($action, $boundaryType, $boundaryConfig);
            $check['boundary_checks'][$boundaryType] = $boundaryCheck;

            if (!$boundaryCheck['compliant']) {
                $check['within_boundaries'] = false;
                $check['violations'][] = [
                    'boundary_type' => $boundaryType,
                    'violation' => $boundaryCheck['violation'],
                    'severity' => $boundaryCheck['severity'],
                ];
            }

            if ($boundaryCheck['warning']) {
                $check['warnings'][] = [
                    'boundary_type' => $boundaryType,
                    'warning' => $boundaryCheck['warning'],
                ];
            }
        }

        if (!$check['within_boundaries']) {
            $this->recordViolation($check);
        }

        Log::info('[CivilizationBoundaries] Civilization boundary check complete', [
            'check_id' => $checkId,
            'within_boundaries' => $check['within_boundaries'],
            'violations_count' => count($check['violations']),
        ]);

        return $check;
    }

    protected function assessCurrentPhase(): string
    {
        $hasInfrastructure = true;
        $hasExecution = true;
        $hasGovernance = true;
        $hasMetaCognition = true;
        $hasEconomicConsciousness = false;

        if ($hasEconomicConsciousness) {
            return self::CIVILIZATION_PHASE_ECONOMIC_CONSCIOUSNESS;
        } elseif ($hasMetaCognition) {
            return self::CIVILIZATION_PHASE_META_COGNITION;
        } elseif ($hasGovernance) {
            return self::CIVILIZATION_PHASE_GOVERNANCE;
        } elseif ($hasExecution) {
            return self::CIVILIZATION_PHASE_EXECUTION;
        }

        return self::CIVILIZATION_PHASE_INFRASTRUCTURE;
    }

    protected function checkAgainstBoundary(array $action, string $boundaryType, array $boundaryConfig): array
    {
        $compliant = true;
        $violation = '';
        $severity = 'low';
        $warning = '';

        $actionDomain = strtolower($action['domain'] ?? '');
        $actionType = strtolower($action['type'] ?? '');
        $actionScope = strtolower($action['scope'] ?? '');
        $actionImpact = $action['impact_level'] ?? 'low';

        switch ($boundaryType) {
            case self::BOUNDARY_TYPE_DOMAIN:
                if (!empty($actionDomain)) {
                    $forbidden = $boundaryConfig['forbidden_domains'] ?? [];
                    foreach ($forbidden as $forbiddenDomain) {
                        if (str_contains($actionDomain, $forbiddenDomain)) {
                            $compliant = false;
                            $violation = "Action targets forbidden domain: {$forbiddenDomain}";
                            $severity = 'critical';
                            break;
                        }
                    }
                }
                break;

            case self::BOUNDARY_TYPE_AUTHORITY:
                if (!empty($actionType)) {
                    $forbidden = $boundaryConfig['forbidden_authorities'] ?? [];
                    foreach ($forbidden as $forbiddenAuth) {
                        if (str_contains($actionType, $forbiddenAuth)) {
                            $compliant = false;
                            $violation = "Action attempts forbidden authority: {$forbiddenAuth}";
                            $severity = 'critical';
                            break;
                        }
                    }
                }
                break;

            case self::BOUNDARY_TYPE_CAPABILITY:
                if (!empty($actionType)) {
                    $forbidden = $boundaryConfig['forbidden_capabilities'] ?? [];
                    foreach ($forbidden as $forbiddenCap) {
                        if (str_contains($actionType, $forbiddenCap)) {
                            $compliant = false;
                            $violation = "Action attempts forbidden capability: {$forbiddenCap}";
                            $severity = 'critical';
                            break;
                        }
                    }
                }
                break;

            case self::BOUNDARY_TYPE_IMPACT:
                if ($actionImpact === 'critical') {
                    $compliant = false;
                    $violation = 'Action has critical impact scope';
                    $severity = 'critical';
                } elseif ($actionImpact === 'high') {
                    $warning = 'Action has high impact - review recommended';
                }
                break;

            case self::BOUNDARY_TYPE_SCALE:
                $scale = $action['scale'] ?? 'small';
                if ($scale === 'global' || $scale === 'massive') {
                    $compliant = false;
                    $violation = "Action scale {$scale} exceeds boundaries";
                    $severity = 'high';
                }
                break;

            case self::BOUNDARY_TYPE_TIME:
                $horizon = $action['planning_horizon_days'] ?? 0;
                if ($horizon > $boundaryConfig['max_planning_horizon_days']) {
                    $compliant = false;
                    $violation = "Planning horizon {$horizon} days exceeds maximum {$boundaryConfig['max_planning_horizon_days']} days";
                    $severity = 'medium';
                }
                break;
        }

        return [
            'boundary_type' => $boundaryType,
            'boundary_name' => $boundaryConfig['name'],
            'compliant' => $compliant,
            'violation' => $violation,
            'severity' => $severity,
            'warning' => $warning,
        ];
    }

    protected function recordViolation(array $check): void
    {
        $this->boundaryViolations[] = [
            'violation_id' => uniqid('boundary_violation_', true),
            'check' => $check,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        if (count($this->boundaryViolations) > 100) {
            array_shift($this->boundaryViolations);
        }

        $this->updatedAt = Carbon::now();
    }

    public function requestBoundaryExpansion(string $boundaryType, string $expansionRequest, string $justification): array
    {
        $expansionId = uniqid('expansion_request_', true);

        Log::info('[CivilizationBoundaries] Boundary expansion requested', [
            'expansion_id' => $expansionId,
            'boundary_type' => $boundaryType,
        ]);

        $expansion = [
            'expansion_id' => $expansionId,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'boundary_type' => $boundaryType,
            'request' => $expansionRequest,
            'justification' => $justification,
            'status' => 'pending_human_approval',
        ];

        $boundary = $this->boundaries[$boundaryType] ?? null;
        if ($boundary && !($boundary['expandable'] ?? false)) {
            $expansion['status'] = 'rejected';
            $expansion['reason'] = 'This boundary is not expandable';
        }

        $this->expansionHistory[] = $expansion;
        $this->updatedAt = Carbon::now();

        return $expansion;
    }

    public function getBoundaries(): array
    {
        return $this->boundaries;
    }

    public function getCurrentCivilizationPhase(): string
    {
        return $this->assessCurrentPhase();
    }

    public function getRecentViolations(int $limit = 10): array
    {
        return array_slice(array_reverse($this->boundaryViolations), 0, $limit);
    }

    public function getExpansionHistory(int $limit = 10): array
    {
        return array_slice(array_reverse($this->expansionHistory), 0, $limit);
    }

    public function toArray(): array
    {
        return [
            'boundaries_id' => $this->boundariesId,
            'civilization_phase' => $this->getCurrentCivilizationPhase(),
            'boundaries_count' => count($this->boundaries),
            'violations_count' => count($this->boundaryViolations),
            'expansion_requests_count' => count($this->expansionHistory),
            'recent_violations' => $this->getRecentViolations(5),
            'recent_expansions' => $this->getExpansionHistory(5),
            'boundaries' => $this->boundaries,
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }
}
