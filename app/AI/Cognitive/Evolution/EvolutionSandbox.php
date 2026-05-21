<?php

namespace App\AI\Cognitive\Evolution;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class EvolutionSandbox
{
    protected string $sandboxId;
    protected array $config;
    protected array $population;
    protected array $generationHistory;
    protected int $currentGeneration;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->sandboxId = uniqid('evolution_sandbox_', true);
        $defaultStrategy = config('ai_constraints.strategy', []);
        $this->config = array_merge([
            'population_size' => $defaultStrategy['sandbox_population_size'] ?? 100,
            'max_generations' => 100,
            'mutation_rate' => $defaultStrategy['mutation_rate'] ?? 0.12,
            'crossover_rate' => 0.5,
            'selection_pressure' => 0.3,
            'elite_rate' => 0.2,
            'isolation_enabled' => true,
        ], $config);
        $this->population = [];
        $this->generationHistory = [];
        $this->currentGeneration = 0;
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getSandboxId(): string
    {
        return $this->sandboxId;
    }

    public function initializePopulation(array $historicalTrace = []): void
    {
        Log::info("[EvolutionSandbox] Initializing evolution population", [
            'sandbox_id' => $this->sandboxId,
            'population_size' => $this->config['population_size'],
        ]);

        $this->population = [];
        for ($i = 0; $i < $this->config['population_size']; $i++) {
            $genome = StrategyGenome::make($this->currentGeneration);
            $genome->setFitness($this->evaluateFitness($genome, $this->pickHistoricalScenario($historicalTrace)));
            $this->population[] = $genome;
        }

        $this->recordGeneration();
        $this->updatedAt = Carbon::now();

        Log::info("[EvolutionSandbox] Population initialized", [
            'best_fitness' => $this->getBestFitness(),
        ]);
    }

    public function evolve(): array
    {
        $this->currentGeneration++;

        Log::info("[EvolutionSandbox] Starting evolution generation #{$this->currentGeneration}", [
            'sandbox_id' => $this->sandboxId,
        ]);

        $evolutionResult = [
            'generation_id' => uniqid('evo_gen_', true),
            'generation_number' => $this->currentGeneration,
            'started_at' => Carbon::now()->toDateTimeString(),
        ];

        $this->population = $this->sortPopulationByFitness($this->population);
        
        $newPopulation = [];
        $eliteCount = (int)($this->config['elite_rate'] * $this->config['population_size']);
        
        for ($i = 0; $i < $eliteCount; $i++) {
            $elite = clone $this->population[$i];
            $newPopulation[] = $elite;
        }

        while (count($newPopulation) < $this->config['population_size']) {
            $parentA = $this->selectParent();
            $parentB = $this->selectParent();

            if (mt_rand(0, 100) < $this->config['crossover_rate'] * 100) {
                $child = StrategyGenome::crossover($parentA, $parentB);
            } else {
                $child = clone (mt_rand(0, 1) ? $parentA : $parentB);
                $child->generation = $this->currentGeneration;
            }

            $child = $child->mutate($this->config['mutation_rate']);
            $child->setFitness($this->evaluateFitness($child));
            $newPopulation[] = $child;
        }

        $this->population = $newPopulation;
        $this->recordGeneration();

        $evolutionResult['population_size'] = count($this->population);
        $evolutionResult['best_fitness'] = $this->getBestFitness();
        $evolutionResult['avg_fitness'] = $this->getAverageFitness();
        $evolutionResult['best_genome'] = $this->getBestGenome() ? $this->getBestGenome()->toArray() : null;
        $evolutionResult['diversity'] = $this->calculatePopulationDiversity();
        $evolutionResult['completed_at'] = Carbon::now()->toDateTimeString();

        $this->updatedAt = Carbon::now();

        Log::info("[EvolutionSandbox] Evolution generation #{$this->currentGeneration} complete", [
            'best_fitness' => $evolutionResult['best_fitness'],
            'avg_fitness' => $evolutionResult['avg_fitness'],
        ]);

        return $evolutionResult;
    }

    protected function evaluateFitness(StrategyGenome $genome, array $performanceMetrics = []): float
    {
        if (empty($performanceMetrics)) {
            $fitness = 0;
            $fitness += (1 - $genome->getGene(StrategyGenome::GENE_RISK_TOLERANCE)) * 0.2;
            $fitness += $genome->getGene(StrategyGenome::GENE_INNOVATION_BIAS) * 0.2;
            $fitness += $genome->getGene(StrategyGenome::GENE_COOPERATION_FACTOR) * 0.15;
            $fitness += $genome->getGene(StrategyGenome::GENE_LONG_TERM_ORIENTATION) * 0.2;
            $fitness += $genome->getGene(StrategyGenome::GENE_ADAPTABILITY) * 0.15;
            $fitness += $genome->getGene(StrategyGenome::GENE_EXPLORATION_RATE) * 0.1;
            $fitness += (mt_rand(-10, 10) / 100);

            return max(0.0, min(1.0, $fitness));
        }

        $adaptationScore = $this->calculateAdaptationScore($performanceMetrics);
        $stability = ($genome->getGene(StrategyGenome::GENE_LONG_TERM_ORIENTATION) * 0.2)
            + ((1 - $genome->getGene(StrategyGenome::GENE_AGGRESSION_FACTOR)) * 0.15)
            + ($genome->getGene(StrategyGenome::GENE_CONSERVATISM) * 0.15);

        return max(0.0, min(1.0, ($adaptationScore * 0.7) + ($stability * 0.3)));
    }

    public function spawnVirtualForks(array $historicalEvents, int $count = 100): array
    {
        $variants = [];
        $source = StrategyGenome::make($this->currentGeneration);

        $mutationRange = config('ai_constraints.strategy.mutation_range', 0.18);

        for ($i = 0; $i < $count; $i++) {
            $variant = $source->mutate($this->config['mutation_rate'], $mutationRange);
            $performance = $this->simulateScenarioForGenome($variant, $this->pickHistoricalScenario($historicalEvents));
            $variant->setFitness($this->evaluateFitness($variant, $performance));
            $variants[] = [
                'variant' => $variant,
                'performance' => $performance,
            ];
        }

        usort($variants, function ($a, $b) {
            return $b['variant']->getFitness() <=> $a['variant']->getFitness();
        });

        return array_slice($variants, 0, min($count, count($variants)));
    }

    public function stressTestVariants(array $historicalTrace, int $topN = 10): array
    {
        $results = [];
        $traceCount = count($historicalTrace);

        foreach ($this->population as $variant) {
            $scenario = $this->pickHistoricalScenario($historicalTrace);
            $performance = $this->simulateScenarioForGenome($variant, $scenario);
            $variant->setFitness($this->evaluateFitness($variant, $performance));

            $results[] = [
                'variant_id' => $variant->getGenomeId(),
                'fitness' => $variant->getFitness(),
                'performance' => $performance,
            ];
        }

        usort($results, fn($a, $b) => $b['fitness'] <=> $a['fitness']);
        return array_slice($results, 0, $topN);
    }

    protected function simulateScenarioForGenome(StrategyGenome $genome, array $scenario): array
    {
        $riskTolerance = $genome->getGene(StrategyGenome::GENE_RISK_TOLERANCE);
        $innovation = $genome->getGene(StrategyGenome::GENE_INNOVATION_BIAS);
        $aggression = $genome->getGene(StrategyGenome::GENE_AGGRESSION_FACTOR);
        $conservatism = $genome->getGene(StrategyGenome::GENE_CONSERVATISM);
        $adaptability = $genome->getGene(StrategyGenome::GENE_ADAPTABILITY);

        $capitalTurnover = max(0.05, min(1.0, 0.3 + $aggression * 0.45 + $adaptability * 0.2 - ($scenario['supply_disruption'] ?? 0.1)));
        $profitMargin = max(0.01, min(1.0, 0.10 + $innovation * 0.35 + $riskTolerance * 0.15 - (($scenario['margin_pressure'] ?? 0.05))));
        $supplyChainRisk = max(0.0, min(1.0, ($scenario['supply_chain_risk'] ?? 0.2) + (1 - $riskTolerance) * 0.3 + $aggression * 0.15));
        $cashReserve = max(0.0, min(1.0, 0.2 + $conservatism * 0.25 - ($scenario['cash_drain'] ?? 0.1)));

        return [
            'capital_turnover_rate' => $capitalTurnover,
            'profit_margin' => $profitMargin,
            'supply_chain_risk' => $supplyChainRisk,
            'cash_reserve_level' => $cashReserve,
        ];
    }

    protected function calculateAdaptationScore(array $metrics): float
    {
        $turnover = $metrics['capital_turnover_rate'] ?? 0.0;
        $margin = $metrics['profit_margin'] ?? 0.0;
        $risk = $metrics['supply_chain_risk'] ?? 0.0;

        $score = ($turnover * 0.4) + ($margin * 0.3) - ($risk * 0.3);
        return max(0.0, min(1.0, $score));
    }

    protected function pickHistoricalScenario(array $historicalTrace): array
    {
        if (empty($historicalTrace)) {
            return [
                'supply_disruption' => 0.12,
                'margin_pressure' => 0.08,
                'supply_chain_risk' => 0.22,
                'cash_drain' => 0.12,
            ];
        }

        return $historicalTrace[array_rand($historicalTrace)];
    }

    protected function sortPopulationByFitness(array $population): array
    {
        usort($population, function (StrategyGenome $a, StrategyGenome $b) {
            return $b->getFitness() <=> $a->getFitness();
        });
        return $population;
    }

    protected function selectParent(): StrategyGenome
    {
        $this->population = $this->sortPopulationByFitness($this->population);
        $selectionCount = max(2, (int)($this->config['selection_pressure'] * count($this->population)));
        $candidates = array_slice($this->population, 0, $selectionCount);
        return $candidates[array_rand($candidates)];
    }

    protected function recordGeneration(): void
    {
        $this->generationHistory[] = [
            'generation' => $this->currentGeneration,
            'best_fitness' => $this->getBestFitness(),
            'avg_fitness' => $this->getAverageFitness(),
            'population_size' => count($this->population),
            'recorded_at' => Carbon::now()->toDateTimeString(),
        ];

        if (count($this->generationHistory) > 1000) {
            array_shift($this->generationHistory);
        }
    }

    protected function calculatePopulationDiversity(): float
    {
        if (count($this->population) < 2) {
            return 0;
        }

        $totalSimilarity = 0;
        $comparisonCount = 0;

        for ($i = 0; $i < count($this->population); $i++) {
            for ($j = $i + 1; $j < count($this->population); $j++) {
                $totalSimilarity += $this->population[$i]->calculateSimilarity($this->population[$j]);
                $comparisonCount++;
            }
        }

        $avgSimilarity = $comparisonCount > 0 ? $totalSimilarity / $comparisonCount : 0;
        return 1 - $avgSimilarity;
    }

    public function getBestGenome(): ?StrategyGenome
    {
        $sorted = $this->sortPopulationByFitness($this->population);
        return $sorted[0] ?? null;
    }

    public function getBestFitness(): float
    {
        $best = $this->getBestGenome();
        return $best ? $best->getFitness() : 0;
    }

    public function getAverageFitness(): float
    {
        if (empty($this->population)) {
            return 0;
        }
        $total = array_sum(array_map(fn($g) => $g->getFitness(), $this->population));
        return $total / count($this->population);
    }

    public function getPopulation(): array
    {
        return $this->population;
    }

    public function getCurrentGeneration(): int
    {
        return $this->currentGeneration;
    }

    public function getGenerationHistory(): array
    {
        return $this->generationHistory;
    }

    public function toArray(): array
    {
        return [
            'sandbox_id' => $this->sandboxId,
            'config' => $this->config,
            'current_generation' => $this->currentGeneration,
            'population_size' => count($this->population),
            'best_fitness' => $this->getBestFitness(),
            'avg_fitness' => $this->getAverageFitness(),
            'generation_history_count' => count($this->generationHistory),
            'isolation_enabled' => $this->config['isolation_enabled'],
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Evolution Sandbox】\n";
        $text .= "Sandbox ID: {$this->sandboxId}\n";
        $text .= "Generation: {$this->currentGeneration}\n";
        $text .= "Population Size: " . count($this->population) . "\n";
        $text .= "Best Fitness: " . number_format($this->getBestFitness(), 4) . "\n";
        $text .= "Average Fitness: " . number_format($this->getAverageFitness(), 4) . "\n";
        $text .= "Diversity: " . number_format($this->calculatePopulationDiversity() * 100, 1) . "%\n";
        $text .= "Mutation Rate: " . ($this->config['mutation_rate'] * 100) . "%\n";
        $text .= "Crossover Rate: " . ($this->config['crossover_rate'] * 100) . "%\n";
        $text .= "Isolation: " . ($this->config['isolation_enabled'] ? '✅ Enabled (Sandbox)' : '❌ Disabled') . "\n";
        $text .= "Generation History: " . count($this->generationHistory) . " records\n";

        if ($best = $this->getBestGenome()) {
            $text .= "\nBest Genome:\n";
            $text .= "  Genome ID: {$best->getGenomeId()}\n";
            $text .= "  Fitness: " . number_format($best->getFitness(), 4) . "\n";
        }

        return $text;
    }
}
