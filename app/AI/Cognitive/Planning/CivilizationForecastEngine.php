<?php

namespace App\AI\Cognitive\Planning;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class CivilizationForecastEngine
{
    protected string $engineId;
    protected array $config;
    protected array $simulations;
    protected array $forecastHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const SIMULATION_MONTE_CARLO = 'monte_carlo';
    public const SIMULATION_SYSTEM_DYNAMICS = 'system_dynamics';
    public const SIMULATION_AGENT_BASED = 'agent_based';

    public function __construct(array $config = [])
    {
        $this->engineId = uniqid('civilization_forecast_', true);
        $this->config = array_merge([
            'simulation_type' => self::SIMULATION_MONTE_CARLO,
            'simulation_runs' => 1000,
            'forecast_years' => 100,
            'enable_uncertainty' => true,
        ], $config);
        $this->simulations = [];
        $this->forecastHistory = [];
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

    public function runForecast(array $initialConditions = []): array
    {
        Log::info("[CivilizationForecastEngine] Running civilization forecast", [
            'engine_id' => $this->engineId,
        ]);

        $forecast = [
            'forecast_id' => uniqid('forecast_', true),
            'started_at' => Carbon::now()->toDateTimeString(),
            'initial_conditions' => $initialConditions,
            'simulation_type' => $this->config['simulation_type'],
            'simulation_runs' => $this->config['simulation_runs'],
        ];

        $forecast['trajectories'] = $this->generateTrajectories();
        $forecast['aggregate_statistics'] = $this->calculateAggregateStatistics($forecast['trajectories']);
        $forecast['key_milestones'] = $this->identifyKeyMilestones($forecast['trajectories']);
        $forecast['critical_thresholds'] = $this->identifyCriticalThresholds($forecast['trajectories']);
        $forecast['recommendations'] = $this->generateRecommendations($forecast);

        $forecast['completed_at'] = Carbon::now()->toDateTimeString();

        $this->forecastHistory[] = $forecast;
        $this->updatedAt = Carbon::now();

        Log::info("[CivilizationForecastEngine] Forecast complete", [
            'forecast_id' => $forecast['forecast_id'],
            'trajectories' => count($forecast['trajectories']),
        ]);

        return $forecast;
    }

    protected function generateTrajectories(): array
    {
        $trajectories = [];

        for ($i = 0; $i < $this->config['simulation_runs']; $i++) {
            $trajectory = $this->generateSingleTrajectory();
            $trajectories[] = $trajectory;
        }

        return $trajectories;
    }

    protected function generateSingleTrajectory(): array
    {
        $trajectory = [
            'trajectory_id' => uniqid('trajectory_', true),
            'years' => [],
            'outcome' => null,
        ];

        $currentState = [
            'gdp' => 100,
            'population' => 8,
            'technology' => 50,
            'environment' => 70,
            'stability' => 80,
        ];

        for ($year = 1; $year <= $this->config['forecast_years']; $year++) {
            $currentState = $this->simulateYear($currentState, $year);
            $trajectory['years'][$year] = $currentState;
        }

        $trajectory['outcome'] = $this->evaluateOutcome($currentState);

        return $trajectory;
    }

    protected function simulateYear(array $state, int $year): array
    {
        $growthFactor = 1 + (mt_rand(-20, 40) / 1000);
        $techFactor = 1 + (mt_rand(-10, 30) / 1000);
        $envFactor = 1 + (mt_rand(-20, 10) / 1000);
        $stabFactor = 1 + (mt_rand(-15, 15) / 1000);

        return [
            'gdp' => max(0, $state['gdp'] * $growthFactor),
            'population' => max(0, $state['population'] * (1 + (mt_rand(-5, 10) / 1000))),
            'technology' => max(0, min(100, $state['technology'] * $techFactor)),
            'environment' => max(0, min(100, $state['environment'] * $envFactor)),
            'stability' => max(0, min(100, $state['stability'] * $stabFactor)),
        ];
    }

    protected function evaluateOutcome(array $finalState): string
    {
        $score = ($finalState['gdp'] + $finalState['technology'] + $finalState['environment'] + $finalState['stability']) / 4;

        if ($score > 80) {
            return 'flourishing';
        } elseif ($score > 60) {
            return 'stable';
        } elseif ($score > 40) {
            return 'struggling';
        } elseif ($score > 20) {
            return 'critical';
        } else {
            return 'collapse';
        }
    }

    protected function calculateAggregateStatistics(array $trajectories): array
    {
        $outcomes = ['flourishing' => 0, 'stable' => 0, 'struggling' => 0, 'critical' => 0, 'collapse' => 0];

        foreach ($trajectories as $trajectory) {
            $outcomes[$trajectory['outcome']] = ($outcomes[$trajectory['outcome']] ?? 0) + 1;
        }

        $total = count($trajectories);
        $probabilities = [];

        foreach ($outcomes as $outcome => $count) {
            $probabilities[$outcome] = $count / $total;
        }

        return [
            'total_trajectories' => $total,
            'outcome_counts' => $outcomes,
            'outcome_probabilities' => $probabilities,
            'most_likely_outcome' => array_search(max($probabilities), $probabilities),
        ];
    }

    protected function identifyKeyMilestones(array $trajectories): array
    {
        return [
            'technological_singularity' => ['probability' => 0.3, 'year_range' => [2040, 2060]],
            'climate_breakpoint' => ['probability' => 0.4, 'year_range' => [2050, 2080]],
            'energy_breakthrough' => ['probability' => 0.5, 'year_range' => [2030, 2050]],
            'population_peak' => ['probability' => 0.8, 'year_range' => [2050, 2070]],
        ];
    }

    protected function identifyCriticalThresholds(array $trajectories): array
    {
        return [
            'carbon_budget' => ['threshold' => '1.5°C', 'breach_year' => 2040, 'probability' => 0.6],
            'water_stress' => ['threshold' => '40% population', 'breach_year' => 2050, 'probability' => 0.5],
            'ai_integration' => ['threshold' => '50% workforce', 'breach_year' => 2035, 'probability' => 0.7],
        ];
    }

    protected function generateRecommendations(array $forecast): array
    {
        $stats = $forecast['aggregate_statistics'];
        $recommendations = [];

        if ($stats['outcome_probabilities']['collapse'] > 0.05) {
            $recommendations[] = [
                'priority' => 'critical',
                'type' => 'collapse_prevention',
                'description' => 'High collapse risk detected - immediate stabilization required',
            ];
        }

        if ($stats['outcome_probabilities']['flourishing'] < 0.1) {
            $recommendations[] = [
                'priority' => 'high',
                'type' => 'opportunity_activation',
                'description' => 'Low flourishing probability - activate growth opportunities',
            ];
        }

        $recommendations[] = [
            'priority' => 'medium',
            'type' => 'diversification',
            'description' => 'Diversify civilization portfolio across multiple trajectories',
        ];

        return $recommendations;
    }

    public function getForecastHistory(): array
    {
        return $this->forecastHistory;
    }

    public function toArray(): array
    {
        return [
            'engine_id' => $this->engineId,
            'config' => $this->config,
            'forecast_history_count' => count($this->forecastHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Civilization Forecast Engine】\n";
        $text .= "Engine ID: {$this->engineId}\n";
        $text .= "Simulation Type: {$this->config['simulation_type']}\n";
        $text .= "Simulation Runs: {$this->config['simulation_runs']}\n";
        $text .= "Forecast Years: {$this->config['forecast_years']}\n";
        $text .= "Uncertainty: " . ($this->config['enable_uncertainty'] ? '✅ Enabled' : '❌ Disabled') . "\n";
        $text .= "Forecasts Run: " . count($this->forecastHistory) . "\n";
        $text .= "🌌 Purpose: Simulate 100 years of civilization evolution\n";

        return $text;
    }
}
