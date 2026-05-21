<?php

namespace App\AI\Time;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class CenturySimulator
{
    protected string $simulatorId;
    protected array $config;
    protected array $history;
    protected int $currentYear;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->simulatorId = uniqid('century_sim_', true);
        $this->config = array_merge([
            'start_year' => 2024,
            'years_to_simulate' => 100,
            'tech_progress_rate' => 0.02,
            'population_growth_rate' => 0.01,
        ], $config);
        $this->history = [];
        $this->currentYear = $this->config['start_year'];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getSimulatorId(): string
    {
        return $this->simulatorId;
    }

    public function run(int $years = 100): array
    {
        Log::info("[CenturySimulator] Starting century simulation", [
            'simulator_id' => $this->simulatorId,
            'years' => $years,
        ]);

        $this->history = [];
        $this->currentYear = $this->config['start_year'];

        $state = $this->initializeState();

        for ($i = 0; $i < $years; $i++) {
            $yearState = $this->simulateYear($state, $this->currentYear);
            $this->history[$this->currentYear] = $yearState;
            $state = $yearState;
            $this->currentYear++;
        }

        $this->updatedAt = Carbon::now();

        $summary = $this->generateSummary();

        Log::info("[CenturySimulator] Century simulation complete", [
            'years_simulated' => $years,
            'final_year' => $this->currentYear - 1,
        ]);

        return $summary;
    }

    protected function initializeState(): array
    {
        return [
            'year' => $this->config['start_year'],
            'global_gdp' => 105.0,
            'global_population' => 8.1,
            'tech_level' => 1.0,
            'energy_consumption' => 1.0,
            'carbon_emissions' => 1.0,
            'urbanization_rate' => 0.56,
            'poverty_rate' => 0.10,
            'life_expectancy' => 73.0,
        ];
    }

    protected function simulateYear(array $state, int $year): array
    {
        $newState = $state;
        $newState['year'] = $year;

        $techShock = $this->calculateTechShock($year);
        $newState['tech_level'] *= (1 + $this->config['tech_progress_rate'] + $techShock);

        $economicShock = $this->calculateEconomicShock($year);
        $newState['global_gdp'] *= (1 + 0.025 + $economicShock);

        $newState['global_population'] *= (1 + $this->config['population_growth_rate']);

        $newState['energy_consumption'] *= (1 + 0.015);
        $newState['carbon_emissions'] *= (1 + 0.01 - ($newState['tech_level'] - 1) * 0.02);

        $newState['urbanization_rate'] = min(0.95, $newState['urbanization_rate'] + 0.003);
        $newState['poverty_rate'] = max(0.02, $newState['poverty_rate'] - 0.002);
        $newState['life_expectancy'] = min(95.0, $newState['life_expectancy'] + 0.15);

        return $newState;
    }

    protected function calculateTechShock(int $year): float
    {
        $shock = 0.0;
        
        if ($year % 20 == 0) {
            $shock += 0.05;
        }
        
        if (mt_rand(0, 100) < 10) {
            $shock += (mt_rand(-20, 30) / 1000);
        }
        
        return $shock;
    }

    protected function calculateEconomicShock(int $year): float
    {
        $shock = 0.0;
        
        if ($year % 10 == 0) {
            $shock -= 0.02;
        }
        
        if (mt_rand(0, 100) < 15) {
            $shock += (mt_rand(-30, 20) / 1000);
        }
        
        return $shock;
    }

    protected function generateSummary(): array
    {
        $startYear = $this->config['start_year'];
        $endYear = $this->currentYear - 1;

        $startState = $this->history[$startYear] ?? $this->initializeState();
        $endState = $this->history[$endYear] ?? $startState;

        return [
            'simulation_id' => $this->simulatorId,
            'start_year' => $startYear,
            'end_year' => $endYear,
            'years_simulated' => $endYear - $startYear + 1,
            'summary' => [
                'gdp_growth' => ($endState['global_gdp'] / $startState['global_gdp'] - 1) * 100,
                'population_growth' => ($endState['global_population'] / $startState['global_population'] - 1) * 100,
                'tech_progress' => ($endState['tech_level'] / $startState['tech_level'] - 1) * 100,
                'final_gdp' => $endState['global_gdp'],
                'final_population' => $endState['global_population'],
                'final_tech_level' => $endState['tech_level'],
                'final_life_expectancy' => $endState['life_expectancy'],
                'final_poverty_rate' => $endState['poverty_rate'],
            ],
            'key_milestones' => $this->extractMilestones(),
        ];
    }

    protected function extractMilestones(): array
    {
        $milestones = [];
        
        foreach ($this->history as $year => $state) {
            if ($state['tech_level'] >= 2.0 && !isset($milestones['tech_double'])) {
                $milestones['tech_double'] = [
                    'year' => $year,
                    'event' => 'Technology level doubles',
                ];
            }
            
            if ($state['life_expectancy'] >= 80 && !isset($milestones['life_80'])) {
                $milestones['life_80'] = [
                    'year' => $year,
                    'event' => 'Life expectancy reaches 80',
                ];
            }
            
            if ($state['poverty_rate'] <= 0.05 && !isset($milestones['poverty_5'])) {
                $milestones['poverty_5'] = [
                    'year' => $year,
                    'event' => 'Poverty rate drops below 5%',
                ];
            }
        }
        
        return $milestones;
    }

    public function getHistory(): array
    {
        return $this->history;
    }

    public function getCurrentYear(): int
    {
        return $this->currentYear;
    }

    public function toArray(): array
    {
        return [
            'simulator_id' => $this->simulatorId,
            'config' => $this->config,
            'history_count' => count($this->history),
            'current_year' => $this->currentYear,
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Century Simulator】\n";
        $text .= "Simulator ID: {$this->simulatorId}\n";
        $text .= "Start Year: {$this->config['start_year']}\n";
        $text .= "Years to Simulate: {$this->config['years_to_simulate']}\n";
        $text .= "Current Year: {$this->currentYear}\n";
        $text .= "History Entries: " . count($this->history) . "\n";

        return $text;
    }
}
