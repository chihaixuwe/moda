<?php

namespace App\AI\Universe;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class EconomicPhysicsEngine
{
    protected string $engineId;
    protected array $config;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->engineId = uniqid('econ_physics_', true);
        $this->config = array_merge([
            'conservation_enabled' => true,
            'trade_gain_rate' => 0.05,
            'war_cost_rate' => 0.1,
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

    public function apply(array &$universe): void
    {
        Log::info("[EconomicPhysicsEngine] Applying economic physics", [
            'engine_id' => $this->engineId,
        ]);

        $civilizations = $universe['civilizations'] ?? [];

        foreach ($civilizations as &$civ) {
            $this->applyGrowth($civ);
            $this->applyResourceConsumption($civ);
            $this->applyTechDiffusion($civ, $civilizations);
        }

        $universe['civilizations'] = $civilizations;
        $this->updatedAt = Carbon::now();

        Log::info("[EconomicPhysicsEngine] Economic physics applied", [
            'engine_id' => $this->engineId,
            'civ_count' => count($civilizations),
        ]);
    }

    protected function applyGrowth(CivilizationNode &$civ): void
    {
        $growthMultiplier = 1.0;
        $growthMultiplier *= (1 + ($civ->techLevel - 1) * 0.1);
        $growthMultiplier *= $civ->stability;
        $civ->grow($growthMultiplier);
    }

    protected function applyResourceConsumption(CivilizationNode &$civ): void
    {
        $consumptionRate = 0.01 * ($civ->gdp / 100);
        $civ->resourceAccess = max(0.1, $civ->resourceAccess - $consumptionRate);
    }

    protected function applyTechDiffusion(CivilizationNode &$civ, array $civilizations): void
    {
        foreach ($civilizations as $otherCiv) {
            if ($otherCiv->id === $civ->id) {
                continue;
            }

            $isTradePartner = in_array($otherCiv->id, $civ->tradePartners);
            $isAlly = in_array($otherCiv->id, $civ->alliances);

            if ($isTradePartner || $isAlly) {
                $diffusionRate = $isAlly ? 0.02 : 0.01;
                $techGap = $otherCiv->techLevel - $civ->techLevel;

                if ($techGap > 0) {
                    $civ->techLevel += $techGap * $diffusionRate;
                }
            }
        }
    }

    public function calculateTradeGain(CivilizationNode $civA, CivilizationNode $civB): float
    {
        $complementarity = abs($civA->attributes['type'] !== $civB->attributes['type'] ? 1.0 : 0.5);
        $distance = 0.5;
        return $this->config['trade_gain_rate'] * $complementarity * (1 - $distance);
    }

    public function calculateWarCost(CivilizationNode $civA, CivilizationNode $civB): float
    {
        $powerBalance = min($civA->calculatePower(), $civB->calculatePower()) / max($civA->calculatePower(), $civB->calculatePower());
        return $this->config['war_cost_rate'] * (1 - $powerBalance);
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
        $text = "【Economic Physics Engine】\n";
        $text .= "Engine ID: {$this->engineId}\n";
        $text .= "Conservation Enabled: " . ($this->config['conservation_enabled'] ? 'Yes' : 'No') . "\n";
        $text .= "Trade Gain Rate: " . ($this->config['trade_gain_rate'] * 100) . "%\n";
        $text .= "War Cost Rate: " . ($this->config['war_cost_rate'] * 100) . "%\n";

        return $text;
    }
}
