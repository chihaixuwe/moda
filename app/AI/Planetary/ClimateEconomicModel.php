<?php

namespace App\AI\Planetary;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ClimateEconomicModel
{
    protected string $modelId;
    protected array $config;
    protected array $climateState;
    protected array $economicState;
    protected array $simulationHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->modelId = uniqid('climate_economic_', true);
        $this->config = array_merge([
            'carbon_price_enabled' => true,
            'climate_adaptation_budget' => 0.02,
            'two_way_coupling' => true,
        ], $config);
        $this->climateState = $this->initializeClimateState();
        $this->economicState = $this->initializeEconomicState();
        $this->simulationHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getModelId(): string
    {
        return $this->modelId;
    }

    protected function initializeClimateState(): array
    {
        return [
            'global_temperature' => 1.1,
            'carbon_concentration' => 420,
            'sea_level_rise' => 0.2,
            'extreme_weather_frequency' => 1.0,
            'arctic_ice' => 0.7,
            'biodiversity_index' => 0.75,
        ];
    }

    protected function initializeEconomicState(): array
    {
        return [
            'carbon_emissions' => 1.0,
            'green_tech_investment' => 0.15,
            'carbon_price' => 50,
            'climate_damages' => 0.02,
            'adaptation_spending' => 0.01,
            'migration_pressure' => 0.1,
        ];
    }

    public function simulate(array $planetaryState): array
    {
        Log::info("[ClimateEconomicModel] Simulating climate-economy coupling", [
            'model_id' => $this->modelId,
        ]);

        $simulation = [
            'simulation_id' => uniqid('climate_sim_', true),
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        $this->updateClimateFromEconomy();
        $this->updateEconomyFromClimate($planetaryState);

        $simulation['climate_state'] = $this->climateState;
        $simulation['economic_state'] = $this->economicState;
        $simulation['economic_impact'] = $this->calculateEconomicImpact();
        $simulation['climate_events'] = $this->simulateClimateEvents();
        $simulation['migration_projection'] = $this->projectMigration();
        $simulation['two_way_coupling'] = $this->config['two_way_coupling'];
        $simulation['policy_recommendations'] = $this->generatePolicyRecommendations();

        $this->simulationHistory[] = $simulation;
        $this->updatedAt = Carbon::now();

        Log::info("[ClimateEconomicModel] Climate-economy simulation complete", [
            'economic_impact' => $simulation['economic_impact'],
            'climate_events' => count($simulation['climate_events']),
        ]);

        return $simulation;
    }

    protected function updateClimateFromEconomy(): void
    {
        $emissionGrowth = ($this->economicState['carbon_emissions'] - 1.0) * 0.5;
        $this->climateState['global_temperature'] += 0.02 + $emissionGrowth * 0.01;
        $this->climateState['carbon_concentration'] += 2 + $this->economicState['carbon_emissions'] * 1.5;
        $this->climateState['sea_level_rise'] += 0.003;
        $this->climateState['extreme_weather_frequency'] *= 1.02 + $this->climateState['global_temperature'] * 0.01;
        $this->climateState['arctic_ice'] *= 0.995;
        $this->climateState['biodiversity_index'] *= 0.998;
    }

    protected function updateEconomyFromClimate(array $planetaryState): void
    {
        if (!$this->config['two_way_coupling']) {
            return;
        }

        $tempAnomaly = max(0, $this->climateState['global_temperature'] - 1.0);
        $this->economicState['climate_damages'] = 0.01 + $tempAnomaly * 0.02;
        $this->economicState['extreme_weather_frequency'] = $this->climateState['extreme_weather_frequency'];
        
        if ($this->config['carbon_price_enabled']) {
            $this->economicState['carbon_price'] *= 1.05;
            $this->economicState['green_tech_investment'] *= 1.03;
        }

        $this->economicState['adaptation_spending'] = $this->config['climate_adaptation_budget'] + $tempAnomaly * 0.01;
        $this->economicState['migration_pressure'] = 0.1 + $tempAnomaly * 0.05;
    }

    protected function calculateEconomicImpact(): float
    {
        $impact = 0;
        $impact += $this->economicState['climate_damages'] * 100;
        $impact += $this->economicState['extreme_weather_frequency'] * 5;
        $impact -= $this->economicState['green_tech_investment'] * 10;
        $impact -= $this->economicState['carbon_price'] * 0.01;
        
        return max(0, $impact);
    }

    protected function simulateClimateEvents(): array
    {
        $events = [];
        $eventTypes = ['drought', 'flood', 'heatwave', 'hurricane', 'wildfire'];
        $eventProbability = $this->climateState['extreme_weather_frequency'];

        for ($i = 0; $i < 3; $i++) {
            if (mt_rand(0, 100) < $eventProbability * 30) {
                $events[] = [
                    'event_id' => uniqid('climate_event_', true),
                    'type' => $eventTypes[array_rand($eventTypes)],
                    'severity' => ['low', 'medium', 'high', 'extreme'][array_rand(['low', 'medium', 'high', 'extreme'])],
                    'economic_damage' => mt_rand(1, 10) / 100,
                    'timestamp' => Carbon::now()->toDateTimeString(),
                ];
            }
        }

        return $events;
    }

    protected function projectMigration(): array
    {
        $pressure = $this->economicState['migration_pressure'];
        return [
            'pressure_index' => $pressure,
            'projected_displacement' => $pressure * 10,
            'hotspots' => ['coastal', 'drought_zones', 'conflict_areas'],
            'recommendation' => $pressure > 0.3 ? 'prepare_migration_response' : 'monitor',
        ];
    }

    protected function generatePolicyRecommendations(): array
    {
        $recommendations = [];
        $tempAnomaly = max(0, $this->climateState['global_temperature'] - 1.0);

        if ($tempAnomaly > 0.5) {
            $recommendations[] = [
                'type' => 'carbon_tax_increase',
                'priority' => 'high',
                'reason' => 'Temperature anomaly critical',
            ];
        }

        if ($this->economicState['green_tech_investment'] < 0.2) {
            $recommendations[] = [
                'type' => 'accelerate_green_investment',
                'priority' => 'high',
                'reason' => 'Green tech investment below target',
            ];
        }

        if ($this->economicState['migration_pressure'] > 0.2) {
            $recommendations[] = [
                'type' => 'migration_preparedness',
                'priority' => 'medium',
                'reason' => 'Migration pressure increasing',
            ];
        }

        return $recommendations;
    }

    public function toArray(): array
    {
        return [
            'model_id' => $this->modelId,
            'config' => $this->config,
            'climate_state' => $this->climateState,
            'economic_state' => $this->economicState,
            'simulation_history_count' => count($this->simulationHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Climate-Economic Model】\n";
        $text .= "Model ID: {$this->modelId}\n";
        $text .= "Global Temperature: +" . number_format($this->climateState['global_temperature'], 2) . "°C\n";
        $text .= "CO2 Concentration: " . number_format($this->climateState['carbon_concentration'], 0) . " ppm\n";
        $text .= "Climate Damages: " . number_format($this->economicState['climate_damages'] * 100, 1) . "%\n";
        $text .= "Green Tech Investment: " . number_format($this->economicState['green_tech_investment'] * 100, 1) . "%\n";
        $text .= "Carbon Price: $" . number_format($this->economicState['carbon_price'], 0) . "/ton\n";
        $text .= "Two-Way Coupling: " . ($this->config['two_way_coupling'] ? '✅ Enabled' : '❌ Disabled') . "\n";

        return $text;
    }
}
