<?php

namespace App\AI\Civilization\World;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class WorldStateEngine
{
    protected string $engineId;
    protected array $resources;
    protected float $population;
    protected float $totalCapital;
    protected float $productionCapacity;
    protected float $technologyLevel;
    protected float $riskIndex;
    protected array $config;
    protected array $stateHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->engineId = uniqid('world_state_', true);
        $this->resources = [];
        $this->population = 8000000000;
        $this->totalCapital = 100000000000000;
        $this->productionCapacity = 100.0;
        $this->technologyLevel = 1.0;
        $this->riskIndex = 0.1;
        $this->config = array_merge([
            'max_history' => 1000,
            'risk_decay_rate' => 0.01,
            'tech_growth_rate' => 0.001,
        ], $config);
        $this->stateHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();

        $this->initializeDefaultResources();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    protected function initializeDefaultResources(): void
    {
        $this->addResource(WorldResource::makeRawMaterial('Steel', 1000000000, 500));
        $this->addResource(WorldResource::makeRawMaterial('Copper', 500000000, 8000));
        $this->addResource(WorldResource::makeRawMaterial('Lithium', 100000000, 150000));
        $this->addResource(WorldResource::makeEnergy('Oil', 1700000000000, 70));
        $this->addResource(WorldResource::makeEnergy('Electricity', 100000000000, 0.15));
        $this->addResource(WorldResource::makeCapital(500000000000000, 100000000000000));
    }

    public function getEngineId(): string
    {
        return $this->engineId;
    }

    public function addResource(WorldResource $resource): self
    {
        $resourceId = $resource->getResourceId();
        $this->resources[$resourceId] = $resource;
        $this->updatedAt = Carbon::now();

        Log::info("[WorldStateEngine] Resource added", [
            'resource_id' => $resourceId,
            'name' => $resource->getName(),
            'type' => $resource->getType(),
        ]);

        return $this;
    }

    public function getResource(string $resourceId): ?WorldResource
    {
        return $this->resources[$resourceId] ?? null;
    }

    public function getResources(): array
    {
        return $this->resources;
    }

    public function getResourcesByType(string $type): array
    {
        return array_filter($this->resources, function (WorldResource $resource) use ($type) {
            return $resource->getType() === $type;
        });
    }

    public function getPopulation(): float
    {
        return $this->population;
    }

    public function setPopulation(float $population): self
    {
        $this->population = max(0, $population);
        $this->updatedAt = Carbon::now();
        return $this;
    }

    public function getTotalCapital(): float
    {
        return $this->totalCapital;
    }

    public function setTotalCapital(float $capital): self
    {
        $this->totalCapital = max(0, $capital);
        $this->updatedAt = Carbon::now();
        return $this;
    }

    public function getProductionCapacity(): float
    {
        return $this->productionCapacity;
    }

    public function setProductionCapacity(float $capacity): self
    {
        $this->productionCapacity = max(0, $capacity);
        $this->updatedAt = Carbon::now();
        return $this;
    }

    public function getTechnologyLevel(): float
    {
        return $this->technologyLevel;
    }

    public function setTechnologyLevel(float $level): self
    {
        $this->technologyLevel = max(0, $level);
        $this->updatedAt = Carbon::now();
        return $this;
    }

    public function getRiskIndex(): float
    {
        return $this->riskIndex;
    }

    public function setRiskIndex(float $index): self
    {
        $this->riskIndex = max(0, min(1, $index));
        $this->updatedAt = Carbon::now();
        return $this;
    }

    public function findScarceResources(): array
    {
        return array_filter($this->resources, function (WorldResource $resource) {
            return $resource->isScarce();
        });
    }

    public function findAbundantResources(): array
    {
        return array_filter($this->resources, function (WorldResource $resource) {
            return $resource->isAbundant();
        });
    }

    public function getGlobalResourceDistribution(): array
    {
        $distribution = [];

        foreach ($this->resources as $resourceId => $resource) {
            $distribution[$resourceId] = [
                'name' => $resource->getName(),
                'type' => $resource->getType(),
                'utilization' => $resource->getUtilizationRate(),
                'price' => $resource->getPrice(),
            ];
        }

        return $distribution;
    }

    public function tick(): array
    {
        Log::info("[WorldStateEngine] Starting world state tick", [
            'engine_id' => $this->engineId,
        ]);

        $this->technologyLevel *= (1 + $this->config['tech_growth_rate']);
        $this->riskIndex *= (1 - $this->config['risk_decay_rate']);
        $this->population *= 1.0001;

        foreach ($this->resources as $resource) {
            if ($resource->getType() !== WorldResource::TYPE_CAPITAL) {
                $naturalReplenish = $resource->getTotalAmount() * 0.001;
                $resource->replenish($naturalReplenish);
            }
        }

        $state = $this->captureState();
        $this->stateHistory[] = $state;

        if (count($this->stateHistory) > $this->config['max_history']) {
            array_shift($this->stateHistory);
        }

        $this->updatedAt = Carbon::now();

        Log::info("[WorldStateEngine] World state tick complete", $state);

        return $state;
    }

    protected function captureState(): array
    {
        return [
            'engine_id' => $this->engineId,
            'captured_at' => Carbon::now()->toDateTimeString(),
            'resources' => $this->getGlobalResourceDistribution(),
            'population' => $this->population,
            'total_capital' => $this->totalCapital,
            'production_capacity' => $this->productionCapacity,
            'technology_level' => $this->technologyLevel,
            'risk_index' => $this->riskIndex,
            'scarce_resources' => count($this->findScarceResources()),
            'abundant_resources' => count($this->findAbundantResources()),
        ];
    }

    public function getStateHistory(): array
    {
        return $this->stateHistory;
    }

    public function getLatestState(): ?array
    {
        return end($this->stateHistory) ?: null;
    }

    public function toArray(): array
    {
        return [
            'engine_id' => $this->engineId,
            'resource_count' => count($this->resources),
            'population' => $this->population,
            'total_capital' => $this->totalCapital,
            'production_capacity' => $this->productionCapacity,
            'technology_level' => $this->technologyLevel,
            'risk_index' => $this->riskIndex,
            'resources' => array_map(function (WorldResource $resource) {
                return $resource->toArray();
            }, $this->resources),
            'state_history_count' => count($this->stateHistory),
            'config' => $this->config,
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【World State Engine】\n";
        $text .= "Engine ID: {$this->engineId}\n";
        $text .= "🌍 Population: " . number_format($this->population / 1000000000, 2) . "B\n";
        $text .= "💰 Total Capital: ¥" . number_format($this->totalCapital / 1000000000000, 2) . "T\n";
        $text .= "🏭 Production Capacity: " . number_format($this->productionCapacity, 1) . "%\n";
        $text .= "🔬 Technology Level: " . number_format($this->technologyLevel, 2) . "x\n";
        $text .= "⚠️ Risk Index: " . number_format($this->riskIndex * 100, 1) . "%\n";
        $text .= "📦 Resources: " . count($this->resources) . "\n";

        $scarce = $this->findScarceResources();
        if (count($scarce) > 0) {
            $text .= "\n⚠️ Scarce Resources (" . count($scarce) . "):\n";
            foreach (array_slice($scarce, 0, 3) as $resource) {
                $text .= "   - " . $resource->toText() . "\n";
            }
        }

        return $text;
    }
}
