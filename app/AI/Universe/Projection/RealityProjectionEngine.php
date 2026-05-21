<?php

namespace App\AI\Universe\Projection;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class RealityProjectionEngine
{
    protected string $engineId;
    protected array $config;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->engineId = uniqid('projection_', true);
        $this->config = array_merge([
            'risk_threshold' => 0.7,
            'opportunity_threshold' => 0.6,
        ], $config);
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getEngineId(): string
    {
        return $this->engineId;
    }

    public function project(array $universeState): array
    {
        Log::info("[RealityProjectionEngine] Starting reality projection", [
            'engine_id' => $this->engineId,
        ]);

        $projection = [
            'projection_id' => uniqid('proj_', true),
            'started_at' => Carbon::now()->toDateTimeString(),
        ];

        $projection['economic_trends'] = $this->extractTrends($universeState);
        $projection['risk_signals'] = $this->extractRisks($universeState);
        $projection['opportunity_map'] = $this->extractOpportunities($universeState);
        $projection['completed_at'] = Carbon::now()->toDateTimeString();

        $this->updatedAt = Carbon::now();

        Log::info("[RealityProjectionEngine] Reality projection complete", [
            'projection_id' => $projection['projection_id'],
        ]);

        return $projection;
    }

    protected function extractTrends(array $universeState): array
    {
        $civilizations = $universeState['civilizations'] ?? [];
        $trends = [];

        $totalGdp = 0;
        $totalTech = 0;
        $civCount = count($civilizations);

        foreach ($civilizations as $civ) {
            $totalGdp += $civ->gdp;
            $totalTech += $civ->techLevel;
        }

        $trends['global_gdp'] = $civCount > 0 ? $totalGdp / $civCount : 0;
        $trends['global_tech_level'] = $civCount > 0 ? $totalTech / $civCount : 0;
        $trends['civilization_count'] = $civCount;

        $resourceField = $universeState['resource_field'] ?? null;
        if ($resourceField) {
            $trends['scarcity_index'] = $resourceField->getScarcityIndex();
        }

        return $trends;
    }

    protected function extractRisks(array $universeState): array
    {
        $risks = [];
        $civilizations = $universeState['civilizations'] ?? [];

        $resourceField = $universeState['resource_field'] ?? null;
        if ($resourceField && $resourceField->getScarcityIndex() > 0.5) {
            $risks[] = [
                'type' => 'resource_scarcity',
                'severity' => 'high',
                'description' => 'Global resource scarcity exceeds 50%',
            ];
        }

        foreach ($civilizations as $civ) {
            if ($civ->stability < 0.3) {
                $risks[] = [
                    'type' => 'civilization_instability',
                    'severity' => 'medium',
                    'civilization' => $civ->name,
                    'description' => "{$civ->name} stability below 30%",
                ];
            }

            if (!empty($civ->enemies)) {
                $risks[] = [
                    'type' => 'conflict_risk',
                    'severity' => 'medium',
                    'civilization' => $civ->name,
                    'enemies_count' => count($civ->enemies),
                    'description' => "{$civ->name} has " . count($civ->enemies) . " enemies",
                ];
            }
        }

        return $risks;
    }

    protected function extractOpportunities(array $universeState): array
    {
        $opportunities = [];
        $civilizations = $universeState['civilizations'] ?? [];

        foreach ($civilizations as $civ) {
            if ($civ->techLevel > 1.5 && empty($civ->enemies)) {
                $opportunities[] = [
                    'type' => 'tech_partnership',
                    'potential' => 'high',
                    'civilization' => $civ->name,
                    'description' => "{$civ->name} has high tech level and no enemies",
                ];
            }

            if (count($civ->tradePartners) < 3) {
                $opportunities[] = [
                    'type' => 'trade_expansion',
                    'potential' => 'medium',
                    'civilization' => $civ->name,
                    'description' => "{$civ->name} has few trade partners",
                ];
            }
        }

        return $opportunities;
    }

    public function toArray(): array
    {
        return [
            'engine_id' => $this->engineId,
            'config' => $this->config,
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Reality Projection Engine】\n";
        $text .= "Engine ID: {$this->engineId}\n";
        $text .= "Risk Threshold: " . ($this->config['risk_threshold'] * 100) . "%\n";
        $text .= "Opportunity Threshold: " . ($this->config['opportunity_threshold'] * 100) . "%\n";

        return $text;
    }
}
