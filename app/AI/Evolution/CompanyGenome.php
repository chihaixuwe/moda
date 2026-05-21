<?php

namespace App\AI\Evolution;

use Carbon\Carbon;

class CompanyGenome
{
    protected string $genomeId;
    protected float $riskTolerance;
    protected float $growthBias;
    protected string $supplierStrategy;
    protected string $inventoryStrategy;
    protected string $pricingStrategy;
    protected array $genomeData;
    protected int $generation;
    protected Carbon $createdAt;

    public const STRATEGY_LOW_COST = 'low_cost';
    public const STRATEGY_PREMIUM = 'premium';
    public const STRATEGY_BALANCED = 'balanced';

    public const INVENTORY_AGGRESSIVE = 'aggressive_stock';
    public const INVENTORY_CONSERVATIVE = 'conservative_stock';
    public const INVENTORY_JUST_IN_TIME = 'just_in_time';

    public const PRICING_DYNAMIC = 'dynamic';
    public const PRICING_FIXED = 'fixed';
    public const PRICING_COMPETITIVE = 'competitive';

    public function __construct(array $data = [])
    {
        $this->genomeId = uniqid('company_genome_', true);
        $this->riskTolerance = $data['risk_tolerance'] ?? 0.5;
        $this->growthBias = $data['growth_bias'] ?? 0.5;
        $this->supplierStrategy = $data['supplier_strategy'] ?? self::STRATEGY_BALANCED;
        $this->inventoryStrategy = $data['inventory_strategy'] ?? self::INVENTORY_CONSERVATIVE;
        $this->pricingStrategy = $data['pricing_strategy'] ?? self::PRICING_FIXED;
        $this->genomeData = $data;
        $this->generation = $data['generation'] ?? 1;
        $this->createdAt = Carbon::now();
    }

    public static function make(array $data = []): self
    {
        return new self($data);
    }

    public static function random(): self
    {
        return new self([
            'risk_tolerance' => mt_rand() / mt_getrandmax(),
            'growth_bias' => mt_rand() / mt_getrandmax(),
            'supplier_strategy' => [
                self::STRATEGY_LOW_COST,
                self::STRATEGY_PREMIUM,
                self::STRATEGY_BALANCED,
            ][array_rand([
                self::STRATEGY_LOW_COST,
                self::STRATEGY_PREMIUM,
                self::STRATEGY_BALANCED,
            ])],
            'inventory_strategy' => [
                self::INVENTORY_AGGRESSIVE,
                self::INVENTORY_CONSERVATIVE,
                self::INVENTORY_JUST_IN_TIME,
            ][array_rand([
                self::INVENTORY_AGGRESSIVE,
                self::INVENTORY_CONSERVATIVE,
                self::INVENTORY_JUST_IN_TIME,
            ])],
            'pricing_strategy' => [
                self::PRICING_DYNAMIC,
                self::PRICING_FIXED,
                self::PRICING_COMPETITIVE,
            ][array_rand([
                self::PRICING_DYNAMIC,
                self::PRICING_FIXED,
                self::PRICING_COMPETITIVE,
            ])],
        ]);
    }

    public static function aggressive(): self
    {
        return new self([
            'risk_tolerance' => 0.8,
            'growth_bias' => 0.9,
            'supplier_strategy' => self::STRATEGY_LOW_COST,
            'inventory_strategy' => self::INVENTORY_AGGRESSIVE,
            'pricing_strategy' => self::PRICING_DYNAMIC,
        ]);
    }

    public static function conservative(): self
    {
        return new self([
            'risk_tolerance' => 0.2,
            'growth_bias' => 0.3,
            'supplier_strategy' => self::STRATEGY_PREMIUM,
            'inventory_strategy' => self::INVENTORY_CONSERVATIVE,
            'pricing_strategy' => self::PRICING_FIXED,
        ]);
    }

    public static function balanced(): self
    {
        return new self([
            'risk_tolerance' => 0.5,
            'growth_bias' => 0.5,
            'supplier_strategy' => self::STRATEGY_BALANCED,
            'inventory_strategy' => self::INVENTORY_CONSERVATIVE,
            'pricing_strategy' => self::PRICING_COMPETITIVE,
        ]);
    }

    public function getGenomeId(): string
    {
        return $this->genomeId;
    }

    public function getRiskTolerance(): float
    {
        return $this->riskTolerance;
    }

    public function setRiskTolerance(float $riskTolerance): self
    {
        $this->riskTolerance = max(0, min(1, $riskTolerance));
        return $this;
    }

    public function getGrowthBias(): float
    {
        return $this->growthBias;
    }

    public function setGrowthBias(float $growthBias): self
    {
        $this->growthBias = max(0, min(1, $growthBias));
        return $this;
    }

    public function getSupplierStrategy(): string
    {
        return $this->supplierStrategy;
    }

    public function setSupplierStrategy(string $supplierStrategy): self
    {
        $this->supplierStrategy = $supplierStrategy;
        return $this;
    }

    public function getInventoryStrategy(): string
    {
        return $this->inventoryStrategy;
    }

    public function setInventoryStrategy(string $inventoryStrategy): self
    {
        $this->inventoryStrategy = $inventoryStrategy;
        return $this;
    }

    public function getPricingStrategy(): string
    {
        return $this->pricingStrategy;
    }

    public function setPricingStrategy(string $pricingStrategy): self
    {
        $this->pricingStrategy = $pricingStrategy;
        return $this;
    }

    public function getGeneration(): int
    {
        return $this->generation;
    }

    public function setGeneration(int $generation): self
    {
        $this->generation = $generation;
        return $this;
    }

    public function getCreatedAt(): Carbon
    {
        return $this->createdAt;
    }

    public function mutate(float $mutationRate = 0.1): self
    {
        $newGenome = clone $this;
        $newGenome->genomeId = uniqid('company_genome_', true);
        $newGenome->generation = $this->generation + 1;
        $newGenome->createdAt = Carbon::now();

        if (mt_rand() / mt_getrandmax() < $mutationRate) {
            $delta = (mt_rand() / mt_getrandmax() - 0.5) * 0.2;
            $newGenome->riskTolerance = max(0, min(1, $this->riskTolerance + $delta));
        }

        if (mt_rand() / mt_getrandmax() < $mutationRate) {
            $delta = (mt_rand() / mt_getrandmax() - 0.5) * 0.2;
            $newGenome->growthBias = max(0, min(1, $this->growthBias + $delta));
        }

        if (mt_rand() / mt_getrandmax() < $mutationRate * 0.5) {
            $strategies = [
                self::STRATEGY_LOW_COST,
                self::STRATEGY_PREMIUM,
                self::STRATEGY_BALANCED,
            ];
            $newGenome->supplierStrategy = $strategies[array_rand($strategies)];
        }

        if (mt_rand() / mt_getrandmax() < $mutationRate * 0.5) {
            $strategies = [
                self::INVENTORY_AGGRESSIVE,
                self::INVENTORY_CONSERVATIVE,
                self::INVENTORY_JUST_IN_TIME,
            ];
            $newGenome->inventoryStrategy = $strategies[array_rand($strategies)];
        }

        if (mt_rand() / mt_getrandmax() < $mutationRate * 0.5) {
            $strategies = [
                self::PRICING_DYNAMIC,
                self::PRICING_FIXED,
                self::PRICING_COMPETITIVE,
            ];
            $newGenome->pricingStrategy = $strategies[array_rand($strategies)];
        }

        return $newGenome;
    }

    public function crossover(CompanyGenome $other): self
    {
        $newGenome = new self([
            'risk_tolerance' => ($this->riskTolerance + $other->riskTolerance) / 2,
            'growth_bias' => ($this->growthBias + $other->growthBias) / 2,
            'supplier_strategy' => mt_rand(0, 1) ? $this->supplierStrategy : $other->supplierStrategy,
            'inventory_strategy' => mt_rand(0, 1) ? $this->inventoryStrategy : $other->inventoryStrategy,
            'pricing_strategy' => mt_rand(0, 1) ? $this->pricingStrategy : $other->pricingStrategy,
            'generation' => max($this->generation, $other->generation) + 1,
        ]);

        return $newGenome;
    }

    public function toArray(): array
    {
        return [
            'genome_id' => $this->genomeId,
            'risk_tolerance' => $this->riskTolerance,
            'growth_bias' => $this->growthBias,
            'supplier_strategy' => $this->supplierStrategy,
            'inventory_strategy' => $this->inventoryStrategy,
            'pricing_strategy' => $this->pricingStrategy,
            'generation' => $this->generation,
            'created_at' => $this->createdAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Company Genome】\n";
        $text .= "Genome ID: {$this->genomeId}\n";
        $text .= "Generation: {$this->generation}\n";
        $text .= "Risk Tolerance: " . round($this->riskTolerance * 100, 1) . "%\n";
        $text .= "Growth Bias: " . round($this->growthBias * 100, 1) . "%\n";
        $text .= "Supplier Strategy: {$this->supplierStrategy}\n";
        $text .= "Inventory Strategy: {$this->inventoryStrategy}\n";
        $text .= "Pricing Strategy: {$this->pricingStrategy}\n";
        return $text;
    }
}
