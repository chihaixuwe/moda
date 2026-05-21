<?php

namespace App\AI\MetaCivilization\Intelligence;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class SyntheticAgentFactory
{
    protected string $factoryId;
    protected array $createdAgents;
    protected array $config;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->factoryId = uniqid('synthetic_agent_factory_', true);
        $this->config = array_merge([
            'default_specialization' => 'general',
            'quality_threshold' => 0.5,
        ], $config);
        $this->createdAgents = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function createAgent(AgentGenome $genome): array
    {
        $agent = [
            'agent_id' => uniqid('synthetic_agent_', true),
            'genome' => $genome->toArray(),
            'created_at' => Carbon::now()->toDateTimeString(),
            'status' => $genome->getFitness() >= $this->config['quality_threshold'] ? 'active' : 'inactive',
        ];

        $this->createdAgents[$agent['agent_id']] = $agent;
        $this->updatedAt = Carbon::now();

        Log::info('[SyntheticAgentFactory] Agent created', $agent);

        return $agent;
    }

    public function mergeAgents(array $agentA, array $agentB): array
    {
        $genomeA = $agentA['genome'] ?? [];
        $genomeB = $agentB['genome'] ?? [];
        $childGenome = new AgentGenome([
            'traits' => [
                'adaptability' => (($genomeA['traits']['adaptability'] ?? 0) + ($genomeB['traits']['adaptability'] ?? 0)) / 2,
                'efficiency' => (($genomeA['traits']['efficiency'] ?? 0) + ($genomeB['traits']['efficiency'] ?? 0)) / 2,
                'stability' => (($genomeA['traits']['stability'] ?? 0) + ($genomeB['traits']['stability'] ?? 0)) / 2,
            ],
            'specialization' => $genomeA['specialization'] ?? $genomeB['specialization'] ?? ['domain' => $this->config['default_specialization'], 'role' => 'agent'],
        ]);

        return $this->createAgent($childGenome);
    }

    public function getCreatedAgents(): array
    {
        return $this->createdAgents;
    }

    public function toArray(): array
    {
        return [
            'factory_id' => $this->factoryId,
            'config' => $this->config,
            'created_agent_count' => count($this->createdAgents),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Synthetic Agent Factory】\n";
        $text .= "Factory ID: {$this->factoryId}\n";
        $text .= "Created Agents: " . count($this->createdAgents) . "\n";
        $text .= "🌐 Purpose: 合成智能体工厂 - 自动生成、合并与淘汰 AI 代理\n";

        return $text;
    }
}
