<?php

namespace App\AI\MetaCivilization\Universe;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class UniverseForkEngine
{
    protected string $engineId;
    protected array $universeRegistry;
    protected array $config;
    protected Carbon $createdAt;

    public function __construct(array $config = [])
    {
        $this->engineId = uniqid('universe_fork_', true);
        $this->config = array_merge([
            'parallel_universe_limit' => 10000,
            'default_rule_set' => 'base',
        ], $config);
        $this->universeRegistry = [];
        $this->createdAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function forkUniverse(array $rules = []): array
    {
        if (count($this->universeRegistry) >= $this->config['parallel_universe_limit']) {
            Log::warning('[UniverseForkEngine] Parallel universe limit reached', ['limit' => $this->config['parallel_universe_limit']]);
            return [];
        }

        $universeId = uniqid('universe_', true);
        $entry = [
            'universe_id' => $universeId,
            'rule_set' => $rules,
            'created_at' => Carbon::now()->toDateTimeString(),
            'status' => 'active',
        ];

        $this->universeRegistry[$universeId] = $entry;
        Log::info('[UniverseForkEngine] Universe forked', $entry);

        return $entry;
    }

    public function getRegistry(): array
    {
        return array_values($this->universeRegistry);
    }

    public function chooseBestUniverse(array $scores): ?array
    {
        arsort($scores);
        $best = key($scores);

        return $this->universeRegistry[$best] ?? null;
    }

    public function toArray(): array
    {
        return [
            'engine_id' => $this->engineId,
            'config' => $this->config,
            'universe_count' => count($this->universeRegistry),
            'created_at' => $this->createdAt->toDateTimeString(),
            'universe_registry' => $this->getRegistry(),
        ];
    }
}
