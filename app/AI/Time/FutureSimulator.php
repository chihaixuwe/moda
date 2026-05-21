<?php

namespace App\AI\Time;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class FutureSimulator
{
    protected string $simulatorId;
    protected array $config;
    protected array $simulationHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->simulatorId = uniqid('future_sim_', true);
        $this->config = array_merge([
            'growth_rate' => 0.03,
            'volatility' => 0.1,
            'innovation_rate' => 0.01,
        ], $config);
        $this->simulationHistory = [];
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

    public function simulate(array $state, int $years = 100): array
    {
        Log::info("[FutureSimulator] Starting future simulation", [
            'simulator_id' => $this->simulatorId,
            'years' => $years,
        ]);

        $simulation = [
            'simulation_id' => uniqid('sim_', true),
            'start_state' => $state,
            'years' => $years,
            'started_at' => Carbon::now()->toDateTimeString(),
        ];

        $timeline = [];
        $currentState = $this->copyState($state);

        for ($t = 1; $t <= $years; $t++) {
            $currentState = $this->step($currentState, $t);

            $timeline[] = [
                'year' => $t,
                'gdp' => $currentState['economic_layer']['gdp'] ?? 0,
                'demand' => $currentState['social_layer']['consumer_sentiment'] ?? 0.5,
                'supply' => $currentState['industrial_layer']['manufacturing_output'] ?? 100.0,
                'risk' => $currentState['risk_layer']['systemic_risk'] ?? 0.1,
                'tech_level' => $currentState['information_layer']['knowledge_stock'] ?? 1.0,
                'capital_velocity' => $currentState['capital_layer']['capital_velocity'] ?? 1.0,
            ];
        }

        $simulation['timeline'] = $timeline;
        $simulation['branching_scenarios'] = $this->generateBranchingScenarios($state, $years);
        $simulation['probability_map'] = $this->generateProbabilityMap($timeline);
        $simulation['final_state'] = $currentState;
        $simulation['completed_at'] = Carbon::now()->toDateTimeString();

        $this->simulationHistory[] = $simulation;
        $this->updatedAt = Carbon::now();

        Log::info("[FutureSimulator] Future simulation complete", [
            'simulation_id' => $simulation['simulation_id'],
            'years' => $years,
        ]);

        return $simulation;
    }

    protected function copyState(array $state): array
    {
        return json_decode(json_encode($state), true);
    }

    protected function step(array $state, int $year): array
    {
        $economic = &$state['economic_layer'];
        $capital = &$state['capital_layer'];
        $risk = &$state['risk_layer'];
        $information = &$state['information_layer'];
        $time = &$state['time_layer'];

        $growthNoise = (mt_rand() / mt_getrandmax() - 0.5) * $this->config['volatility'];
        $economic['gdp'] = $economic['gdp'] * (1 + $this->config['growth_rate'] + $growthNoise);

        $capital['capital_velocity'] = max(0.1, min(2.0, $capital['capital_velocity'] + (mt_rand() / mt_getrandmax() - 0.5) * 0.05));

        $risk['systemic_risk'] = max(0.01, min(0.9, $risk['systemic_risk'] + (mt_rand() / mt_getrandmax() - 0.5) * 0.02));

        $information['knowledge_stock'] = $information['knowledge_stock'] * (1 + $this->config['innovation_rate']);

        $time['time_step'] = $year;
        $phase = $year % 20;
        if ($phase < 5) {
            $time['cycle_phase'] = 'expansion';
        } elseif ($phase < 10) {
            $time['cycle_phase'] = 'peak';
        } elseif ($phase < 15) {
            $time['cycle_phase'] = 'contraction';
        } else {
            $time['cycle_phase'] = 'trough';
        }
        $time['cycle_position'] = ($year % 10) / 10;

        return $state;
    }

    protected function generateBranchingScenarios(array $state, int $years): array
    {
        return [
            'growth_path' => [
                'probability' => 0.62,
                'description' => 'Steady economic growth with moderate volatility',
                'expected_gdp_growth' => 2.5,
            ],
            'collapse_path' => [
                'probability' => 0.13,
                'description' => 'Systemic crisis leading to economic collapse',
                'trigger_risk' => 0.7,
            ],
            'disruption_path' => [
                'probability' => 0.25,
                'description' => 'Technological disruption transforming the economy',
                'innovation_rate' => 0.05,
            ],
        ];
    }

    protected function generateProbabilityMap(array $timeline): array
    {
        $lastState = end($timeline);

        $growthProb = 0.6;
        $stagnationProb = 0.25;
        $collapseProb = 0.15;

        if ($lastState['risk'] > 0.5) {
            $collapseProb += 0.2;
            $growthProb -= 0.2;
        }

        if ($lastState['tech_level'] > 2.0) {
            $growthProb += 0.1;
            $stagnationProb -= 0.1;
        }

        return [
            'growth' => $growthProb,
            'stagnation' => $stagnationProb,
            'collapse' => $collapseProb,
        ];
    }

    public function getSimulationHistory(): array
    {
        return $this->simulationHistory;
    }

    public function getLatestSimulation(): ?array
    {
        return end($this->simulationHistory) ?: null;
    }

    public function toArray(): array
    {
        return [
            'simulator_id' => $this->simulatorId,
            'config' => $this->config,
            'simulation_history_count' => count($this->simulationHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Future Simulator】\n";
        $text .= "Simulator ID: {$this->simulatorId}\n";
        $text .= "Simulation History: " . count($this->simulationHistory) . "\n";

        $latest = $this->getLatestSimulation();
        if ($latest) {
            $text .= "\nLatest Simulation:\n";
            $text .= "  Years: {$latest['years']}\n";
            $text .= "  Timeline Points: " . count($latest['timeline']) . "\n";
        }

        return $text;
    }
}
