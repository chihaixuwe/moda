<?php

namespace App\AI\Civilization\Economy;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class CapitalAllocationEngine
{
    protected string $engineId;
    protected array $config;
    protected array $sectors;
    protected array $allocations;
    protected array $history;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const SECTOR_TECHNOLOGY = 'technology';
    public const SECTOR_ENERGY = 'energy';
    public const SECTOR_HEALTHCARE = 'healthcare';
    public const SECTOR_FINANCE = 'finance';
    public const SECTOR_MANUFACTURING = 'manufacturing';
    public const SECTOR_AI = 'ai';
    public const SECTOR_RESEARCH = 'research';
    public const SECTOR_INFRASTRUCTURE = 'infrastructure';

    public function __construct(array $config = [])
    {
        $this->engineId = uniqid('capital_allocation_', true);
        $this->config = array_merge([
            'total_capital' => 100000000,
            'rebalance_frequency' => 86400,
            'risk_tolerance' => 0.5,
            'min_allocation' => 0.01,
            'max_allocation' => 0.3,
        ], $config);
        $this->sectors = $this->initializeSectors();
        $this->allocations = [];
        $this->history = [];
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

    protected function initializeSectors(): array
    {
        return [
            self::SECTOR_TECHNOLOGY => ['name' => 'Technology', 'growth_rate' => 0.08, 'risk' => 0.4, 'weight' => 0.15],
            self::SECTOR_ENERGY => ['name' => 'Energy', 'growth_rate' => 0.04, 'risk' => 0.3, 'weight' => 0.12],
            self::SECTOR_HEALTHCARE => ['name' => 'Healthcare', 'growth_rate' => 0.06, 'risk' => 0.25, 'weight' => 0.1],
            self::SECTOR_FINANCE => ['name' => 'Finance', 'growth_rate' => 0.05, 'risk' => 0.35, 'weight' => 0.12],
            self::SECTOR_MANUFACTURING => ['name' => 'Manufacturing', 'growth_rate' => 0.03, 'risk' => 0.2, 'weight' => 0.1],
            self::SECTOR_AI => ['name' => 'AI', 'growth_rate' => 0.15, 'risk' => 0.5, 'weight' => 0.2],
            self::SECTOR_RESEARCH => ['name' => 'Research', 'growth_rate' => 0.1, 'risk' => 0.6, 'weight' => 0.13],
            self::SECTOR_INFRASTRUCTURE => ['name' => 'Infrastructure', 'growth_rate' => 0.02, 'risk' => 0.15, 'weight' => 0.08],
        ];
    }

    public function allocateCapital(): array
    {
        Log::info("[CapitalAllocationEngine] Allocating capital", [
            'engine_id' => $this->engineId,
            'total_capital' => $this->config['total_capital'],
        ]);

        $allocation = [
            'allocation_id' => uniqid('allocation_', true),
            'timestamp' => Carbon::now()->toDateTimeString(),
            'total_capital' => $this->config['total_capital'],
            'sector_allocations' => [],
        ];

        $rawWeights = [];
        foreach ($this->sectors as $sectorId => $sector) {
            $score = $this->calculateSectorScore($sector);
            $rawWeights[$sectorId] = $score;
        }

        $totalRaw = array_sum($rawWeights);
        $normalizedWeights = [];
        foreach ($rawWeights as $sectorId => $weight) {
            $normalizedWeights[$sectorId] = $weight / $totalRaw;
        }

        $normalizedWeights = $this->applyConstraints($normalizedWeights);

        foreach ($normalizedWeights as $sectorId => $weight) {
            $amount = $this->config['total_capital'] * $weight;
            $allocation['sector_allocations'][$sectorId] = [
                'sector' => $this->sectors[$sectorId]['name'],
                'weight' => $weight,
                'amount' => $amount,
                'expected_roi' => $this->calculateROI($sectorId),
                'risk' => $this->sectors[$sectorId]['risk'],
            ];
        }

        $this->allocations[] = $allocation;
        $this->history[] = $allocation;
        $this->updatedAt = Carbon::now();

        return $allocation;
    }

    protected function calculateSectorScore(array $sector): float
    {
        $growthScore = $sector['growth_rate'] * 2;
        $riskAdjustment = (1 - $sector['risk']) * (1 - $this->config['risk_tolerance']);
        $baseWeight = $sector['weight'];

        return ($growthScore * 0.4) + ($riskAdjustment * 0.3) + ($baseWeight * 0.3);
    }

    protected function applyConstraints(array $weights): array
    {
        $adjusted = $weights;

        foreach ($adjusted as $sectorId => $weight) {
            if ($weight < $this->config['min_allocation']) {
                $adjusted[$sectorId] = $this->config['min_allocation'];
            }
            if ($weight > $this->config['max_allocation']) {
                $adjusted[$sectorId] = $this->config['max_allocation'];
            }
        }

        $total = array_sum($adjusted);
        foreach ($adjusted as &$weight) {
            $weight = $weight / $total;
        }

        return $adjusted;
    }

    public function calculateROI(string $sectorId): float
    {
        if (!isset($this->sectors[$sectorId])) {
            return 0;
        }

        $sector = $this->sectors[$sectorId];
        $baseROI = $sector['growth_rate'];
        $riskPremium = $sector['risk'] * 0.02;

        return $baseROI + $riskPremium;
    }

    public function predictSectorGrowth(string $sectorId, int $years = 5): array
    {
        if (!isset($this->sectors[$sectorId])) {
            return [];
        }

        $sector = $this->sectors[$sectorId];
        $projections = [];
        $currentValue = 100;

        for ($year = 1; $year <= $years; $year++) {
            $growthFactor = 1 + $sector['growth_rate'] + (mt_rand(-20, 30) / 1000);
            $currentValue *= $growthFactor;
            $projections[$year] = [
                'year' => $year,
                'value' => $currentValue,
                'growth' => $growthFactor - 1,
            ];
        }

        return $projections;
    }

    public function optimizeCivilizationProfit(): array
    {
        Log::info("[CapitalAllocationEngine] Optimizing civilization profit", [
            'engine_id' => $this->engineId,
        ]);

        $allocation = $this->allocateCapital();
        $totalROI = 0;

        foreach ($allocation['sector_allocations'] as $sectorAlloc) {
            $totalROI += $sectorAlloc['weight'] * $sectorAlloc['expected_roi'];
        }

        return [
            'optimization_id' => uniqid('opt_profit_', true),
            'allocation' => $allocation,
            'expected_total_roi' => $totalROI,
            'expected_profit' => $this->config['total_capital'] * $totalROI,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function rebalanceEconomy(): array
    {
        Log::info("[CapitalAllocationEngine] Rebalancing economy", [
            'engine_id' => $this->engineId,
        ]);

        $currentAllocation = end($this->allocations);
        $newAllocation = $this->allocateCapital();

        $changes = [];
        foreach ($this->sectors as $sectorId => $sector) {
            $oldWeight = $currentAllocation['sector_allocations'][$sectorId]['weight'] ?? 0;
            $newWeight = $newAllocation['sector_allocations'][$sectorId]['weight'] ?? 0;
            $changes[$sectorId] = [
                'sector' => $sector['name'],
                'old_weight' => $oldWeight,
                'new_weight' => $newWeight,
                'change' => $newWeight - $oldWeight,
            ];
        }

        return [
            'rebalance_id' => uniqid('rebalance_', true),
            'old_allocation' => $currentAllocation,
            'new_allocation' => $newAllocation,
            'changes' => $changes,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function getSectors(): array
    {
        return $this->sectors;
    }

    public function getCurrentAllocation(): ?array
    {
        return end($this->allocations) ?: null;
    }

    public function getHistory(): array
    {
        return $this->history;
    }

    public function toArray(): array
    {
        return [
            'engine_id' => $this->engineId,
            'config' => $this->config,
            'sectors_count' => count($this->sectors),
            'allocations_count' => count($this->allocations),
            'history_count' => count($this->history),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Capital Allocation Engine】\n";
        $text .= "Engine ID: {$this->engineId}\n";
        $text .= "Total Capital: $" . number_format($this->config['total_capital']) . "\n";
        $text .= "Sectors: " . count($this->sectors) . "\n";
        $text .= "Allocations Made: " . count($this->allocations) . "\n";
        $text .= "Risk Tolerance: " . ($this->config['risk_tolerance'] * 100) . "%\n";
        $text .= "Max Allocation/Sector: " . ($this->config['max_allocation'] * 100) . "%\n";
        $text .= "🌌 Purpose: AI automatically decides where capital flows, where resources go, which sectors expand, which sectors decline\n";

        return $text;
    }
}
