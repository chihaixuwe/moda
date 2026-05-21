<?php

namespace App\AI\MetaCivilization\Evolution;

use Illuminate\Support\Facades\Log;

class CivilizationMutationEngine
{
    protected string $engineId;
    protected array $mutations;
    protected array $config;

    public function __construct(array $config = [])
    {
        $this->engineId = uniqid('civilization_mutation_', true);
        $this->mutations = [];
        $this->config = array_merge([
            'mutation_rate' => 0.3,
        ], $config);
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function mutate(array $civilization): array
    {
        $mutationId = uniqid('mutation_', true);
        $result = array_merge($civilization, [
            'mutation_id' => $mutationId,
            'mutated_at' => now()->toDateTimeString(),
            'mutation_strength' => $this->config['mutation_rate'],
        ]);

        $this->mutations[$mutationId] = $result;
        Log::info('[CivilizationMutationEngine] Civilization mutated', ['mutation_id' => $mutationId]);

        return $result;
    }
}
