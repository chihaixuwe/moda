<?php

namespace App\AI\Civilization\Region;

use Carbon\Carbon;

class EconomicRegion
{
    public const REGION_CHINA = 'china';
    public const REGION_EU = 'eu';
    public const REGION_US = 'us';
    public const REGION_SEA = 'sea';
    public const REGION_LATAM = 'latam';

    protected string $regionId;
    protected string $code;
    protected string $name;
    protected array $industryStructure;
    protected array $costStructure;
    protected float $supplyCapacity;
    protected float $consumptionCapacity;
    protected float $technologyLevel;
    protected float $growthRate;
    protected array $metadata;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(
        string $code,
        string $name,
        array $industryStructure = [],
        array $costStructure = [],
        float $supplyCapacity = 100.0,
        float $consumptionCapacity = 100.0,
        float $technologyLevel = 1.0,
        array $metadata = []
    ) {
        $this->regionId = uniqid('region_', true);
        $this->code = $code;
        $this->name = $name;
        $this->industryStructure = array_merge([
            'manufacturing' => 0.3,
            'services' => 0.5,
            'agriculture' => 0.1,
            'high_tech' => 0.1,
        ], $industryStructure);
        $this->costStructure = array_merge([
            'labor' => 0.4,
            'material' => 0.3,
            'energy' => 0.15,
            'capital' => 0.15,
        ], $costStructure);
        $this->supplyCapacity = $supplyCapacity;
        $this->consumptionCapacity = $consumptionCapacity;
        $this->technologyLevel = $technologyLevel;
        $this->growthRate = 0.02;
        $this->metadata = $metadata;
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(
        string $code,
        string $name,
        array $industryStructure = [],
        array $costStructure = [],
        float $supplyCapacity = 100.0,
        float $consumptionCapacity = 100.0,
        float $technologyLevel = 1.0,
        array $metadata = []
    ): self {
        return new self($code, $name, $industryStructure, $costStructure, $supplyCapacity, $consumptionCapacity, $technologyLevel, $metadata);
    }

    public static function makeChina(): self
    {
        return self::make(
            self::REGION_CHINA,
            'China',
            ['manufacturing' => 0.4, 'services' => 0.4, 'high_tech' => 0.15],
            ['labor' => 0.35, 'material' => 0.35],
            120.0,
            100.0,
            1.1
        );
    }

    public static function makeUS(): self
    {
        return self::make(
            self::REGION_US,
            'United States',
            ['services' => 0.7, 'high_tech' => 0.2],
            ['labor' => 0.5, 'capital' => 0.25],
            90.0,
            130.0,
            1.3
        );
    }

    public static function makeEU(): self
    {
        return self::make(
            self::REGION_EU,
            'European Union',
            ['manufacturing' => 0.35, 'services' => 0.5],
            ['labor' => 0.45, 'energy' => 0.2],
            95.0,
            100.0,
            1.2
        );
    }

    public function getRegionId(): string
    {
        return $this->regionId;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getIndustryStructure(): array
    {
        return $this->industryStructure;
    }

    public function getCostStructure(): array
    {
        return $this->costStructure;
    }

    public function getSupplyCapacity(): float
    {
        return $this->supplyCapacity;
    }

    public function setSupplyCapacity(float $capacity): self
    {
        $this->supplyCapacity = max(0, $capacity);
        $this->updatedAt = Carbon::now();
        return $this;
    }

    public function getConsumptionCapacity(): float
    {
        return $this->consumptionCapacity;
    }

    public function setConsumptionCapacity(float $capacity): self
    {
        $this->consumptionCapacity = max(0, $capacity);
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

    public function getGrowthRate(): float
    {
        return $this->growthRate;
    }

    public function setGrowthRate(float $rate): self
    {
        $this->growthRate = $rate;
        $this->updatedAt = Carbon::now();
        return $this;
    }

    public function getCostAdvantage(): float
    {
        $laborCost = $this->costStructure['labor'] ?? 0.4;
        return 1.0 - $laborCost;
    }

    public function getTechAdvantage(): float
    {
        return $this->technologyLevel;
    }

    public function isChina(): bool
    {
        return $this->code === self::REGION_CHINA;
    }

    public function isUS(): bool
    {
        return $this->code === self::REGION_US;
    }

    public function isEU(): bool
    {
        return $this->code === self::REGION_EU;
    }

    public function toArray(): array
    {
        return [
            'region_id' => $this->regionId,
            'code' => $this->code,
            'name' => $this->name,
            'industry_structure' => $this->industryStructure,
            'cost_structure' => $this->costStructure,
            'supply_capacity' => $this->supplyCapacity,
            'consumption_capacity' => $this->consumptionCapacity,
            'technology_level' => $this->technologyLevel,
            'growth_rate' => $this->growthRate,
            'cost_advantage' => $this->getCostAdvantage(),
            'tech_advantage' => $this->getTechAdvantage(),
            'metadata' => $this->metadata,
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "🌍 [{$this->code}] {$this->name}\n";
        $text .= "   Supply: " . number_format($this->supplyCapacity, 1) . "% | ";
        $text .= "Consumption: " . number_format($this->consumptionCapacity, 1) . "%\n";
        $text .= "   Tech Level: " . number_format($this->technologyLevel, 2) . "x | ";
        $text .= "Growth: " . number_format($this->growthRate * 100, 1) . "%\n";
        $text .= "   Cost Advantage: " . number_format($this->getCostAdvantage() * 100, 0) . "%";

        return $text;
    }
}
