<?php

namespace App\AI\Cognitive\Evolution;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class StrategyGenome
{
    public string $genomeId;
    public int $generation;
    public float $fitness;
    public array $genes;
    public Carbon $createdAt;
    public Carbon $updatedAt;

    public const GENE_RISK_TOLERANCE = 'risk_tolerance';
    public const GENE_INNOVATION_BIAS = 'innovation_bias';
    public const GENE_AGGRESSION_FACTOR = 'aggression_factor';
    public const GENE_COOPERATION_FACTOR = 'cooperation_factor';
    public const GENE_LONG_TERM_ORIENTATION = 'long_term_orientation';
    public const GENE_EXPLORATION_RATE = 'exploration_rate';
    public const GENE_CONSERVATISM = 'conservatism';
    public const GENE_ADAPTABILITY = 'adaptability';

    public function __construct(int $generation = 0)
    {
        $this->genomeId = uniqid('strategy_genome_', true);
        $this->generation = $generation;
        $this->fitness = 0.0;
        $this->genes = $this->initializeRandomGenes();
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(int $generation = 0): self
    {
        return new self($generation);
    }

    protected function initializeRandomGenes(): array
    {
        return [
            self::GENE_RISK_TOLERANCE => 0.3 + (mt_rand(0, 50) / 100),
            self::GENE_INNOVATION_BIAS => 0.4 + (mt_rand(0, 40) / 100),
            self::GENE_AGGRESSION_FACTOR => 0.2 + (mt_rand(0, 50) / 100),
            self::GENE_COOPERATION_FACTOR => 0.4 + (mt_rand(0, 40) / 100),
            self::GENE_LONG_TERM_ORIENTATION => 0.5 + (mt_rand(0, 30) / 100),
            self::GENE_EXPLORATION_RATE => 0.3 + (mt_rand(0, 40) / 100),
            self::GENE_CONSERVATISM => 0.4 + (mt_rand(0, 30) / 100),
            self::GENE_ADAPTABILITY => 0.5 + (mt_rand(0, 35) / 100),
        ];
    }

    public function getGenomeId(): string
    {
        return $this->genomeId;
    }

    public function getGeneration(): int
    {
        return $this->generation;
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

    public function getGene(string $geneName): ?float
    {
        return $this->genes[$geneName] ?? null;
    }

    public function setGene(string $geneName, float $value): void
    {
        $this->genes[$geneName] = max(0.0, min(1.0, $value));
        $this->updatedAt = Carbon::now();
    }

    public function getGenes(): array
    {
        return $this->genes;
    }

    public function getStrategyProfile(): array
    {
        return [
            'risk_profile' => $this->genes[self::GENE_RISK_TOLERANCE] > 0.6 ? 'aggressive' : 
                           ($this->genes[self::GENE_RISK_TOLERANCE] > 0.3 ? 'balanced' : 'conservative'),
            'innovation_profile' => $this->genes[self::GENE_INNOVATION_BIAS] > 0.6 ? 'pioneer' : 
                                   ($this->genes[self::GENE_INNOVATION_BIAS] > 0.3 ? 'early_adopter' : 'follower'),
            'social_profile' => $this->genes[self::GENE_COOPERATION_FACTOR] > $this->genes[self::GENE_AGGRESSION_FACTOR] ? 'cooperative' : 'competitive',
            'time_horizon' => $this->genes[self::GENE_LONG_TERM_ORIENTATION] > 0.6 ? 'long_term' : 
                              ($this->genes[self::GENE_LONG_TERM_ORIENTATION] > 0.3 ? 'medium_term' : 'short_term'),
        ];
    }

    public function adaptToCircadianCycle(\DateTimeInterface $timestamp = null): self
    {
        $timestamp = $timestamp ?? new \DateTimeImmutable();
        $hour = (int) $timestamp->format('G');
        $adjusted = clone $this;

        $dayBoost = config('ai_constraints.strategy.daytime_aggression_boost', 0.18);
        $nightBoost = config('ai_constraints.strategy.nighttime_conservatism_boost', 0.22);

        if ($hour >= 7 && $hour < 19) {
            $adjusted->setGene(self::GENE_AGGRESSION_FACTOR, min(1.0, $this->getGene(self::GENE_AGGRESSION_FACTOR) + $dayBoost));
            $adjusted->setGene(self::GENE_CONSERVATISM, max(0.0, $this->getGene(self::GENE_CONSERVATISM) - $dayBoost));
        } else {
            $adjusted->setGene(self::GENE_AGGRESSION_FACTOR, max(0.0, $this->getGene(self::GENE_AGGRESSION_FACTOR) - $nightBoost));
            $adjusted->setGene(self::GENE_CONSERVATISM, min(1.0, $this->getGene(self::GENE_CONSERVATISM) + $nightBoost));
            $adjusted->setGene(self::GENE_RISK_TOLERANCE, max(0.0, $this->getGene(self::GENE_RISK_TOLERANCE) - ($nightBoost / 2)));
        }

        return $adjusted;
    }

    public function mutate(float $mutationRate = 0.1, float $mutationRange = 0.15): self
    {
        Log::info("[StrategyGenome] Mutating genome", [
            'genome_id' => $this->genomeId,
            'mutation_rate' => $mutationRate,
        ]);

        $mutated = clone $this;
        $mutated->genomeId = uniqid('strategy_genome_', true);
        $mutated->generation = $this->generation + 1;
        $mutated->fitness = 0.0;

        foreach ($mutated->genes as $geneName => $value) {
            if (mt_rand(0, 100) < $mutationRate * 100) {
                $mutation = (mt_rand(-$mutationRange * 100, $mutationRange * 100) / 100);
                $mutated->genes[$geneName] = max(0.0, min(1.0, $value + $mutation));
            }
        }

        $mutated->updatedAt = Carbon::now();

        Log::info("[StrategyGenome] Genome mutated", [
            'new_genome_id' => $mutated->genomeId,
            'new_generation' => $mutated->generation,
        ]);

        return $mutated;
    }

    public static function crossover(self $parentA, self $parentB): self
    {
        Log::info("[StrategyGenome] Crossover between genomes", [
            'parent_a' => $parentA->genomeId,
            'parent_b' => $parentB->genomeId,
        ]);

        $child = new self(max($parentA->generation, $parentB->generation) + 1);

        foreach ($child->genes as $geneName => $_) {
            if (mt_rand(0, 1) === 0) {
                $child->genes[$geneName] = $parentA->genes[$geneName];
            } else {
                $child->genes[$geneName] = $parentB->genes[$geneName];
            }
        }

        if (mt_rand(0, 1) === 1) {
            foreach ($child->genes as $geneName => &$value) {
                $parentValueA = $parentA->genes[$geneName];
                $parentValueB = $parentB->genes[$geneName];
                $value = ($parentValueA + $parentValueB) / 2;
            }
        }

        $child->updatedAt = Carbon::now();

        Log::info("[StrategyGenome] Crossover complete", [
            'child_genome_id' => $child->genomeId,
        ]);

        return $child;
    }

    public function calculateSimilarity(self $other): float
    {
        $totalDifference = 0;
        $geneCount = count($this->genes);

        foreach ($this->genes as $geneName => $value) {
            if (isset($other->genes[$geneName])) {
                $totalDifference += abs($value - $other->genes[$geneName]);
            }
        }

        $averageDifference = $totalDifference / $geneCount;
        return 1 - $averageDifference;
    }

    public function toArray(): array
    {
        return [
            'genome_id' => $this->genomeId,
            'generation' => $this->generation,
            'fitness' => $this->fitness,
            'genes' => $this->genes,
            'strategy_profile' => $this->getStrategyProfile(),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $profile = $this->getStrategyProfile();
        $text = "【Strategy Genome】\n";
        $text .= "Genome ID: {$this->genomeId}\n";
        $text .= "Generation: {$this->generation}\n";
        $text .= "Fitness: " . number_format($this->fitness, 4) . "\n";
        $text .= "Strategy Profile:\n";
        $text .= "  Risk: {$profile['risk_profile']}\n";
        $text .= "  Innovation: {$profile['innovation_profile']}\n";
        $text .= "  Social: {$profile['social_profile']}\n";
        $text .= "  Time Horizon: {$profile['time_horizon']}\n";
        $text .= "Genes:\n";
        
        foreach ($this->genes as $geneName => $value) {
            $text .= "  {$geneName}: " . number_format($value * 100, 1) . "%\n";
        }

        return $text;
    }
}
