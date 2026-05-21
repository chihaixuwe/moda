<?php

namespace App\AI\Civilization;

use App\AI\Civilization\World\WorldStateEngine;
use App\AI\Civilization\Region\RegionSystem;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class CivilizationOS
{
    protected string $osId;
    protected WorldStateEngine $worldState;
    protected RegionSystem $regionSystem;
    protected array $config;
    protected array $metadata;
    protected array $evolutionHistory;
    protected int $cycleCount;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(
        WorldStateEngine $worldState = null,
        RegionSystem $regionSystem = null,
        array $config = []
    ) {
        $this->osId = uniqid('civilization_os_', true);
        $this->worldState = $worldState ?? WorldStateEngine::make();
        $this->regionSystem = $regionSystem ?? RegionSystem::make();
        $this->config = array_merge([
            'cycle_interval' => 1,
            'max_history' => 1000,
            'enable_evolution' => true,
        ], $config);
        $this->metadata = [];
        $this->evolutionHistory = [];
        $this->cycleCount = 0;
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(
        WorldStateEngine $worldState = null,
        RegionSystem $regionSystem = null,
        array $config = []
    ): self {
        return new self($worldState, $regionSystem, $config);
    }

    public function getOsId(): string
    {
        return $this->osId;
    }

    public function getWorldState(): WorldStateEngine
    {
        return $this->worldState;
    }

    public function getRegionSystem(): RegionSystem
    {
        return $this->regionSystem;
    }

    public function getCycleCount(): int
    {
        return $this->cycleCount;
    }

    public function evolve(): array
    {
        $this->cycleCount++;

        Log::info("[CivilizationOS] Starting evolution cycle #{$this->cycleCount}", [
            'os_id' => $this->osId,
        ]);

        $cycleResult = [
            'os_id' => $this->osId,
            'cycle_number' => $this->cycleCount,
            'started_at' => Carbon::now()->toDateTimeString(),
        ];

        try {
            $cycleResult['world_state'] = $this->worldState->tick();
            $cycleResult['region_system'] = $this->regionSystem->tick();
            $cycleResult['civilization_actions'] = $this->generateCivilizationActions($cycleResult);
            $cycleResult['success'] = true;
            $cycleResult['completed_at'] = Carbon::now()->toDateTimeString();

        } catch (\Exception $e) {
            Log::error("[CivilizationOS] Evolution cycle failed", [
                'error' => $e->getMessage(),
            ]);

            $cycleResult['success'] = false;
            $cycleResult['error'] = $e->getMessage();
            $cycleResult['completed_at'] = Carbon::now()->toDateTimeString();
        }

        $this->evolutionHistory[] = $cycleResult;

        if (count($this->evolutionHistory) > $this->config['max_history']) {
            array_shift($this->evolutionHistory);
        }

        $this->updatedAt = Carbon::now();

        Log::info("[CivilizationOS] Evolution cycle #{$this->cycleCount} complete", [
            'success' => $cycleResult['success'] ?? false,
        ]);

        return $cycleResult;
    }

    protected function generateCivilizationActions(array $cycleResult): array
    {
        $actions = [];

        $scarceResources = $this->worldState->findScarceResources();
        if (count($scarceResources) > 0) {
            $actions[] = [
                'type' => 'resource_allocation',
                'priority' => 'high',
                'description' => 'Scarce resources detected - reallocate resources',
                'resources' => array_slice($scarceResources, 0, 3),
            ];
        }

        $arbitrageOpportunities = $this->regionSystem->findArbitrageOpportunities();
        if (count($arbitrageOpportunities) > 0) {
            $actions[] = [
                'type' => 'arbitrage',
                'priority' => 'medium',
                'description' => 'Arbitrage opportunities detected',
                'opportunities' => array_slice($arbitrageOpportunities, 0, 2),
            ];
        }

        $migrationTargets = $this->regionSystem->findIndustryMigrationTargets();
        if (count($migrationTargets) > 0) {
            $actions[] = [
                'type' => 'industry_migration',
                'priority' => 'medium',
                'description' => 'Industry migration targets identified',
                'targets' => array_slice($migrationTargets, 0, 2),
            ];
        }

        return $actions;
    }

    public function getEvolutionHistory(): array
    {
        return $this->evolutionHistory;
    }

    public function getLatestCycle(): ?array
    {
        return end($this->evolutionHistory) ?: null;
    }

    public function toArray(): array
    {
        return [
            'os_id' => $this->osId,
            'cycle_count' => $this->cycleCount,
            'world_state' => $this->worldState->toArray(),
            'region_system' => $this->regionSystem->toArray(),
            'config' => $this->config,
            'metadata' => $this->metadata,
            'evolution_history_count' => count($this->evolutionHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "========================================\n";
        $text .= "  🌍 Civilization OS\n";
        $text .= "========================================\n\n";
        $text .= "OS ID: {$this->osId}\n";
        $text .= "Evolution Cycles: {$this->cycleCount}\n\n";
        $text .= "--- World State ---\n";
        $text .= $this->worldState->toText() . "\n";
        $text .= "\n--- Region System ---\n";
        $text .= $this->regionSystem->toText() . "\n";
        $text .= "\n========================================\n";
        $text .= "  AI = 文明结构设计者\n";
        $text .= "========================================\n";

        return $text;
    }
}
