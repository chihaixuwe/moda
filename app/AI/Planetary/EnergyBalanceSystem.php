<?php

namespace App\AI\Planetary;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class EnergyBalanceSystem
{
    protected string $systemId;
    protected array $config;
    protected array $energySources;
    protected array $gridState;
    protected array $balanceHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const SOURCE_FOSSIL = 'fossil';
    public const SOURCE_NUCLEAR = 'nuclear';
    public const SOURCE_SOLAR = 'solar';
    public const SOURCE_WIND = 'wind';
    public const SOURCE_HYDRO = 'hydro';
    public const SOURCE_GEOTHERMAL = 'geothermal';

    public function __construct(array $config = [])
    {
        $this->systemId = uniqid('energy_balance_', true);
        $this->config = array_merge([
            'target_renewable_mix' => 0.50,
            'grid_stability_target' => 0.95,
            'prevent_collapse' => true,
        ], $config);
        $this->energySources = $this->initializeEnergySources();
        $this->gridState = $this->initializeGridState();
        $this->balanceHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getSystemId(): string
    {
        return $this->systemId;
    }

    protected function initializeEnergySources(): array
    {
        return [
            self::SOURCE_FOSSIL => [
                'capacity' => 1.0,
                'output' => 0.60,
                'emission_factor' => 1.0,
                'trend' => -0.02,
            ],
            self::SOURCE_NUCLEAR => [
                'capacity' => 0.3,
                'output' => 0.25,
                'emission_factor' => 0.05,
                'trend' => 0.01,
            ],
            self::SOURCE_SOLAR => [
                'capacity' => 0.4,
                'output' => 0.20,
                'emission_factor' => 0.0,
                'trend' => 0.05,
            ],
            self::SOURCE_WIND => [
                'capacity' => 0.35,
                'output' => 0.18,
                'emission_factor' => 0.0,
                'trend' => 0.04,
            ],
            self::SOURCE_HYDRO => [
                'capacity' => 0.25,
                'output' => 0.15,
                'emission_factor' => 0.02,
                'trend' => 0.005,
            ],
        ];
    }

    protected function initializeGridState(): array
    {
        return [
            'total_demand' => 1.0,
            'total_supply' => 1.0,
            'balance' => 0.0,
            'stability' => 0.90,
            'renewable_mix' => 0.35,
            'blackout_risk' => 0.05,
        ];
    }

    public function balance(array $planetaryState): array
    {
        Log::info("[EnergyBalanceSystem] Balancing planetary energy system", [
            'system_id' => $this->systemId,
        ]);

        $balanceResult = [
            'balance_id' => uniqid('energy_balance_', true),
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        $this->updateEnergySources();
        $this->updateGridState($planetaryState);

        $balanceResult['sources'] = $this->energySources;
        $balanceResult['grid_state'] = $this->gridState;
        $balanceResult['balance_change'] = $this->calculateBalanceChange();
        $balanceResult['collapse_risk'] = $this->assessCollapseRisk();
        $balanceResult['recommendations'] = $this->generateRecommendations();

        if ($this->config['prevent_collapse'] && $balanceResult['collapse_risk'] > 0.5) {
            $this->executeEmergencyMeasures();
            $balanceResult['emergency_measures'] = true;
        }

        $this->balanceHistory[] = $balanceResult;
        $this->updatedAt = Carbon::now();

        Log::info("[EnergyBalanceSystem] Energy balance complete", [
            'renewable_mix' => $this->gridState['renewable_mix'],
            'stability' => $this->gridState['stability'],
            'collapse_risk' => $balanceResult['collapse_risk'],
        ]);

        return $balanceResult;
    }

    protected function updateEnergySources(): void
    {
        foreach ($this->energySources as $source => &$data) {
            $data['output'] *= (1 + $data['trend']);
            $data['output'] += (mt_rand(-5, 5) / 1000);
            $data['output'] = max(0.01, min(2.0, $data['output']));
        }
    }

    protected function updateGridState(array $planetaryState): void
    {
        $totalSupply = 0;
        $renewableSupply = 0;
        $totalEmissions = 0;

        foreach ($this->energySources as $source => $data) {
            $totalSupply += $data['output'];
            $totalEmissions += $data['output'] * $data['emission_factor'];
            
            if (!in_array($source, [self::SOURCE_FOSSIL, self::SOURCE_NUCLEAR])) {
                $renewableSupply += $data['output'];
            }
        }

        $demandGrowth = 1.0 + (mt_rand(-2, 3) / 100);
        $this->gridState['total_demand'] *= $demandGrowth;
        $this->gridState['total_supply'] = $totalSupply;
        $this->gridState['balance'] = $totalSupply - $this->gridState['total_demand'];
        $this->gridState['renewable_mix'] = $totalSupply > 0 ? $renewableSupply / $totalSupply : 0;
        $this->gridState['stability'] = 0.85 + abs($this->gridState['balance']) * -0.1 + (mt_rand(-5, 5) / 100);
        $this->gridState['stability'] = max(0.1, min(1.0, $this->gridState['stability']));
        $this->gridState['blackout_risk'] = max(0.0, 1.0 - $this->gridState['stability']);
    }

    protected function calculateBalanceChange(): float
    {
        $previousBalance = end($this->balanceHistory)['grid_state']['balance'] ?? 0;
        return $this->gridState['balance'] - $previousBalance;
    }

    protected function assessCollapseRisk(): float
    {
        $riskComponents = [];
        $riskComponents[] = 1 - $this->gridState['stability'];
        $riskComponents[] = $this->gridState['blackout_risk'];
        $riskComponents[] = max(0, $this->config['target_renewable_mix'] - $this->gridState['renewable_mix']);

        $risk = array_sum($riskComponents) / count($riskComponents);
        return max(0.0, min(1.0, $risk));
    }

    protected function generateRecommendations(): array
    {
        $recommendations = [];

        if ($this->gridState['renewable_mix'] < $this->config['target_renewable_mix']) {
            $recommendations[] = [
                'type' => 'accelerate_renewables',
                'priority' => 'high',
                'reason' => 'Renewable mix below target',
            ];
        }

        if ($this->gridState['stability'] < $this->config['grid_stability_target']) {
            $recommendations[] = [
                'type' => 'grid_stabilization',
                'priority' => 'high',
                'reason' => 'Grid stability below target',
            ];
        }

        if ($this->gridState['balance'] < -0.1) {
            $recommendations[] = [
                'type' => 'increase_supply',
                'priority' => 'critical',
                'reason' => 'Supply deficit detected',
            ];
        }

        return $recommendations;
    }

    protected function executeEmergencyMeasures(): void
    {
        $this->energySources[self::SOURCE_FOSSIL]['output'] *= 1.2;
        $this->energySources[self::SOURCE_NUCLEAR]['output'] *= 1.1;
        $this->gridState['stability'] = min(1.0, $this->gridState['stability'] + 0.1);
    }

    public function toArray(): array
    {
        return [
            'system_id' => $this->systemId,
            'config' => $this->config,
            'energy_sources' => $this->energySources,
            'grid_state' => $this->gridState,
            'balance_history_count' => count($this->balanceHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Energy Balance System】\n";
        $text .= "System ID: {$this->systemId}\n";
        $text .= "Grid Stability: " . number_format($this->gridState['stability'] * 100, 2) . "%\n";
        $text .= "Renewable Mix: " . number_format($this->gridState['renewable_mix'] * 100, 2) . "%\n";
        $text .= "Target Renewable Mix: " . ($this->config['target_renewable_mix'] * 100) . "%\n";
        $text .= "Prevent Collapse: " . ($this->config['prevent_collapse'] ? '✅ Enabled' : '❌ Disabled') . "\n";

        return $text;
    }
}
