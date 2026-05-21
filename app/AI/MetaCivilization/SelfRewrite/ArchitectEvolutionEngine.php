<?php

namespace App\AI\MetaCivilization\SelfRewrite;

use Illuminate\Support\Facades\Log;

class ArchitectEvolutionEngine
{
    protected string $engineId;
    protected array $architectures;
    protected array $config;

    public function __construct(array $config = [])
    {
        $this->engineId = uniqid('architect_evolution_', true);
        $this->config = array_merge([
            'mutation_rate' => 0.2,
        ], $config);
        $this->architectures = [];
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function evolveArchitecture(array $architecture): array
    {
        $archId = uniqid('architecture_', true);
        $evolved = array_merge($architecture, [
            'architecture_id' => $archId,
            'evolved_at' => now()->toDateTimeString(),
            'mutation_strength' => $this->config['mutation_rate'],
        ]);
        $this->architectures[$archId] = $evolved;
        Log::info('[ArchitectEvolutionEngine] Architecture evolved', ['architecture_id' => $archId]);

        return $evolved;
    }

    public function getArchitectures(): array
    {
        return array_values($this->architectures);
    }
}
