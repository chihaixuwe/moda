<?php

namespace App\AI\Evolution;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class StrategyGenome
{
    public string $genomeId;
    public array $pricingRules;
    public array $riskPolicies;
    public array $supplierPreferences;
    public array $capitalAllocation;
    public array $inventoryRules;
    public float $fitness;
    public int $generation;
    public Carbon $createdAt;
    public Carbon $updatedAt;

    public function __construct(int $generation = 0)
    {
        $this->genomeId = uniqid('genome_', true);
        $this->generation = $generation;
        $this->fitness = 0.0;
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
        $this->initializeRandom();
    }

    public static function make(int $generation = 0): self
    {
        return new self($generation);
    }

    protected function initializeRandom(): void
    {
        $this->pricingRules = [
            'margin_target' => 0.15 + (mt_rand(-5, 10) / 100),
            'dynamic_pricing_enabled' => (bool)mt_rand(0, 1),
            'price_adjustment_speed' => 0.1 + (mt_rand(0, 20) / 100),
            'promotion_frequency' => 0.2 + (mt_rand(0, 30) / 100),
        ];

        $this->riskPolicies = [
            'max_inventory' => 1000 + mt_rand(-500, 500),
            'max_single_order' => 500 + mt_rand(-200, 200),
            'risk_tolerance' => 0.3 + (mt_rand(-20, 30) / 100),
            'stop_loss_threshold' => 0.1 + (mt_rand(0, 15) / 100),
        ];

        $this->supplierPreferences = [
            'priority_speed' => 0.4 + (mt_rand(-20, 30) / 100),
            'priority_cost' => 0.3 + (mt_rand(-20, 30) / 100),
            'priority_reliability' => 0.3 + (mt_rand(-20, 30) / 100),
            'diversification' => 0.5 + (mt_rand(-30, 30) / 100),
        ];

        $this->capitalAllocation = [
            'inventory' => 0.4 + (mt_rand(-20, 20) / 100),
            'marketing' => 0.2 + (mt_rand(-10, 10) / 100),
            'rnd' => 0.1 + (mt_rand(-5, 10) / 100),
            'cash_reserve' => 0.3 + (mt_rand(-15, 15) / 100),
        ];

        $this->inventoryRules = [
            'reorder_point' => 50 + mt_rand(-20, 30),
            'safety_stock' => 30 + mt_rand(-15, 20),
            'order_quantity' => 200 + mt_rand(-100, 100),
            'review_frequency' => 7 + mt_rand(-3, 7),
        ];
    }

    public function getGenomeId(): string
    {
        return $this->genomeId;
    }

    public function setFitness(float $fitness): void
    {
        $this->fitness = $fitness;
        $this->updatedAt = Carbon::now();
    }

    public function getFitness(): float
    {
        return $this->fitness;
    }

    public function getGeneration(): int
    {
        return $this->generation;
    }

    public function toArray(): array
    {
        return [
            'genome_id' => $this->genomeId,
            'generation' => $this->generation,
            'fitness' => $this->fitness,
            'pricing_rules' => $this->pricingRules,
            'risk_policies' => $this->riskPolicies,
            'supplier_preferences' => $this->supplierPreferences,
            'capital_allocation' => $this->capitalAllocation,
            'inventory_rules' => $this->inventoryRules,
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Strategy Genome】\n";
        $text .= "Genome ID: {$this->genomeId}\n";
        $text .= "Generation: {$this->generation}\n";
        $text .= "Fitness: " . number_format($this->fitness, 4) . "\n";
        $text .= "Pricing Margin Target: " . number_format($this->pricingRules['margin_target'] * 100, 2) . "%\n";
        $text .= "Risk Tolerance: " . number_format($this->riskPolicies['risk_tolerance'] * 100, 2) . "%\n";
        $text .= "Inventory Allocation: " . number_format($this->capitalAllocation['inventory'] * 100, 2) . "%\n";

        return $text;
    }
}
