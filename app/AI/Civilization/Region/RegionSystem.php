<?php

namespace App\AI\Civilization\Region;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class RegionSystem
{
    protected string $systemId;
    protected array $regions;
    protected array $regionIndex;
    protected array $interRegionFlows;
    protected array $config;
    protected array $metadata;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->systemId = uniqid('region_system_', true);
        $this->regions = [];
        $this->regionIndex = [];
        $this->interRegionFlows = [];
        $this->config = array_merge([
            'max_regions' => 20,
            'flow_update_interval' => 1,
        ], $config);
        $this->metadata = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();

        $this->initializeDefaultRegions();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    protected function initializeDefaultRegions(): void
    {
        $this->addRegion(EconomicRegion::makeChina());
        $this->addRegion(EconomicRegion::makeUS());
        $this->addRegion(EconomicRegion::makeEU());
        $this->addRegion(EconomicRegion::make(
            EconomicRegion::REGION_SEA,
            'Southeast Asia',
            ['manufacturing' => 0.45, 'services' => 0.35],
            ['labor' => 0.3],
            85.0,
            70.0,
            0.9
        ));
        $this->addRegion(EconomicRegion::make(
            EconomicRegion::REGION_LATAM,
            'Latin America',
            ['agriculture' => 0.25, 'services' => 0.45],
            ['labor' => 0.35, 'material' => 0.3],
            60.0,
            55.0,
            0.8
        ));
    }

    public function getSystemId(): string
    {
        return $this->systemId;
    }

    public function addRegion(EconomicRegion $region): self
    {
        $regionId = $region->getRegionId();
        $code = $region->getCode();

        if (isset($this->regions[$regionId])) {
            Log::warning("[RegionSystem] Region already exists", ['region_id' => $regionId]);
            return $this;
        }

        if (count($this->regions) >= $this->config['max_regions']) {
            Log::warning("[RegionSystem] Max regions reached", ['max' => $this->config['max_regions']]);
            return $this;
        }

        $this->regions[$regionId] = $region;
        $this->regionIndex[$code] = $regionId;
        $this->updatedAt = Carbon::now();

        Log::info("[RegionSystem] Region added", [
            'region_id' => $regionId,
            'code' => $code,
            'name' => $region->getName(),
        ]);

        return $this;
    }

    public function getRegion(string $regionId): ?EconomicRegion
    {
        return $this->regions[$regionId] ?? null;
    }

    public function getRegionByCode(string $code): ?EconomicRegion
    {
        if (isset($this->regionIndex[$code])) {
            return $this->regions[$this->regionIndex[$code]];
        }
        return null;
    }

    public function getRegions(): array
    {
        return $this->regions;
    }

    public function getChina(): ?EconomicRegion
    {
        return $this->getRegionByCode(EconomicRegion::REGION_CHINA);
    }

    public function getUS(): ?EconomicRegion
    {
        return $this->getRegionByCode(EconomicRegion::REGION_US);
    }

    public function getEU(): ?EconomicRegion
    {
        return $this->getRegionByCode(EconomicRegion::REGION_EU);
    }

    public function findArbitrageOpportunities(): array
    {
        $opportunities = [];
        $regions = array_values($this->regions);

        for ($i = 0; $i < count($regions); $i++) {
            for ($j = $i + 1; $j < count($regions); $j++) {
                $regionA = $regions[$i];
                $regionB = $regions[$j];

                $costDiff = $regionA->getCostAdvantage() - $regionB->getCostAdvantage();
                $techDiff = $regionA->getTechAdvantage() - $regionB->getTechAdvantage();
                $supplyDiff = $regionA->getSupplyCapacity() - $regionB->getSupplyCapacity();

                if (abs($costDiff) > 0.2 || abs($techDiff) > 0.3 || abs($supplyDiff) > 20) {
                    $opportunities[] = [
                        'region_a' => $regionA,
                        'region_b' => $regionB,
                        'cost_diff' => $costDiff,
                        'tech_diff' => $techDiff,
                        'supply_diff' => $supplyDiff,
                        'opportunity_type' => $this->classifyOpportunity($costDiff, $techDiff, $supplyDiff),
                    ];
                }
            }
        }

        usort($opportunities, function ($a, $b) {
            $scoreA = abs($a['cost_diff']) + abs($a['tech_diff']) + abs($a['supply_diff'] / 100);
            $scoreB = abs($b['cost_diff']) + abs($b['tech_diff']) + abs($b['supply_diff'] / 100);
            return $scoreB <=> $scoreA;
        });

        return $opportunities;
    }

    protected function classifyOpportunity(float $costDiff, float $techDiff, float $supplyDiff): string
    {
        if (abs($costDiff) > abs($techDiff) && abs($costDiff) > abs($supplyDiff / 100)) {
            return 'cost_arbitrage';
        } elseif (abs($techDiff) > abs($supplyDiff / 100)) {
            return 'tech_arbitrage';
        } else {
            return 'supply_arbitrage';
        }
    }

    public function findIndustryMigrationTargets(): array
    {
        $targets = [];

        foreach ($this->regions as $region) {
            if ($region->getCostAdvantage() > 0.5 && $region->getGrowthRate() > 0.015) {
                $targets[] = [
                    'region' => $region,
                    'suitability_score' => $region->getCostAdvantage() * 0.6 + $region->getGrowthRate() * 40,
                    'reason' => 'Low cost + High growth',
                ];
            }
        }

        usort($targets, function ($a, $b) {
            return $b['suitability_score'] <=> $a['suitability_score'];
        });

        return $targets;
    }

    public function tick(): array
    {
        Log::info("[RegionSystem] Starting region system tick", [
            'system_id' => $this->systemId,
        ]);

        foreach ($this->regions as $region) {
            $currentGrowth = $region->getGrowthRate();
            $techLevel = $region->getTechnologyLevel();
            
            $newGrowth = $currentGrowth + ($techLevel - 1) * 0.005;
            $region->setGrowthRate(max(-0.05, min(0.1, $newGrowth)));

            $newTech = $techLevel * (1 + 0.0005);
            $region->setTechnologyLevel($newTech);
        }

        $arbitrage = $this->findArbitrageOpportunities();
        $migrationTargets = $this->findIndustryMigrationTargets();

        $this->updatedAt = Carbon::now();

        $result = [
            'system_id' => $this->systemId,
            'tick_at' => Carbon::now()->toDateTimeString(),
            'arbitrage_opportunities' => count($arbitrage),
            'migration_targets' => count($migrationTargets),
            'top_arbitrage' => array_slice($arbitrage, 0, 3),
            'top_migration_targets' => array_slice($migrationTargets, 0, 3),
        ];

        Log::info("[RegionSystem] Region system tick complete", $result);

        return $result;
    }

    public function getRegionCount(): int
    {
        return count($this->regions);
    }

    public function toArray(): array
    {
        return [
            'system_id' => $this->systemId,
            'region_count' => $this->getRegionCount(),
            'regions' => array_map(function (EconomicRegion $region) {
                return $region->toArray();
            }, $this->regions),
            'config' => $this->config,
            'metadata' => $this->metadata,
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Region System】\n";
        $text .= "System ID: {$this->systemId}\n";
        $text .= "Regions: {$this->getRegionCount()}\n\n";

        foreach ($this->regions as $region) {
            $text .= $region->toText() . "\n";
        }

        $arbitrage = $this->findArbitrageOpportunities();
        if (count($arbitrage) > 0) {
            $text .= "\n💱 Arbitrage Opportunities: " . count($arbitrage) . "\n";
        }

        return $text;
    }
}
