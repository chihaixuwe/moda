<?php

namespace App\AI\MetaCivilization\Intelligence;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class RecursiveMutationSystem
{
    protected string $systemId;
    protected array $config;
    protected array $mutationHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->systemId = uniqid('recursive_mutation_', true);
        $this->config = array_merge([
            'max_depth' => 5,
            'mutation_rate' => 0.2,
            'novelty_bias' => 0.3,
        ], $config);
        $this->mutationHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function applyMutation(AgentGenome $genome, int $depth = 1): AgentGenome
    {
        if ($depth > $this->config['max_depth']) {
            return $genome;
        }

        $traits = $genome->getTraits();
        foreach ($traits as $trait => $value) {
            $delta = (mt_rand(-10, 10) / 100) * $this->config['mutation_rate'];
            $traits[$trait] = min(1.0, max(0.0, $value + $delta));
        }

        $genome->mutate($traits);

        $record = [
            'genome_id' => $genome->toArray()['genome_id'],
            'depth' => $depth,
            'traits' => $traits,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        $this->mutationHistory[] = $record;
        $this->updatedAt = Carbon::now();

        if ($depth < $this->config['max_depth']) {
            return $this->applyMutation($genome, $depth + 1);
        }

        return $genome;
    }

    public function getMutationHistory(): array
    {
        return $this->mutationHistory;
    }

    public function toArray(): array
    {
        return [
            'system_id' => $this->systemId,
            'config' => $this->config,
            'mutation_count' => count($this->mutationHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Recursive Mutation System】\n";
        $text .= "System ID: {$this->systemId}\n";
        $text .= "Mutation Rounds: " . count($this->mutationHistory) . "\n";
        $text .= "🌐 Purpose: 递归突变系统 - 自动重写协作结构并演化智能体\n";

        return $text;
    }
}
