<?php

namespace App\AI\Planetary;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class GlobalResourceAllocator
{
    protected string $allocatorId;
    protected array $config;
    protected array $allocationHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const RESOURCE_FOOD = 'food';
    public const RESOURCE_ENERGY = 'energy';
    public const RESOURCE_WATER = 'water';
    public const RESOURCE_MINERALS = 'minerals';
    public const RESOURCE_CHIPS = 'chips';
    public const RESOURCE_LOGISTICS = 'logistics';
    public const RESOURCE_LABOR = 'labor';

    public function __construct(array $config = [])
    {
        $this->allocatorId = uniqid('resource_allocator_', true);
        $this->config = array_merge([
            'survival_priority' => true,
            'scarcity_threshold' => 0.3,
            'allocation_mode' => 'equitable',
        ], $config);
        $this->allocationHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getAllocatorId(): string
    {
        return $this->allocatorId;
    }

    public function allocate(array $planetaryState): array
    {
        Log::info("[GlobalResourceAllocator] Allocating global resources", [
            'allocator_id' => $this->allocatorId,
        ]);

        $allocation = [
            'allocation_id' => uniqid('allocation_', true),
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        $resources = $planetaryState['resources'] ?? [];
        $population = $planetaryState['population'] ?? 8.1;

        $allocation['food_allocation'] = $this->allocateFood($resources, $population);
        $allocation['energy_allocation'] = $this->allocateEnergy($resources, $population);
        $allocation['water_allocation'] = $this->allocateWater($resources, $population);
        $allocation['mineral_allocation'] = $this->allocateMinerals($resources, $population);
        $allocation['scarcity_alerts'] = $this->detectScarcity($resources);
        $allocation['survival_priority_activated'] = $this->config['survival_priority'];

        $this->allocationHistory[] = $allocation;
        $this->updatedAt = Carbon::now();

        Log::info("[GlobalResourceAllocator] Resource allocation complete", [
            'scarcity_alerts' => count($allocation['scarcity_alerts']),
        ]);

        return $allocation;
    }

    protected function allocateFood(array $resources, float $population): array
    {
        $foodSupply = $resources[self::RESOURCE_FOOD] ?? 1.0;
        $perCapita = $foodSupply / $population;

        return [
            'total_supply' => $foodSupply,
            'per_capita' => $perCapita,
            'distribution_mode' => $this->config['allocation_mode'],
            'priority_zones' => ['urban', 'famine_risk'],
        ];
    }

    protected function allocateEnergy(array $resources, float $population): array
    {
        $energySupply = $resources[self::RESOURCE_ENERGY] ?? 1.0;
        $perCapita = $energySupply / $population;

        return [
            'total_supply' => $energySupply,
            'per_capita' => $perCapita,
            'grid_stability' => 0.85 + (mt_rand(-15, 15) / 100),
            'renewable_mix' => 0.35 + (mt_rand(-10, 15) / 100),
            'priority_sectors' => ['healthcare', 'food_production', 'water_supply'],
        ];
    }

    protected function allocateWater(array $resources, float $population): array
    {
        $waterSupply = $resources[self::RESOURCE_WATER] ?? 1.0;
        $perCapita = $waterSupply / $population;

        return [
            'total_supply' => $waterSupply,
            'per_capita' => $perCapita,
            'clean_water_access' => 0.78 + (mt_rand(-10, 10) / 100),
            'agricultural_allocation' => 0.70,
            'domestic_allocation' => 0.20,
            'industrial_allocation' => 0.10,
        ];
    }

    protected function allocateMinerals(array $resources, float $population): array
    {
        $mineralSupply = $resources[self::RESOURCE_MINERALS] ?? 1.0;

        return [
            'total_supply' => $mineralSupply,
            'rare_earth_availability' => 0.85 + (mt_rand(-20, 10) / 100),
            'lithium_supply' => 0.90 + (mt_rand(-15, 10) / 100),
            'cobalt_supply' => 0.75 + (mt_rand(-20, 15) / 100),
            'industrial_allocation' => 0.60,
            'tech_allocation' => 0.30,
            'strategic_reserve' => 0.10,
        ];
    }

    protected function detectScarcity(array $resources): array
    {
        $alerts = [];

        foreach ($resources as $resourceName => $level) {
            if ($level < $this->config['scarcity_threshold']) {
                $alerts[] = [
                    'resource' => $resourceName,
                    'level' => $level,
                    'threshold' => $this->config['scarcity_threshold'],
                    'severity' => $level < 0.15 ? 'critical' : 'warning',
                    'timestamp' => Carbon::now()->toDateTimeString(),
                ];
            }
        }

        return $alerts;
    }

    public function getAllocationHistory(): array
    {
        return $this->allocationHistory;
    }

    public function toArray(): array
    {
        return [
            'allocator_id' => $this->allocatorId,
            'config' => $this->config,
            'allocation_history_count' => count($this->allocationHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Global Resource Allocator】\n";
        $text .= "Allocator ID: {$this->allocatorId}\n";
        $text .= "Allocation Mode: {$this->config['allocation_mode']}\n";
        $text .= "Survival Priority: " . ($this->config['survival_priority'] ? '✅ Enabled' : '❌ Disabled') . "\n";
        $text .= "Scarcity Threshold: " . ($this->config['scarcity_threshold'] * 100) . "%\n";
        $text .= "Allocation History: " . count($this->allocationHistory) . " records\n";

        return $text;
    }
}
