<?php

namespace App\AI\Reality\Intervention;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class InterventionPlanner
{
    protected string $plannerId;
    protected array $config;
    protected array $planHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->plannerId = uniqid('intervention_', true);
        $this->config = array_merge([
            'max_paths' => 5,
            'risk_tolerance' => 0.3,
            'optimization_objective' => 'stability',
        ], $config);
        $this->planHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getPlannerId(): string
    {
        return $this->plannerId;
    }

    public function plan(array $state, array $causality, array $constraints): array
    {
        Log::info("[InterventionPlanner] Starting intervention planning", [
            'planner_id' => $this->plannerId,
        ]);

        $plan = [
            'plan_id' => uniqid('plan_', true),
            'planned_at' => Carbon::now()->toDateTimeString(),
            'paths' => [],
            'risk_paths' => [],
            'recommended_path' => null,
            'expected_outcomes' => [],
        ];

        $plan['paths'] = $this->generateInterventionPaths($state, $causality, $constraints);
        $plan['risk_paths'] = $this->identifyRiskPaths($state, $causality, $constraints);
        $plan['recommended_path'] = $this->selectRecommendedPath($plan['paths'], $plan['risk_paths']);
        $plan['expected_outcomes'] = $this->projectOutcomes($state, $plan['recommended_path']);

        $this->planHistory[] = $plan;
        $this->updatedAt = Carbon::now();

        Log::info("[InterventionPlanner] Intervention planning complete", [
            'plan_id' => $plan['plan_id'],
            'paths_count' => count($plan['paths']),
            'risk_paths_count' => count($plan['risk_paths']),
            'recommended_path' => $plan['recommended_path']['id'] ?? null,
        ]);

        return $plan;
    }

    protected function generateInterventionPaths(array $state, array $causality, array $constraints): array
    {
        $paths = [];

        $capitalVelocity = $state['capital_layer']['capital_velocity'] ?? 1.0;
        if ($capitalVelocity < 0.8) {
            $paths[] = [
                'id' => 'optimize_capital_distribution',
                'name' => 'Optimize Capital Distribution',
                'description' => 'Redistribute capital to improve velocity',
                'type' => 'capital',
                'priority' => 'high',
                'expected_impact' => 0.3,
                'risk_level' => 0.2,
                'actions' => [
                    'inject_liquidity_to_key_sectors',
                    'reduce_capital_reserve_requirements',
                    'stimulate_inter_region_trade',
                ],
            ];
        }

        $supplyChainRisk = $state['risk_layer']['supply_chain_risk'] ?? 0.15;
        if ($supplyChainRisk > 0.3) {
            $paths[] = [
                'id' => 'stabilize_supply_chain',
                'name' => 'Stabilize Supply Chain',
                'description' => 'Diversify suppliers and build buffers',
                'type' => 'supply',
                'priority' => 'high',
                'expected_impact' => 0.25,
                'risk_level' => 0.15,
                'actions' => [
                    'diversify_supplier_base',
                    'build_strategic_inventories',
                    'improve_logistics_efficiency',
                ],
            ];
        }

        $techIntensity = $state['industrial_layer']['tech_intensity'] ?? 0.3;
        if ($techIntensity < 0.4) {
            $paths[] = [
                'id' => 'accelerate_industry_shift',
                'name' => 'Accelerate Industry Shift',
                'description' => 'Push industries toward higher tech intensity',
                'type' => 'industrial',
                'priority' => 'medium',
                'expected_impact' => 0.2,
                'risk_level' => 0.25,
                'actions' => [
                    'incentivize_rnd_spending',
                    'facilitate_tech_adoption',
                    'support_innovation_ecosystems',
                ],
            ];
        }

        $resourceScarcity = $state['resource_layer']['resource_scarcity'] ?? 0.1;
        if ($resourceScarcity > 0.2) {
            $paths[] = [
                'id' => 'resource_allocation_optimization',
                'name' => 'Optimize Resource Allocation',
                'description' => 'Reallocate resources to critical sectors',
                'type' => 'resource',
                'priority' => 'high',
                'expected_impact' => 0.35,
                'risk_level' => 0.3,
                'actions' => [
                    'prioritize_critical_industries',
                    'implement_resource_ratios',
                    'develop_substitute_materials',
                ],
            ];
        }

        $paths[] = [
            'id' => 'maintain_equilibrium',
            'name' => 'Maintain Equilibrium',
            'description' => 'Minimal intervention - let market self-correct',
            'type' => 'passive',
            'priority' => 'low',
            'expected_impact' => 0.05,
            'risk_level' => 0.1,
            'actions' => [
                'monitor_market_signals',
                'maintain_current_policies',
                'provide_transparency',
            ],
        ];

        return array_slice($paths, 0, $this->config['max_paths']);
    }

    protected function identifyRiskPaths(array $state, array $causality, array $constraints): array
    {
        $risks = [];

        $systemicRisk = $state['risk_layer']['systemic_risk'] ?? 0.1;
        if ($systemicRisk > 0.4) {
            $risks[] = [
                'id' => 'market_collapse_scenario',
                'name' => 'Market Collapse Scenario',
                'description' => 'Systemic risk triggers market collapse',
                'probability' => 0.6,
                'impact' => 'critical',
                'mitigation' => 'Inject emergency liquidity',
            ];
        }

        $capitalVelocity = $state['capital_layer']['capital_velocity'] ?? 1.0;
        if ($capitalVelocity < 0.5) {
            $risks[] = [
                'id' => 'liquidity_crisis_scenario',
                'name' => 'Liquidity Crisis Scenario',
                'description' => 'Capital seizes up causing liquidity crisis',
                'probability' => 0.5,
                'impact' => 'high',
                'mitigation' => 'Emergency liquidity injection',
            ];
        }

        $resourceScarcity = $state['resource_layer']['resource_scarcity'] ?? 0.1;
        if ($resourceScarcity > 0.5) {
            $risks[] = [
                'id' => 'resource_shock_scenario',
                'name' => 'Resource Shock Scenario',
                'description' => 'Critical resource depletion causes shock',
                'probability' => 0.7,
                'impact' => 'critical',
                'mitigation' => 'Emergency resource allocation',
            ];
        }

        return $risks;
    }

    protected function selectRecommendedPath(array $paths, array $riskPaths): ?array
    {
        if (empty($paths)) {
            return null;
        }

        $objective = $this->config['optimization_objective'];
        $riskTolerance = $this->config['risk_tolerance'];

        $scoredPaths = array_map(function ($path) use ($objective, $riskTolerance) {
            $score = 0;

            if ($objective === 'stability') {
                $score = (1 - $path['risk_level']) * 0.6 + $path['expected_impact'] * 0.4;
            } elseif ($objective === 'growth') {
                $score = $path['expected_impact'] * 0.7 + (1 - $path['risk_level']) * 0.3;
            } else {
                $score = $path['expected_impact'] * 0.5 + (1 - $path['risk_level']) * 0.5;
            }

            if ($path['risk_level'] > $riskTolerance) {
                $score *= 0.5;
            }

            return array_merge($path, ['score' => $score]);
        }, $paths);

        usort($scoredPaths, function ($a, $b) {
            return $b['score'] <=> $a['score'];
        });

        return $scoredPaths[0] ?? null;
    }

    protected function projectOutcomes(array $state, ?array $recommendedPath): array
    {
        if (!$recommendedPath) {
            return [];
        }

        return [
            'short_term' => [
                'timeframe' => '1-3 months',
                'expected_gdp_impact' => $recommendedPath['expected_impact'] * 0.5,
                'risk_reduction' => $recommendedPath['risk_level'] * 0.3,
            ],
            'medium_term' => [
                'timeframe' => '3-12 months',
                'expected_gdp_impact' => $recommendedPath['expected_impact'],
                'risk_reduction' => $recommendedPath['risk_level'] * 0.6,
            ],
            'long_term' => [
                'timeframe' => '1-5 years',
                'expected_gdp_impact' => $recommendedPath['expected_impact'] * 1.5,
                'risk_reduction' => $recommendedPath['risk_level'] * 0.9,
            ],
        ];
    }

    public function getPlanHistory(): array
    {
        return $this->planHistory;
    }

    public function getLatestPlan(): ?array
    {
        return end($this->planHistory) ?: null;
    }

    public function toArray(): array
    {
        return [
            'planner_id' => $this->plannerId,
            'config' => $this->config,
            'plan_history_count' => count($this->planHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Intervention Planner】\n";
        $text .= "Planner ID: {$this->plannerId}\n";
        $text .= "Plan History: " . count($this->planHistory) . "\n";

        $latest = $this->getLatestPlan();
        if ($latest) {
            $text .= "\nLatest Plan:\n";
            $text .= "  Paths: " . count($latest['paths']) . "\n";
            $text .= "  Risk Paths: " . count($latest['risk_paths']) . "\n";
            if ($latest['recommended_path']) {
                $text .= "  Recommended: " . $latest['recommended_path']['name'] . "\n";
            }
        }

        return $text;
    }
}
