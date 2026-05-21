<?php

namespace App\AI\Planetary;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class CivilizationStabilityIndex
{
    protected string $indexId;
    protected array $config;
    protected array $stabilityComponents;
    protected array $indexHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const COMPONENT_FOOD = 'food_security';
    public const COMPONENT_ENERGY = 'energy_stability';
    public const COMPONENT_ECONOMIC = 'economic_health';
    public const COMPONENT_GEOPOLITICAL = 'geopolitical_balance';
    public const COMPONENT_AI = 'ai_alignment';

    public function __construct(array $config = [])
    {
        $this->indexId = uniqid('civilization_stability_', true);
        $this->config = array_merge([
            'stability_threshold_critical' => 0.4,
            'stability_threshold_warning' => 0.6,
            'target_stability' => 0.85,
        ], $config);
        $this->stabilityComponents = $this->initializeStabilityComponents();
        $this->indexHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getIndexId(): string
    {
        return $this->indexId;
    }

    protected function initializeStabilityComponents(): array
    {
        return [
            self::COMPONENT_FOOD => [
                'name' => 'Food Security',
                'weight' => 0.25,
                'score' => 0.80,
            ],
            self::COMPONENT_ENERGY => [
                'name' => 'Energy Stability',
                'weight' => 0.25,
                'score' => 0.75,
            ],
            self::COMPONENT_ECONOMIC => [
                'name' => 'Economic Health',
                'weight' => 0.20,
                'score' => 0.70,
            ],
            self::COMPONENT_GEOPOLITICAL => [
                'name' => 'Geopolitical Balance',
                'weight' => 0.15,
                'score' => 0.65,
            ],
            self::COMPONENT_AI => [
                'name' => 'AI Alignment',
                'weight' => 0.15,
                'score' => 0.70,
            ],
        ];
    }

    public function calculate(array $planetaryState, array $cycleResult): array
    {
        Log::info("[CivilizationStabilityIndex] Calculating civilization stability index", [
            'index_id' => $this->indexId,
        ]);

        $calculation = [
            'calculation_id' => uniqid('stability_calc_', true),
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        $this->updateFoodSecurity($planetaryState, $cycleResult);
        $this->updateEnergyStability($planetaryState, $cycleResult);
        $this->updateEconomicHealth($planetaryState, $cycleResult);
        $this->updateGeopoliticalBalance($planetaryState, $cycleResult);
        $this->updateAIAlignment($planetaryState, $cycleResult);

        $calculation['stability_components'] = $this->stabilityComponents;
        $calculation['stability_index'] = $this->calculateStabilityIndex();
        $calculation['stability_status'] = $this->determineStabilityStatus($calculation['stability_index']);
        $calculation['weakest_components'] = $this->identifyWeakestComponents();
        $calculation['strongest_components'] = $this->identifyStrongestComponents();
        $calculation['stability_recommendations'] = $this->generateStabilityRecommendations($calculation['stability_index']);

        $this->indexHistory[] = $calculation;
        $this->updatedAt = Carbon::now();

        Log::info("[CivilizationStabilityIndex] Civilization stability index calculation complete", [
            'stability_index' => $calculation['stability_index'],
            'stability_status' => $calculation['stability_status'],
        ]);

        return $calculation;
    }

    protected function updateFoodSecurity(array $planetaryState, array $cycleResult): void
    {
        $foodSecurity = $cycleResult['phase_2_food']['food_security_score'] ?? 0.8;
        $this->stabilityComponents[self::COMPONENT_FOOD]['score'] = $foodSecurity;
    }

    protected function updateEnergyStability(array $planetaryState, array $cycleResult): void
    {
        $energyBalance = $cycleResult['phase_1_energy']['grid_state']['stability'] ?? 0.75;
        $this->stabilityComponents[self::COMPONENT_ENERGY]['score'] = $energyBalance;
    }

    protected function updateEconomicHealth(array $planetaryState, array $cycleResult): void
    {
        $planetaryStability = $planetaryState['stability'] ?? 0.75;
        $this->stabilityComponents[self::COMPONENT_ECONOMIC]['score'] = $planetaryStability;
    }

    protected function updateGeopoliticalBalance(array $planetaryState, array $cycleResult): void
    {
        $warRisk = $cycleResult['phase_5_risk']['risk_matrix'][PlanetaryRiskMatrix::RISK_WAR]['score'] ?? 0.25;
        $this->stabilityComponents[self::COMPONENT_GEOPOLITICAL]['score'] = 1 - $warRisk;
    }

    protected function updateAIAlignment(array $planetaryState, array $cycleResult): void
    {
        $aiRisk = $cycleResult['phase_5_risk']['risk_matrix'][PlanetaryRiskMatrix::RISK_AI]['score'] ?? 0.20;
        $this->stabilityComponents[self::COMPONENT_AI]['score'] = 1 - $aiRisk;
    }

    protected function calculateStabilityIndex(): float
    {
        $index = 0;
        foreach ($this->stabilityComponents as $component) {
            $index += $component['score'] * $component['weight'];
        }
        return max(0.0, min(1.0, $index));
    }

    protected function determineStabilityStatus(float $index): string
    {
        if ($index >= $this->config['target_stability']) {
            return 'excellent';
        } elseif ($index >= $this->config['stability_threshold_warning']) {
            return 'stable';
        } elseif ($index >= $this->config['stability_threshold_critical']) {
            return 'warning';
        }
        return 'critical';
    }

    protected function identifyWeakestComponents(): array
    {
        $weakest = [];
        $sorted = $this->stabilityComponents;
        usort($sorted, fn($a, $b) => $a['score'] <=> $b['score']);
        
        foreach (array_slice($sorted, 0, 2) as $component) {
            $weakest[] = [
                'name' => $component['name'],
                'score' => $component['score'],
                'weight' => $component['weight'],
            ];
        }
        
        return $weakest;
    }

    protected function identifyStrongestComponents(): array
    {
        $strongest = [];
        $sorted = $this->stabilityComponents;
        usort($sorted, fn($a, $b) => $b['score'] <=> $a['score']);
        
        foreach (array_slice($sorted, 0, 2) as $component) {
            $strongest[] = [
                'name' => $component['name'],
                'score' => $component['score'],
                'weight' => $component['weight'],
            ];
        }
        
        return $strongest;
    }

    protected function generateStabilityRecommendations(float $index): array
    {
        $recommendations = [];
        $weakest = $this->identifyWeakestComponents();

        foreach ($weakest as $component) {
            $recommendations[] = [
                'component' => $component['name'],
                'priority' => $component['score'] < $this->config['stability_threshold_critical'] ? 'critical' : 'high',
                'action' => 'strengthen_component',
                'reason' => "Weakest component: {$component['name']} (score: " . number_format($component['score'] * 100, 1) . "%)",
            ];
        }

        if ($index < $this->config['stability_threshold_warning']) {
            $recommendations[] = [
                'component' => 'overall',
                'priority' => $index < $this->config['stability_threshold_critical'] ? 'critical' : 'high',
                'action' => 'emergency_stabilization',
                'reason' => 'Civilization stability below warning threshold',
            ];
        }

        return $recommendations;
    }

    public function toArray(): array
    {
        return [
            'index_id' => $this->indexId,
            'config' => $this->config,
            'stability_components' => $this->stabilityComponents,
            'index_history_count' => count($this->indexHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $index = $this->calculateStabilityIndex();
        $status = $this->determineStabilityStatus($index);
        $statusEmoji = $status === 'excellent' ? '🟢' : 
                     ($status === 'stable' ? '🟡' : 
                     ($status === 'warning' ? '🟠' : '🔴'));

        $text = "【Civilization Stability Index】\n";
        $text .= "Index ID: {$this->indexId}\n";
        $text .= "{$statusEmoji} Stability Index: " . number_format($index * 100, 1) . "%\n";
        $text .= "Status: {$status}\n";
        $text .= "Target Stability: " . ($this->config['target_stability'] * 100) . "%\n";
        $text .= "Components:\n";

        foreach ($this->stabilityComponents as $key => $component) {
            $emoji = $component['score'] >= 0.7 ? '🟢' : ($component['score'] >= 0.5 ? '🟡' : '🔴');
            $text .= "  {$emoji} {$component['name']}: " . number_format($component['score'] * 100, 1) . "% (weight: " . number_format($component['weight'] * 100, 0) . "%)\n";
        }

        return $text;
    }
}
