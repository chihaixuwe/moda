<?php

namespace App\AI\MetaCivilization\Intelligence;

use Carbon\Carbon;

class AgentGenome
{
    protected string $genomeId;
    protected array $traits;
    protected array $specialization;
    protected float $fitness;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->genomeId = uniqid('agent_genome_', true);
        $this->traits = $config['traits'] ?? ['adaptability' => 0.5, 'efficiency' => 0.5, 'stability' => 0.5];
        $this->specialization = $config['specialization'] ?? ['domain' => 'general', 'role' => 'agent'];
        $this->fitness = $config['fitness'] ?? 0.5;
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function mutate(array $changes): self
    {
        foreach ($changes as $trait => $value) {
            $this->traits[$trait] = min(1.0, max(0.0, $value));
        }
        $this->updatedAt = Carbon::now();
        $this->recalculateFitness();

        return $this;
    }

    public function crossover(AgentGenome $other): self
    {
        $combined = [];
        foreach (array_keys($this->traits) as $trait) {
            $combined[$trait] = ($this->traits[$trait] + ($other->traits[$trait] ?? 0)) / 2;
        }

        return new self([
            'traits' => $combined,
            'specialization' => $this->specialization,
            'fitness' => ($this->fitness + $other->fitness) / 2,
        ]);
    }

    public function recalculateFitness(): void
    {
        $this->fitness = round((array_sum($this->traits) / count($this->traits)) * 0.9 + 0.1, 2);
        $this->updatedAt = Carbon::now();
    }

    public function getTraits(): array
    {
        return $this->traits;
    }

    public function getSpecialization(): array
    {
        return $this->specialization;
    }

    public function getFitness(): float
    {
        return $this->fitness;
    }

    public function toArray(): array
    {
        return [
            'genome_id' => $this->genomeId,
            'traits' => $this->traits,
            'specialization' => $this->specialization,
            'fitness' => $this->fitness,
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }
}
