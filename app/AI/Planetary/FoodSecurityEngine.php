<?php

namespace App\AI\Planetary;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class FoodSecurityEngine
{
    protected string $engineId;
    protected array $config;
    protected array $agriculturalState;
    protected array $securityHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const CROP_WHEAT = 'wheat';
    public const CROP_RICE = 'rice';
    public const CROP_CORN = 'corn';
    public const CROP_SOY = 'soy';

    public function __construct(array $config = [])
    {
        $this->engineId = uniqid('food_security_', true);
        $this->config = array_merge([
            'target_food_security' => 0.90,
            'famine_threshold' => 0.30,
            'climate_adaptation_enabled' => true,
        ], $config);
        $this->agriculturalState = $this->initializeAgriculturalState();
        $this->securityHistory = [];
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

    protected function initializeAgriculturalState(): array
    {
        return [
            'crops' => [
                self::CROP_WHEAT => ['yield' => 1.0, 'area' => 1.0, 'price' => 1.0],
                self::CROP_RICE => ['yield' => 1.0, 'area' => 1.0, 'price' => 1.0],
                self::CROP_CORN => ['yield' => 1.0, 'area' => 1.0, 'price' => 1.0],
                self::CROP_SOY => ['yield' => 1.0, 'area' => 1.0, 'price' => 1.0],
            ],
            'livestock' => ['cattle' => 1.0, 'poultry' => 1.0, 'pork' => 1.0],
            'fisheries' => ['capture' => 1.0, 'aquaculture' => 0.8],
            'food_inventory' => 1.0,
            'food_prices' => 1.0,
            'hunger_rate' => 0.10,
            'malnutrition_rate' => 0.15,
        ];
    }

    public function assess(array $planetaryState): array
    {
        Log::info("[FoodSecurityEngine] Assessing planetary food security", [
            'engine_id' => $this->engineId,
        ]);

        $assessment = [
            'assessment_id' => uniqid('food_assessment_', true),
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        $this->updateAgriculturalState($planetaryState);

        $assessment['agricultural_state'] = $this->agriculturalState;
        $assessment['crop_yields'] = $this->calculateCropYields();
        $assessment['food_supply'] = $this->calculateFoodSupply();
        $assessment['climate_impact'] = $this->assessClimateImpact($planetaryState);
        $assessment['war_impact'] = $this->assessWarImpact();
        $assessment['food_security_score'] = $this->calculateFoodSecurityScore();
        $assessment['security_change'] = $this->calculateSecurityChange();
        $assessment['famine_risk_zones'] = $this->identifyFamineRiskZones();
        $assessment['recommendations'] = $this->generateFoodSecurityRecommendations();

        $this->securityHistory[] = $assessment;
        $this->updatedAt = Carbon::now();

        Log::info("[FoodSecurityEngine] Food security assessment complete", [
            'food_security_score' => $assessment['food_security_score'],
            'famine_risk_zones' => count($assessment['famine_risk_zones']),
        ]);

        return $assessment;
    }

    protected function updateAgriculturalState(array $planetaryState): void
    {
        foreach ($this->agriculturalState['crops'] as &$crop) {
            $crop['yield'] *= (1 + (mt_rand(-3, 5) / 100));
            $crop['area'] *= (1 + (mt_rand(-1, 2) / 100));
            $crop['price'] *= (1 + (mt_rand(-5, 8) / 100));
        }

        foreach ($this->agriculturalState['livestock'] as &$livestock) {
            $livestock *= (1 + (mt_rand(-2, 3) / 100));
        }

        $this->agriculturalState['food_inventory'] *= (1 + (mt_rand(-5, 5) / 100));
        $this->agriculturalState['food_prices'] *= (1 + (mt_rand(-3, 5) / 100));
        $this->agriculturalState['hunger_rate'] = max(0.05, min(0.30, $this->agriculturalState['hunger_rate'] + (mt_rand(-1, 1) / 100)));
        $this->agriculturalState['malnutrition_rate'] = max(0.08, min(0.25, $this->agriculturalState['malnutrition_rate'] + (mt_rand(-1, 1) / 100)));
    }

    protected function calculateCropYields(): array
    {
        $yields = [];
        foreach ($this->agriculturalState['crops'] as $crop => $data) {
            $yields[$crop] = $data['yield'] * $data['area'];
        }
        return $yields;
    }

    protected function calculateFoodSupply(): array
    {
        $cropSupply = array_sum($this->calculateCropYields());
        $livestockSupply = array_sum($this->agriculturalState['livestock']);
        $fisherySupply = array_sum($this->agriculturalState['fisheries']);

        return [
            'crop_supply' => $cropSupply,
            'livestock_supply' => $livestockSupply,
            'fishery_supply' => $fisherySupply,
            'total_supply' => $cropSupply + $livestockSupply + $fisherySupply,
            'inventory' => $this->agriculturalState['food_inventory'],
        ];
    }

    protected function assessClimateImpact(array $planetaryState): array
    {
        $impact = [
            'drought_impact' => 0.1 + (mt_rand(0, 20) / 100),
            'flood_impact' => 0.08 + (mt_rand(0, 15) / 100),
            'heatwave_impact' => 0.12 + (mt_rand(0, 18) / 100),
            'total_impact' => 0.0,
        ];

        $impact['total_impact'] = ($impact['drought_impact'] + $impact['flood_impact'] + $impact['heatwave_impact']) / 3;

        return $impact;
    }

    protected function assessWarImpact(): array
    {
        return [
            'supply_chain_disruption' => 0.05 + (mt_rand(0, 15) / 100),
            'production_disruption' => 0.03 + (mt_rand(0, 10) / 100),
            'price_volatility' => 0.08 + (mt_rand(0, 12) / 100),
            'total_war_impact' => 0.0,
        ];
    }

    protected function calculateFoodSecurityScore(): float
    {
        $components = [];
        $components[] = $this->agriculturalState['food_inventory'];
        $components[] = 1 - $this->agriculturalState['hunger_rate'];
        $components[] = 1 - $this->agriculturalState['malnutrition_rate'];
        $components[] = 1 / max(0.5, $this->agriculturalState['food_prices']);

        $score = array_sum($components) / count($components);
        return max(0.0, min(1.0, $score));
    }

    protected function calculateSecurityChange(): float
    {
        $previous = end($this->securityHistory)['food_security_score'] ?? $this->config['target_food_security'];
        return $this->calculateFoodSecurityScore() - $previous;
    }

    protected function identifyFamineRiskZones(): array
    {
        $zones = [];
        $riskLevel = $this->calculateFoodSecurityScore();

        if ($riskLevel < $this->config['famine_threshold']) {
            $zones[] = [
                'zone' => 'global',
                'risk_level' => $riskLevel < 0.2 ? 'critical' : 'high',
                'reason' => 'Global food security below threshold',
                'timestamp' => Carbon::now()->toDateTimeString(),
            ];
        }

        return $zones;
    }

    protected function generateFoodSecurityRecommendations(): array
    {
        $recommendations = [];
        $score = $this->calculateFoodSecurityScore();

        if ($score < 0.7) {
            $recommendations[] = [
                'type' => 'emergency_food_aid',
                'priority' => 'critical',
                'reason' => 'Food security score critical',
            ];
        }

        if ($this->agriculturalState['hunger_rate'] > 0.15) {
            $recommendations[] = [
                'type' => 'hunger_relief_program',
                'priority' => 'high',
                'reason' => 'Hunger rate elevated',
            ];
        }

        if ($this->agriculturalState['food_prices'] > 1.2) {
            $recommendations[] = [
                'type' => 'price_stabilization',
                'priority' => 'high',
                'reason' => 'Food price volatility',
            ];
        }

        if ($this->config['climate_adaptation_enabled']) {
            $recommendations[] = [
                'type' => 'climate_resilient_crops',
                'priority' => 'medium',
                'reason' => 'Climate adaptation strategy',
            ];
        }

        return $recommendations;
    }

    public function toArray(): array
    {
        return [
            'engine_id' => $this->engineId,
            'config' => $this->config,
            'agricultural_state' => $this->agriculturalState,
            'security_history_count' => count($this->securityHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Food Security Engine】\n";
        $text .= "Engine ID: {$this->engineId}\n";
        $text .= "Target Food Security: " . ($this->config['target_food_security'] * 100) . "%\n";
        $text .= "Famine Threshold: " . ($this->config['famine_threshold'] * 100) . "%\n";
        $text .= "Hunger Rate: " . number_format($this->agriculturalState['hunger_rate'] * 100, 2) . "%\n";
        $text .= "Malnutrition Rate: " . number_format($this->agriculturalState['malnutrition_rate'] * 100, 2) . "%\n";
        $text .= "Climate Adaptation: " . ($this->config['climate_adaptation_enabled'] ? '✅ Enabled' : '❌ Disabled') . "\n";

        return $text;
    }
}
