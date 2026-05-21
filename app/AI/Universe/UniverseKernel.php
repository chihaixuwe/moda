<?php

namespace App\AI\Universe;

use App\AI\Universe\Projection\RealityProjectionEngine;
use App\AI\Universe\Projection\RiskFilter;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class UniverseKernel
{
    protected string $universeId;
    protected array $civilizations;
    protected ResourceField $resourceField;
    protected EconomicPhysicsEngine $econPhysicsEngine;
    protected TradeNetworkGraph $tradeNetwork;
    protected RealityProjectionEngine $projectionEngine;
    protected RiskFilter $riskFilter;
    protected array $config;
    protected array $tickHistory;
    protected int $tickCount;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(
        ResourceField $resourceField = null,
        EconomicPhysicsEngine $econPhysicsEngine = null,
        TradeNetworkGraph $tradeNetwork = null,
        RealityProjectionEngine $projectionEngine = null,
        RiskFilter $riskFilter = null,
        array $config = []
    ) {
        $this->universeId = uniqid('universe_', true);
        $this->civilizations = [];
        $this->resourceField = $resourceField ?? ResourceField::make();
        $this->econPhysicsEngine = $econPhysicsEngine ?? EconomicPhysicsEngine::make();
        $this->tradeNetwork = $tradeNetwork ?? TradeNetworkGraph::make();
        $this->projectionEngine = $projectionEngine ?? RealityProjectionEngine::make();
        $this->riskFilter = $riskFilter ?? RiskFilter::make();
        $this->config = array_merge([
            'max_civilizations' => 10,
            'simulation_speed' => 1,
        ], $config);
        $this->tickHistory = [];
        $this->tickCount = 0;
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(
        ResourceField $resourceField = null,
        EconomicPhysicsEngine $econPhysicsEngine = null,
        TradeNetworkGraph $tradeNetwork = null,
        RealityProjectionEngine $projectionEngine = null,
        RiskFilter $riskFilter = null,
        array $config = []
    ): self {
        return new self($resourceField, $econPhysicsEngine, $tradeNetwork, $projectionEngine, $riskFilter, $config);
    }

    public function getUniverseId(): string
    {
        return $this->universeId;
    }

    public function addCivilization(CivilizationNode $civ): void
    {
        if (count($this->civilizations) < $this->config['max_civilizations']) {
            $this->civilizations[$civ->id] = $civ;
            $this->updatedAt = Carbon::now();
        }
    }

    public function getCivilizations(): array
    {
        return $this->civilizations;
    }

    public function getCivilization(string $civId): ?CivilizationNode
    {
        return $this->civilizations[$civId] ?? null;
    }

    public function tick(): array
    {
        $this->tickCount++;

        Log::info("[UniverseKernel] Starting universe tick #{$this->tickCount}", [
            'universe_id' => $this->universeId,
        ]);

        $tickResult = [
            'tick_id' => uniqid('universe_tick_', true),
            'tick_number' => $this->tickCount,
            'started_at' => Carbon::now()->toDateTimeString(),
        ];

        try {
            $universeState = [
                'civilizations' => $this->civilizations,
                'resource_field' => $this->resourceField,
            ];

            $tickResult['phase_1_civilizations'] = $this->updateCivilizations();

            $this->resourceField->update($universeState);
            $tickResult['phase_2_resources'] = $this->resourceField->toArray();

            $this->econPhysicsEngine->apply($universeState);
            $tickResult['phase_3_econ_physics'] = $this->econPhysicsEngine->toArray();

            $this->tradeNetwork->recalculate($universeState);
            $tickResult['phase_4_trade_network'] = $this->tradeNetwork->toArray();

            $projectionState = [
                'civilizations' => $this->civilizations,
                'resource_field' => $this->resourceField,
            ];
            $tickResult['phase_5_projection'] = $this->projectionEngine->project($projectionState);

            $tickResult['phase_6_risk_filter'] = $this->riskFilter->filter($tickResult['phase_5_projection']);

            $tickResult['status'] = 'completed';
            $tickResult['success'] = true;
            $tickResult['completed_at'] = Carbon::now()->toDateTimeString();

        } catch (\Exception $e) {
            Log::error("[UniverseKernel] Universe tick failed", [
                'error' => $e->getMessage(),
                'exception' => $e->getTraceAsString(),
            ]);

            $tickResult['status'] = 'failed';
            $tickResult['error'] = $e->getMessage();
            $tickResult['success'] = false;
            $tickResult['completed_at'] = Carbon::now()->toDateTimeString();
        }

        $this->tickHistory[] = $tickResult;
        $this->updatedAt = Carbon::now();

        Log::info("[UniverseKernel] Universe tick #{$this->tickCount} complete", [
            'success' => $tickResult['success'] ?? false,
        ]);

        return $tickResult;
    }

    protected function updateCivilizations(): array
    {
        $result = [];

        foreach ($this->civilizations as $civId => $civ) {
            $result[$civId] = $civ->toArray();
        }

        return $result;
    }

    public function getTickHistory(): array
    {
        return $this->tickHistory;
    }

    public function getLatestTick(): ?array
    {
        return end($this->tickHistory) ?: null;
    }

    public function getTickCount(): int
    {
        return $this->tickCount;
    }

    public function toArray(): array
    {
        $civilizationsArray = [];
        foreach ($this->civilizations as $civId => $civ) {
            $civilizationsArray[$civId] = $civ->toArray();
        }

        return [
            'universe_id' => $this->universeId,
            'civilizations' => $civilizationsArray,
            'resource_field' => $this->resourceField->toArray(),
            'econ_physics_engine' => $this->econPhysicsEngine->toArray(),
            'trade_network' => $this->tradeNetwork->toArray(),
            'projection_engine' => $this->projectionEngine->toArray(),
            'risk_filter' => $this->riskFilter->toArray(),
            'config' => $this->config,
            'tick_count' => $this->tickCount,
            'tick_history_count' => count($this->tickHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "========================================\n";
        $text .= "  🌌 Universe Kernel\n";
        $text .= "  (宇宙经济模拟操作系统)\n";
        $text .= "========================================\n\n";
        $text .= "Universe ID: {$this->universeId}\n";
        $text .= "Tick Count: {$this->tickCount}\n";
        $text .= "Civilizations: " . count($this->civilizations) . "\n\n";

        $text .= "--- Civilizations ---\n";
        foreach ($this->civilizations as $civ) {
            $text .= "  {$civ->name}: GDP=" . number_format($civ->gdp, 2) . " | Tech=" . number_format($civ->techLevel, 2) . "x\n";
        }

        $text .= "\n--- Resource Field ---\n";
        $text .= $this->resourceField->toText() . "\n";
        $text .= "\n--- Economic Physics Engine ---\n";
        $text .= $this->econPhysicsEngine->toText() . "\n";
        $text .= "\n--- Trade Network Graph ---\n";
        $text .= $this->tradeNetwork->toText() . "\n";
        $text .= "\n--- Reality Projection Engine ---\n";
        $text .= $this->projectionEngine->toText() . "\n";
        $text .= "\n--- Risk Filter ---\n";
        $text .= $this->riskFilter->toText() . "\n";
        $text .= "\n========================================\n";
        $text .= "  Universe Economic Simulation OS = 多文明 + 多资源 + 多规则的超大规模模拟系统\n";
        $text .= "========================================\n";

        return $text;
    }
}
