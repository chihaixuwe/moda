<?php

namespace App\AI\Planetary;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use App\AI\Planetary\GlobalResourceAllocator;
use App\AI\Planetary\EnergyBalanceSystem;
use App\AI\Planetary\FoodSecurityEngine;
use App\AI\Planetary\ClimateEconomicModel;
use App\AI\Planetary\PlanetaryRiskMatrix;
use App\AI\Planetary\CivilizationStabilityIndex;

class PlanetaryKernel
{
    protected string $kernelId;
    protected GlobalResourceAllocator $resourceAllocator;
    protected EnergyBalanceSystem $energySystem;
    protected FoodSecurityEngine $foodSecurity;
    protected ClimateEconomicModel $climateModel;
    protected PlanetaryRiskMatrix $riskMatrix;
    protected CivilizationStabilityIndex $stabilityIndex;
    protected array $config;
    protected array $planetaryState;
    protected array $cycleHistory;
    protected int $cycleCount;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(
        GlobalResourceAllocator $resourceAllocator = null,
        EnergyBalanceSystem $energySystem = null,
        FoodSecurityEngine $foodSecurity = null,
        ClimateEconomicModel $climateModel = null,
        PlanetaryRiskMatrix $riskMatrix = null,
        CivilizationStabilityIndex $stabilityIndex = null,
        array $config = []
    ) {
        $this->kernelId = uniqid('planetary_kernel_', true);
        $this->resourceAllocator = $resourceAllocator ?? GlobalResourceAllocator::make();
        $this->energySystem = $energySystem ?? EnergyBalanceSystem::make();
        $this->foodSecurity = $foodSecurity ?? FoodSecurityEngine::make();
        $this->climateModel = $climateModel ?? ClimateEconomicModel::make();
        $this->riskMatrix = $riskMatrix ?? PlanetaryRiskMatrix::make();
        $this->stabilityIndex = $stabilityIndex ?? CivilizationStabilityIndex::make();
        $this->config = array_merge([
            'cycle_interval' => 86400,
            'enable_all_systems' => true,
        ], $config);
        $this->planetaryState = $this->initializePlanetaryState();
        $this->cycleHistory = [];
        $this->cycleCount = 0;
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(
        GlobalResourceAllocator $resourceAllocator = null,
        EnergyBalanceSystem $energySystem = null,
        FoodSecurityEngine $foodSecurity = null,
        ClimateEconomicModel $climateModel = null,
        PlanetaryRiskMatrix $riskMatrix = null,
        CivilizationStabilityIndex $stabilityIndex = null,
        array $config = []
    ): self {
        return new self($resourceAllocator, $energySystem, $foodSecurity, $climateModel, $riskMatrix, $stabilityIndex, $config);
    }

    public function getKernelId(): string
    {
        return $this->kernelId;
    }

    protected function initializePlanetaryState(): array
    {
        return [
            'timestamp' => Carbon::now()->toDateTimeString(),
            'resources' => [
                'food' => 1.0,
                'energy' => 1.0,
                'water' => 1.0,
                'minerals' => 1.0,
            ],
            'population' => 8.1,
            'gdp' => 105.0,
            'stability' => 0.75,
        ];
    }

    public function runPlanetaryCycle(): array
    {
        $this->cycleCount++;

        Log::info("[PlanetaryKernel] Starting planetary cycle #{$this->cycleCount}", [
            'kernel_id' => $this->kernelId,
        ]);

        $cycleResult = [
            'cycle_id' => uniqid('planetary_cycle_', true),
            'cycle_number' => $this->cycleCount,
            'started_at' => Carbon::now()->toDateTimeString(),
        ];

        if ($this->config['enable_all_systems']) {
            $cycleResult['phase_1_energy'] = $this->energySystem->balance($this->planetaryState);
            $cycleResult['phase_2_food'] = $this->foodSecurity->assess($this->planetaryState);
            $cycleResult['phase_3_climate'] = $this->climateModel->simulate($this->planetaryState);
            $cycleResult['phase_4_resources'] = $this->resourceAllocator->allocate($this->planetaryState);
            $cycleResult['phase_5_risk'] = $this->riskMatrix->calculate($this->planetaryState);
            $cycleResult['phase_6_stability'] = $this->stabilityIndex->calculate($this->planetaryState, $cycleResult);
        }

        $this->updatePlanetaryState($cycleResult);
        $this->cycleHistory[] = $cycleResult;
        $this->updatedAt = Carbon::now();

        $cycleResult['planetary_state'] = $this->planetaryState;
        $cycleResult['completed_at'] = Carbon::now()->toDateTimeString();

        Log::info("[PlanetaryKernel] Planetary cycle #{$this->cycleCount} complete", [
            'stability' => $this->planetaryState['stability'],
        ]);

        return $cycleResult;
    }

    protected function updatePlanetaryState(array $cycleResult): void
    {
        $energyChange = $cycleResult['phase_1_energy']['balance_change'] ?? 0;
        $foodChange = $cycleResult['phase_2_food']['security_change'] ?? 0;
        $climateImpact = $cycleResult['phase_3_climate']['economic_impact'] ?? 0;
        $stabilityScore = $cycleResult['phase_6_stability']['stability_index'] ?? 0.75;

        $this->planetaryState['resources']['energy'] *= (1 + $energyChange);
        $this->planetaryState['resources']['food'] *= (1 + $foodChange);
        $this->planetaryState['gdp'] *= (1 - $climateImpact * 0.01);
        $this->planetaryState['stability'] = $stabilityScore;
        $this->planetaryState['timestamp'] = Carbon::now()->toDateTimeString();
    }

    public function getPlanetaryState(): array
    {
        return $this->planetaryState;
    }

    public function getCycleHistory(): array
    {
        return $this->cycleHistory;
    }

    public function getCycleCount(): int
    {
        return $this->cycleCount;
    }

    public function toArray(): array
    {
        return [
            'kernel_id' => $this->kernelId,
            'config' => $this->config,
            'cycle_count' => $this->cycleCount,
            'planetary_state' => $this->planetaryState,
            'resource_allocator' => $this->resourceAllocator->toArray(),
            'energy_system' => $this->energySystem->toArray(),
            'food_security' => $this->foodSecurity->toArray(),
            'climate_model' => $this->climateModel->toArray(),
            'risk_matrix' => $this->riskMatrix->toArray(),
            'stability_index' => $this->stabilityIndex->toArray(),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "========================================\n";
        $text .= "  🌍 Planetary Kernel\n";
        $text .= "  (行星总内核)\n";
        $text .= "========================================\n\n";
        $text .= "Kernel ID: {$this->kernelId}\n";
        $text .= "Cycle Count: {$this->cycleCount}\n";
        $text .= "Planetary Stability: " . number_format($this->planetaryState['stability'] * 100, 2) . "%\n";
        $text .= "Global GDP: ¥" . number_format($this->planetaryState['gdp'], 2) . "T\n";
        $text .= "Global Population: " . number_format($this->planetaryState['population'], 2) . "B\n\n";

        $text .= "--- Planetary Systems ---\n";
        $text .= $this->resourceAllocator->toText() . "\n";
        $text .= $this->energySystem->toText() . "\n";
        $text .= $this->foodSecurity->toText() . "\n";
        $text .= $this->climateModel->toText() . "\n";
        $text .= $this->riskMatrix->toText() . "\n";
        $text .= $this->stabilityIndex->toText() . "\n";

        $text .= "========================================\n";
        $text .= "  A.E.O.N = Planetary Economic Intelligence\n";
        $text .= "========================================\n";

        return $text;
    }
}
