<?php

namespace App\AI\MetaCivilization\Evolution;

use App\AI\Memory\MemoryEngine;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class AgentEvolutionManager
{
    protected string $managerId;
    protected array $config;
    protected MemoryEngine $memoryEngine;
    protected array $agentProfiles;
    protected array $evolutionHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->managerId = uniqid('agent_evolution_', true);
        $this->config = array_merge([
            'population_size' => 10,
            'mutation_rate' => 0.2,
            'selection_threshold' => 0.6,
        ], $config);
        $this->memoryEngine = new MemoryEngine($config['tenant_id'] ?? null);
        $this->agentProfiles = [];
        $this->evolutionHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function registerAgent(array $profile): array
    {
        $agentId = $profile['agent_id'] ?? uniqid('agent_', true);
        $profile['agent_id'] = $agentId;
        $profile['registered_at'] = Carbon::now()->toDateTimeString();
        $profile['fitness'] = $this->evaluateFitness($profile);
        $this->agentProfiles[$agentId] = $profile;
        $this->updatedAt = Carbon::now();

        return $profile;
    }

    public function evolveAgents(array $summaries): array
    {
        foreach ($summaries as $summary) {
            $agentId = $summary['agent_id'] ?? uniqid('agent_', true);
            $this->agentProfiles[$agentId] = array_merge($this->agentProfiles[$agentId] ?? [], $summary);
            $this->agentProfiles[$agentId]['fitness'] = $this->evaluateFitness($this->agentProfiles[$agentId]);
        }

        $sorted = $this->sortByFitness($this->agentProfiles);
        $elite = array_slice($sorted, 0, max(1, (int) ceil(count($sorted) * 0.2)), true);
        $offspring = $this->generateOffspring($elite, count($sorted));

        $this->evolutionHistory[] = [
            'timestamp' => Carbon::now()->toDateTimeString(),
            'elite_count' => count($elite),
            'offspring_count' => count($offspring),
        ];

        $this->agentProfiles = $offspring;
        $this->updatedAt = Carbon::now();

        return [
            'elite' => $elite,
            'offspring' => $offspring,
            'history' => end($this->evolutionHistory),
        ];
    }

    protected function evaluateFitness(array $profile): float
    {
        $score = 0.0;
        $score += ($profile['performance'] ?? 0) * 0.5;
        $score += ($profile['reliability'] ?? 0) * 0.3;
        $score += ($profile['adaptability'] ?? 0) * 0.2;
        return min(1.0, round($score, 2));
    }

    protected function sortByFitness(array $agents): array
    {
        uasort($agents, fn($a, $b) => $b['fitness'] <=> $a['fitness']);
        return $agents;
    }

    protected function generateOffspring(array $elite, int $targetSize): array
    {
        $offspring = $elite;
        $eliteIds = array_keys($elite);

        while (count($offspring) < $targetSize) {
            $parentA = $elite[array_rand($eliteIds)];
            $parentB = $elite[array_rand($eliteIds)];
            $child = $this->crossoverProfiles($parentA, $parentB);
            $child['agent_id'] = uniqid('agent_', true);
            $child['fitness'] = $this->evaluateFitness($child);
            $offspring[$child['agent_id']] = $child;
        }

        return $offspring;
    }

    protected function crossoverProfiles(array $a, array $b): array
    {
        return [
            'agent_id' => uniqid('agent_child_', true),
            'performance' => ($a['performance'] + $b['performance']) / 2,
            'reliability' => ($a['reliability'] + $b['reliability']) / 2,
            'adaptability' => ($a['adaptability'] + $b['adaptability']) / 2,
            'strategy' => $a['strategy'] ?? $b['strategy'] ?? [],
            'evolved_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function getAgentProfiles(): array
    {
        return $this->agentProfiles;
    }

    public function toArray(): array
    {
        return [
            'manager_id' => $this->managerId,
            'config' => $this->config,
            'agent_count' => count($this->agentProfiles),
            'evolution_count' => count($this->evolutionHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Agent Evolution Manager】\n";
        $text .= "Manager ID: {$this->managerId}\n";
        $text .= "Population Size: " . count($this->agentProfiles) . "\n";
        $text .= "Mutation Rate: {$this->config['mutation_rate']}\n";
        $text .= "Evolution Rounds: " . count($this->evolutionHistory) . "\n";
        $text .= "🧬 Purpose: Agent 自进化管理器 - 评估、选择、杂交与突变智能体\n";

        return $text;
    }
}
