<?php

namespace App\AI\MetaCivilization\Compiler;

use App\AI\Universe\EconomicPhysicsEngine;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class RealityCompiler
{
    protected string $compilerId;
    protected array $rules;
    protected array $compiledGraph;
    protected Carbon $compiledAt;

    public function __construct(array $rules = [])
    {
        $this->compilerId = uniqid('reality_compiler_', true);
        $this->rules = $rules;
        $this->compiledGraph = [];
        $this->compiledAt = Carbon::now();
    }

    public static function make(array $rules = []): self
    {
        return new self($rules);
    }

    public function compile(array $ruleSets): array
    {
        $physicsEngine = EconomicPhysicsEngine::make();
        $universe = [
            'rule_sets' => $ruleSets,
            'civilizations' => [],
        ];

        $physicsEngine->apply($universe);

        $graph = [
            'compiler_id' => $this->compilerId,
            'rule_sets' => $ruleSets,
            'universe' => $universe,
            'compiled_at' => Carbon::now()->toDateTimeString(),
        ];

        $this->compiledGraph = $graph;
        $this->compiledAt = Carbon::now();

        Log::info('[RealityCompiler] Reality compiled', ['compiler_id' => $this->compilerId]);

        return $graph;
    }

    public function getCompiledGraph(): array
    {
        return $this->compiledGraph;
    }
}
