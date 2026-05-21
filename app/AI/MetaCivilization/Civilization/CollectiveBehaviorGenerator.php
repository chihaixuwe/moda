<?php

namespace App\AI\MetaCivilization\Civilization;

use Illuminate\Support\Facades\Log;

class CollectiveBehaviorGenerator
{
    protected string $generatorId;
    protected array $patterns;
    protected array $config;

    public function __construct(array $config = [])
    {
        $this->generatorId = uniqid('collective_behavior_', true);
        $this->config = array_merge([
            'default_dynamics' => ['cooperation', 'competition', 'innovation'],
        ], $config);
        $this->patterns = [];
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function generateBehavior(array $seed = []): array
    {
        $behaviorId = uniqid('behavior_', true);
        $behavior = array_merge([
            'behavior_id' => $behaviorId,
            'dynamics' => $seed['dynamics'] ?? $this->config['default_dynamics'],
            'stability' => $seed['stability'] ?? 0.5,
            'created_at' => now()->toDateTimeString(),
        ], $seed);

        $this->patterns[$behaviorId] = $behavior;
        Log::info('[CollectiveBehaviorGenerator] Behavior generated', ['behavior_id' => $behaviorId]);

        return $behavior;
    }

    public function getPatterns(): array
    {
        return array_values($this->patterns);
    }
}
