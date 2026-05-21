<?php

namespace App\AI\Planetary;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class PlanetaryRiskMatrix
{
    protected string $matrixId;
    protected array $config;
    protected array $riskCategories;
    protected array $riskHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const RISK_ECONOMIC = 'economic';
    public const RISK_ENERGY = 'energy';
    public const RISK_WAR = 'war';
    public const RISK_AI = 'ai';
    public const RISK_CLIMATE = 'climate';
    public const RISK_POPULATION = 'population';
    public const RISK_CIVILIZATION_COLLAPSE = 'civilization_collapse';

    public function __construct(array $config = [])
    {
        $this->matrixId = uniqid('planetary_risk_', true);
        $this->config = array_merge([
            'risk_threshold_critical' => 0.7,
            'risk_threshold_high' => 0.5,
            'update_frequency' => 3600,
        ], $config);
        $this->riskCategories = $this->initializeRiskCategories();
        $this->riskHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getMatrixId(): string
    {
        return $this->matrixId;
    }

    protected function initializeRiskCategories(): array
    {
        return [
            self::RISK_ECONOMIC => [
                'name' => 'Economic Risk',
                'score' => 0.35,
                'trend' => 'stable',
                'factors' => [],
            ],
            self::RISK_ENERGY => [
                'name' => 'Energy Risk',
                'score' => 0.30,
                'trend' => 'stable',
                'factors' => [],
            ],
            self::RISK_WAR => [
                'name' => 'War Risk',
                'score' => 0.25,
                'trend' => 'stable',
                'factors' => [],
            ],
            self::RISK_AI => [
                'name' => 'AI Risk',
                'score' => 0.20,
                'trend' => 'increasing',
                'factors' => [],
            ],
            self::RISK_CLIMATE => [
                'name' => 'Climate Risk',
                'score' => 0.45,
                'trend' => 'increasing',
                'factors' => [],
            ],
            self::RISK_POPULATION => [
                'name' => 'Population Risk',
                'score' => 0.15,
                'trend' => 'stable',
                'factors' => [],
            ],
            self::RISK_CIVILIZATION_COLLAPSE => [
                'name' => 'Civilization Collapse Risk',
                'score' => 0.10,
                'trend' => 'stable',
                'factors' => [],
            ],
        ];
    }

    public function calculate(array $planetaryState): array
    {
        Log::info("[PlanetaryRiskMatrix] Calculating planetary risk matrix", [
            'matrix_id' => $this->matrixId,
        ]);

        $calculation = [
            'calculation_id' => uniqid('risk_calc_', true),
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        $this->updateEconomicRisk($planetaryState);
        $this->updateEnergyRisk($planetaryState);
        $this->updateWarRisk($planetaryState);
        $this->updateAIRisk($planetaryState);
        $this->updateClimateRisk($planetaryState);
        $this->updatePopulationRisk($planetaryState);
        $this->updateCivilizationCollapseRisk();

        $calculation['risk_matrix'] = $this->riskCategories;
        $calculation['overall_risk_score'] = $this->calculateOverallRisk();
        $calculation['critical_risks'] = $this->identifyCriticalRisks();
        $calculation['high_risks'] = $this->identifyHighRisks();
        $calculation['risk_mitigation_recommendations'] = $this->generateMitigationRecommendations();

        $this->riskHistory[] = $calculation;
        $this->updatedAt = Carbon::now();

        Log::info("[PlanetaryRiskMatrix] Planetary risk matrix calculation complete", [
            'overall_risk_score' => $calculation['overall_risk_score'],
            'critical_risks' => count($calculation['critical_risks']),
        ]);

        return $calculation;
    }

    protected function updateEconomicRisk(array $planetaryState): void
    {
        $gdp = $planetaryState['gdp'] ?? 105.0;
        $stability = $planetaryState['stability'] ?? 0.75;
        
        $this->riskCategories[self::RISK_ECONOMIC]['score'] = 0.35 + (1 - $stability) * 0.3;
        $this->riskCategories[self::RISK_ECONOMIC]['factors'] = [
            'gdp_volatility' => 0.2,
            'inflation_pressure' => 0.3,
            'debt_levels' => 0.25,
            'unemployment' => 0.25,
        ];
    }

    protected function updateEnergyRisk(array $planetaryState): void
    {
        $resources = $planetaryState['resources'] ?? [];
        $energySupply = $resources['energy'] ?? 1.0;
        
        $this->riskCategories[self::RISK_ENERGY]['score'] = 0.30 + (1 - $energySupply) * 0.4;
        $this->riskCategories[self::RISK_ENERGY]['factors'] = [
            'fossil_dependency' => 0.4,
            'grid_stability' => 0.3,
            'renewable_transition' => 0.3,
        ];
    }

    protected function updateWarRisk(array $planetaryState): void
    {
        $this->riskCategories[self::RISK_WAR]['score'] = 0.25 + (mt_rand(-10, 15) / 100);
        $this->riskCategories[self::RISK_WAR]['factors'] = [
            'geopolitical_tension' => 0.35,
            'nuclear_proliferation' => 0.25,
            'resource_competition' => 0.25,
            'ideological_conflict' => 0.15,
        ];
    }

    protected function updateAIRisk(array $planetaryState): void
    {
        $this->riskCategories[self::RISK_AI]['score'] = 0.20 + (mt_rand(0, 15) / 100);
        $this->riskCategories[self::RISK_AI]['factors'] = [
            'alignment_risk' => 0.35,
            'power_concentration' => 0.30,
            'automation_impact' => 0.20,
            'misuse_potential' => 0.15,
        ];
    }

    protected function updateClimateRisk(array $planetaryState): void
    {
        $resources = $planetaryState['resources'] ?? [];
        $this->riskCategories[self::RISK_CLIMATE]['score'] = 0.45 + (mt_rand(0, 10) / 100);
        $this->riskCategories[self::RISK_CLIMATE]['factors'] = [
            'temperature_rise' => 0.30,
            'extreme_weather' => 0.25,
            'sea_level_rise' => 0.20,
            'biodiversity_loss' => 0.25,
        ];
    }

    protected function updatePopulationRisk(array $planetaryState): void
    {
        $population = $planetaryState['population'] ?? 8.1;
        $this->riskCategories[self::RISK_POPULATION]['score'] = 0.15 + (mt_rand(-5, 10) / 100);
        $this->riskCategories[self::RISK_POPULATION]['factors'] = [
            'overpopulation' => 0.30,
            'aging_society' => 0.25,
            'migration_pressure' => 0.25,
            'resource_strain' => 0.20,
        ];
    }

    protected function updateCivilizationCollapseRisk(): void
    {
        $otherRisks = array_filter($this->riskCategories, fn($key) => $key !== self::RISK_CIVILIZATION_COLLAPSE, ARRAY_FILTER_USE_KEY);
        $avgRisk = array_sum(array_column($otherRisks, 'score')) / count($otherRisks);
        
        $this->riskCategories[self::RISK_CIVILIZATION_COLLAPSE]['score'] = max(0.05, $avgRisk * 0.3);
        $this->riskCategories[self::RISK_CIVILIZATION_COLLAPSE]['factors'] = [
            'systemic_fragility' => 0.35,
            'cascade_risk' => 0.30,
            'response_capacity' => 0.20,
            'social_cohesion' => 0.15,
        ];
    }

    protected function calculateOverallRisk(): float
    {
        $weights = [
            self::RISK_ECONOMIC => 0.15,
            self::RISK_ENERGY => 0.15,
            self::RISK_WAR => 0.15,
            self::RISK_AI => 0.10,
            self::RISK_CLIMATE => 0.20,
            self::RISK_POPULATION => 0.10,
            self::RISK_CIVILIZATION_COLLAPSE => 0.15,
        ];

        $overallRisk = 0;
        foreach ($this->riskCategories as $key => $risk) {
            $overallRisk += $risk['score'] * ($weights[$key] ?? 0.1);
        }

        return $overallRisk;
    }

    protected function identifyCriticalRisks(): array
    {
        $critical = [];
        foreach ($this->riskCategories as $key => $risk) {
            if ($risk['score'] >= $this->config['risk_threshold_critical']) {
                $critical[] = [
                    'type' => $key,
                    'name' => $risk['name'],
                    'score' => $risk['score'],
                ];
            }
        }
        return $critical;
    }

    protected function identifyHighRisks(): array
    {
        $high = [];
        foreach ($this->riskCategories as $key => $risk) {
            if ($risk['score'] >= $this->config['risk_threshold_high'] && $risk['score'] < $this->config['risk_threshold_critical']) {
                $high[] = [
                    'type' => $key,
                    'name' => $risk['name'],
                    'score' => $risk['score'],
                ];
            }
        }
        return $high;
    }

    protected function generateMitigationRecommendations(): array
    {
        $recommendations = [];
        $criticalRisks = $this->identifyCriticalRisks();
        $highRisks = $this->identifyHighRisks();

        foreach ($criticalRisks as $risk) {
            $recommendations[] = [
                'risk_type' => $risk['type'],
                'priority' => 'critical',
                'action' => 'emergency_mitigation',
                'reason' => "Critical risk: {$risk['name']}",
            ];
        }

        foreach ($highRisks as $risk) {
            $recommendations[] = [
                'risk_type' => $risk['type'],
                'priority' => 'high',
                'action' => 'proactive_mitigation',
                'reason' => "High risk: {$risk['name']}",
            ];
        }

        return $recommendations;
    }

    public function toArray(): array
    {
        return [
            'matrix_id' => $this->matrixId,
            'config' => $this->config,
            'risk_categories' => $this->riskCategories,
            'risk_history_count' => count($this->riskHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $overallRisk = $this->calculateOverallRisk();
        $text = "【Planetary Risk Matrix】\n";
        $text .= "Matrix ID: {$this->matrixId}\n";
        $text .= "Overall Risk Score: " . number_format($overallRisk * 100, 1) . "%\n";
        $text .= "Critical Risks: " . count($this->identifyCriticalRisks()) . "\n";
        $text .= "High Risks: " . count($this->identifyHighRisks()) . "\n";
        $text .= "Risk Categories:\n";
        
        foreach ($this->riskCategories as $key => $risk) {
            $status = $risk['score'] >= $this->config['risk_threshold_critical'] ? '🔴' : 
                      ($risk['score'] >= $this->config['risk_threshold_high'] ? '🟡' : '🟢');
            $text .= "  {$status} {$risk['name']}: " . number_format($risk['score'] * 100, 1) . "%\n";
        }

        return $text;
    }
}
