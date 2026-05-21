<?php

namespace App\AI\Evolution;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class RecursiveEvolutionEngine
{
    protected string $engineId;
    protected array $config;
    protected int $generation;
    protected array $population;
    protected array $evolutionHistory;
    protected float $bestFitness;
    protected ?StrategyGenome $bestGenome;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->engineId = uniqid('recursive_evo_', true);
        $this->config = array_merge([
            'population_size' => 10,
            'max_generations' => 100,
            'mutation_rate' => 0.15,
            'crossover_rate' => 0.5,
            'selection_pressure' => 0.3,
            'elite_rate' => 0.2,
        ], $config);
        $this->generation = 0;
        $this->population = [];
        $this->evolutionHistory = [];
        $this->bestFitness = 0.0;
        $this->bestGenome = null;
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

    public function initializePopulation(): void
    {
        Log::info("[RecursiveEvolutionEngine] Initializing population", [
            'engine_id' => $this->engineId,
            'population_size' => $this->config['population_size'],
        ]);

        $this->population = [];
        for ($i = 0; $i < $this->config['population_size']; $i++) {
            $genome = StrategyGenome::make($this->generation);
            $genome->setFitness($this->evaluateFitness($genome));
            $this->population[] = $genome;
        }

        $this->updateBestGenome();
        $this->recordGeneration();
        $this->updatedAt = Carbon::now();

        Log::info("[RecursiveEvolutionEngine] Population initialized", [
            'best_fitness' => $this->bestFitness,
        ]);
    }

    public function evolve(): array
    {
        Log::info("[RecursiveEvolutionEngine] Starting evolution generation {$this->generation}", [
            'engine_id' => $this->engineId,
        ]);

        $this->generation++;

        $newPopulation = [];

        $eliteCount = (int)($this->config['elite_rate'] * $this->config['population_size']);
        $this->population = $this->sortPopulationByFitness($this->population);
        for ($i = 0; $i < $eliteCount; $i++) {
            $newPopulation[] = clone $this->population[$i];
        }

        $mutationEngine = MutationEngine::make([
            'mutation_rate' => $this->config['mutation_rate'],
        ]);

        while (count($newPopulation) < $this->config['population_size']) {
            $parentA = $this->selectParent();
            $parentB = $this->selectParent();

            if (mt_rand(0, 100) < $this->config['crossover_rate'] * 100) {
                $child = $mutationEngine->crossover($parentA, $parentB);
            } else {
                $child = clone (mt_rand(0, 1) ? $parentA : $parentB);
                $child->generation = $this->generation;
            }

            $child = $mutationEngine->mutate($child);
            $child->setFitness($this->evaluateFitness($child));
            $newPopulation[] = $child;
        }

        $this->population = $newPopulation;
        $this->updateBestGenome();
        $this->recordGeneration();
        $this->updatedAt = Carbon::now();

        $result = [
            'generation' => $this->generation,
            'best_fitness' => $this->bestFitness,
            'best_genome' => $this->bestGenome ? $this->bestGenome->toArray() : null,
            'avg_fitness' => $this->calculateAverageFitness(),
            'diversity' => $this->calculatePopulationDiversity(),
        ];

        Log::info("[RecursiveEvolutionEngine] Evolution complete", $result);

        return $result;
    }

    protected function evaluateFitness(StrategyGenome $genome): float
    {
        $fitness = 0;
        $fitness += $genome->pricingRules['margin_target'] * 2;
        $fitness += (1 - $genome->riskPolicies['risk_tolerance']) * 0.5;
        $fitness += $genome->capitalAllocation['inventory'] * 0.3;
        $fitness += $genome->capitalAllocation['cash_reserve'] * 0.2;
        $fitness += (mt_rand(-50, 50) / 100);
        return max(0.0, $fitness);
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

    protected function updateBestGenome(): void
    {
        foreach ($this->population as $genome) {
            if ($genome->getFitness() > $this->bestFitness || $this->bestGenome === null) {
                $this->bestFitness = $genome->getFitness();
                $this->bestGenome = $genome;
            }
        }
    }

    protected function recordGeneration(): void
    {
        $this->evolutionHistory[] = [
            'generation' => $this->generation,
            'best_fitness' => $this->bestFitness,
            'avg_fitness' => $this->calculateAverageFitness(),
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function calculateAverageFitness(): float
    {
        if (empty($this->population)) {
            return 0;
        }
        $total = array_sum(array_map(fn($g) => $g->getFitness(), $this->population));
        return $total / count($this->population);
    }

    protected function calculatePopulationDiversity(): float
    {
        if (count($this->population) < 2) {
            return 0;
        }
        $fitnesses = array_map(fn($g) => $g->getFitness(), $this->population);
        $avg = array_sum($fitnesses) / count($fitnesses);
        $variance = array_sum(array_map(fn($f) => pow($f - $avg, 2), $fitnesses)) / count($fitnesses);
        return sqrt($variance);
    }

    public function getBestGenome(): ?StrategyGenome
    {
        return $this->bestGenome;
    }

    public function getBestFitness(): float
    {
        return $this->bestFitness;
    }

    public function getGeneration(): int
    {
        return $this->generation;
    }

    public function toArray(): array
    {
        return [
            'engine_id' => $this->engineId,
            'config' => $this->config,
            'generation' => $this->generation,
            'population_size' => count($this->population),
            'best_fitness' => $this->bestFitness,
            'evolution_history_count' => count($this->evolutionHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Recursive Evolution Engine】\n";
        $text .= "Engine ID: {$this->engineId}\n";
        $text .= "Generation: {$this->generation}\n";
        $text .= "Population: " . count($this->population) . " genomes\n";
        $text .= "Best Fitness: " . number_format($this->bestFitness, 4) . "\n";
        $text .= "Mutation Rate: " . ($this->config['mutation_rate'] * 100) . "%\n";
        $text .= "Crossover Rate: " . ($this->config['crossover_rate'] * 100) . "%\n";

        return $text;
    }
}
