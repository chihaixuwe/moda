<?php

namespace App\AI\Cognitive\Memory;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class OrganizationalMemory
{
    protected string $memoryId;
    protected array $config;
    protected array $strategyHistory;
    protected array $riskHistory;
    protected array $marketCycles;
    protected array $agentEvolution;
    protected array $collapseCases;
    protected array $optimalStructures;
    protected array $cycleStore;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const MEMORY_STRATEGY = 'strategy';
    public const MEMORY_RISK = 'risk';
    public const MEMORY_MARKET = 'market';
    public const MEMORY_AGENT = 'agent';
    public const MEMORY_COLLAPSE = 'collapse';
    public const MEMORY_OPTIMAL = 'optimal';

    public function __construct(array $config = [])
    {
        $this->memoryId = uniqid('organizational_memory_', true);
        $this->config = array_merge([
            'retention_period_days' => 3650,
            'max_memory_items' => 10000,
            'compression_enabled' => true,
        ], $config);
        $this->strategyHistory = [];
        $this->riskHistory = [];
        $this->marketCycles = [];
        $this->agentEvolution = [];
        $this->collapseCases = [];
        $this->optimalStructures = [];
        $this->cycleStore = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getMemoryId(): string
    {
        return $this->memoryId;
    }

    public function storeCycle(int $cycleNumber): array
    {
        Log::info("[OrganizationalMemory] Storing cycle #{$cycleNumber}", [
            'memory_id' => $this->memoryId,
        ]);

        $cycleData = [
            'cycle_number' => $cycleNumber,
            'stored_at' => Carbon::now()->toDateTimeString(),
            'data_type' => 'cognitive_cycle',
        ];

        $this->cycleStore[$cycleNumber] = $cycleData;

        if (count($this->cycleStore) > $this->config['max_memory_items']) {
            array_shift($this->cycleStore);
        }

        $this->updatedAt = Carbon::now();

        return $cycleData;
    }

    public function storeStrategy(array $strategyData): void
    {
        $strategyData['stored_at'] = Carbon::now()->toDateTimeString();
        $this->strategyHistory[] = $strategyData;
        $this->updatedAt = Carbon::now();
    }

    public function storeRisk(array $riskData): void
    {
        $riskData['stored_at'] = Carbon::now()->toDateTimeString();
        $this->riskHistory[] = $riskData;
        $this->updatedAt = Carbon::now();
    }

    public function storeMarketCycle(array $cycleData): void
    {
        $cycleData['stored_at'] = Carbon::now()->toDateTimeString();
        $this->marketCycles[] = $cycleData;
        $this->updatedAt = Carbon::now();
    }

    public function storeAgentEvolution(array $evolutionData): void
    {
        $evolutionData['stored_at'] = Carbon::now()->toDateTimeString();
        $this->agentEvolution[] = $evolutionData;
        $this->updatedAt = Carbon::now();
    }

    public function storeCollapseCase(array $collapseData): void
    {
        $collapseData['stored_at'] = Carbon::now()->toDateTimeString();
        $this->collapseCases[] = $collapseData;
        $this->updatedAt = Carbon::now();
    }

    public function storeOptimalStructure(array $structureData): void
    {
        $structureData['stored_at'] = Carbon::now()->toDateTimeString();
        $this->optimalStructures[] = $structureData;
        $this->updatedAt = Carbon::now();
    }

    public function retrieve(string $memoryType, int $limit = 10): array
    {
        $memory = match ($memoryType) {
            self::MEMORY_STRATEGY => $this->strategyHistory,
            self::MEMORY_RISK => $this->riskHistory,
            self::MEMORY_MARKET => $this->marketCycles,
            self::MEMORY_AGENT => $this->agentEvolution,
            self::MEMORY_COLLAPSE => $this->collapseCases,
            self::MEMORY_OPTIMAL => $this->optimalStructures,
            default => [],
        };

        return array_slice(array_reverse($memory), 0, $limit);
    }

    public function search(string $query): array
    {
        $results = [];
        $allMemories = array_merge(
            $this->strategyHistory,
            $this->riskHistory,
            $this->marketCycles,
            $this->agentEvolution,
            $this->collapseCases,
            $this->optimalStructures
        );

        foreach ($allMemories as $memory) {
            if (str_contains(json_encode($memory), $query)) {
                $results[] = $memory;
            }
        }

        return $results;
    }

    public function getMemoryStats(): array
    {
        return [
            'strategy_count' => count($this->strategyHistory),
            'risk_count' => count($this->riskHistory),
            'market_cycle_count' => count($this->marketCycles),
            'agent_evolution_count' => count($this->agentEvolution),
            'collapse_case_count' => count($this->collapseCases),
            'optimal_structure_count' => count($this->optimalStructures),
            'cycle_count' => count($this->cycleStore),
            'total_items' => count($this->strategyHistory) + count($this->riskHistory) +
                           count($this->marketCycles) + count($this->agentEvolution) +
                           count($this->collapseCases) + count($this->optimalStructures) +
                           count($this->cycleStore),
        ];
    }

    public function toArray(): array
    {
        return [
            'memory_id' => $this->memoryId,
            'config' => $this->config,
            'stats' => $this->getMemoryStats(),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $stats = $this->getMemoryStats();
        $text = "【Organizational Memory】\n";
        $text .= "Memory ID: {$this->memoryId}\n";
        $text .= "Retention Period: {$this->config['retention_period_days']} days\n";
        $text .= "Strategy History: {$stats['strategy_count']} records\n";
        $text .= "Risk History: {$stats['risk_count']} records\n";
        $text .= "Market Cycles: {$stats['market_cycle_count']} records\n";
        $text .= "Agent Evolution: {$stats['agent_evolution_count']} records\n";
        $text .= "Collapse Cases: {$stats['collapse_case_count']} records\n";
        $text .= "Optimal Structures: {$stats['optimal_structure_count']} records\n";
        $text .= "Cycle Store: {$stats['cycle_count']} records\n";
        $text .= "Total Memory Items: {$stats['total_items']}\n";

        return $text;
    }
}
