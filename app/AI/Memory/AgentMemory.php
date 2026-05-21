<?php

namespace App\AI\Memory;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class AgentMemory
{
    protected string $memoryId;
    protected string $agentId;
    protected array $config;
    protected array $episodicMemory;
    protected array $semanticMemory;
    protected array $memoryIndex;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const MEMORY_PRIORITY_LOW = 'low';
    public const MEMORY_PRIORITY_MEDIUM = 'medium';
    public const MEMORY_PRIORITY_HIGH = 'high';
    public const MEMORY_PRIORITY_CRITICAL = 'critical';

    public function __construct(string $agentId, array $config = [])
    {
        $this->memoryId = uniqid('agent_memory_', true);
        $this->agentId = $agentId;
        $this->config = array_merge([
            'max_episodic_memories' => 10000,
            'max_semantic_memories' => 5000,
            'memory_compression_enabled' => true,
            'vector_store_enabled' => false,
        ], $config);
        $this->episodicMemory = [];
        $this->semanticMemory = [];
        $this->memoryIndex = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(string $agentId, array $config = []): self
    {
        return new self($agentId, $config);
    }

    public function getMemoryId(): string
    {
        return $this->memoryId;
    }

    public function getAgentId(): string
    {
        return $this->agentId;
    }

    public function storeDecision(array $decision, array $outcome = null, string $priority = self::MEMORY_PRIORITY_MEDIUM): array
    {
        Log::info("[AgentMemory] Storing decision", [
            'memory_id' => $this->memoryId,
            'agent_id' => $this->agentId,
            'priority' => $priority,
        ]);

        $memory = [
            'memory_id' => uniqid('mem_dec_', true),
            'agent_id' => $this->agentId,
            'type' => 'decision',
            'decision' => $decision,
            'outcome' => $outcome,
            'priority' => $priority,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'success' => $outcome['success'] ?? null,
            'profit' => $outcome['profit'] ?? null,
            'risk' => $outcome['risk'] ?? null,
        ];

        $this->episodicMemory[] = $memory;
        $this->indexMemory($memory);
        $this->enforceLimits();
        $this->updatedAt = Carbon::now();

        return $memory;
    }

    public function storeExperience(array $experience, string $type, string $priority = self::MEMORY_PRIORITY_MEDIUM): array
    {
        Log::info("[AgentMemory] Storing experience", [
            'memory_id' => $this->memoryId,
            'agent_id' => $this->agentId,
            'type' => $type,
            'priority' => $priority,
        ]);

        $memory = [
            'memory_id' => uniqid('mem_exp_', true),
            'agent_id' => $this->agentId,
            'type' => $type,
            'experience' => $experience,
            'priority' => $priority,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        $this->episodicMemory[] = $memory;
        $this->indexMemory($memory);
        $this->enforceLimits();
        $this->updatedAt = Carbon::now();

        return $memory;
    }

    public function storeKnowledge(string $knowledgeId, array $knowledge, string $category = 'general'): array
    {
        Log::info("[AgentMemory] Storing knowledge", [
            'memory_id' => $this->memoryId,
            'agent_id' => $this->agentId,
            'knowledge_id' => $knowledgeId,
            'category' => $category,
        ]);

        $memory = [
            'knowledge_id' => $knowledgeId,
            'agent_id' => $this->agentId,
            'category' => $category,
            'knowledge' => $knowledge,
            'stored_at' => Carbon::now()->toDateTimeString(),
            'access_count' => 0,
            'last_accessed' => null,
            'confidence' => $knowledge['confidence'] ?? 0.8,
        ];

        $this->semanticMemory[$knowledgeId] = $memory;
        $this->indexMemory($memory, 'semantic');
        $this->enforceLimits();
        $this->updatedAt = Carbon::now();

        return $memory;
    }

    protected function indexMemory(array $memory, string $type = 'episodic'): void
    {
        $indexKey = $type === 'episodic' ? $memory['memory_id'] : $memory['knowledge_id'];
        
        $this->memoryIndex[$indexKey] = [
            'type' => $type,
            'timestamp' => $memory['timestamp'] ?? $memory['stored_at'],
            'agent_id' => $memory['agent_id'],
            'priority' => $memory['priority'] ?? 'medium',
            'success' => $memory['success'] ?? null,
            'profit' => $memory['profit'] ?? null,
        ];
    }

    protected function enforceLimits(): void
    {
        if (count($this->episodicMemory) > $this->config['max_episodic_memories']) {
            usort($this->episodicMemory, function($a, $b) {
                $priorityOrder = [
                    self::MEMORY_PRIORITY_CRITICAL => 4,
                    self::MEMORY_PRIORITY_HIGH => 3,
                    self::MEMORY_PRIORITY_MEDIUM => 2,
                    self::MEMORY_PRIORITY_LOW => 1,
                ];
                $priorityA = $priorityOrder[$a['priority']] ?? 0;
                $priorityB = $priorityOrder[$b['priority']] ?? 0;
                
                if ($priorityA !== $priorityB) {
                    return $priorityB <=> $priorityA;
                }
                return strtotime($b['timestamp']) <=> strtotime($a['timestamp']);
            });

            $this->episodicMemory = array_slice($this->episodicMemory, 0, $this->config['max_episodic_memories']);
            
            $this->rebuildIndex();
        }

        if (count($this->semanticMemory) > $this->config['max_semantic_memories']) {
            $sorted = $this->semanticMemory;
            usort($sorted, function($a, $b) {
                return $b['access_count'] <=> $a['access_count'];
            });
            
            $this->semanticMemory = array_slice($sorted, 0, $this->config['max_semantic_memories']);
            $this->semanticMemory = array_column($this->semanticMemory, null, 'knowledge_id');
            
            $this->rebuildIndex();
        }
    }

    protected function rebuildIndex(): void
    {
        $this->memoryIndex = [];
        
        foreach ($this->episodicMemory as $memory) {
            $this->indexMemory($memory, 'episodic');
        }
        
        foreach ($this->semanticMemory as $memory) {
            $this->indexMemory($memory, 'semantic');
        }
    }

    public function retrieveRecent(int $limit = 100, string $type = 'all'): array
    {
        $memories = [];

        if ($type === 'all' || $type === 'episodic') {
            $memories = array_merge($memories, $this->episodicMemory);
        }

        if ($type === 'all' || $type === 'semantic') {
            $memories = array_merge($memories, array_values($this->semanticMemory));
        }

        usort($memories, function($a, $b) {
            $timeA = strtotime($a['timestamp'] ?? $a['stored_at']);
            $timeB = strtotime($b['timestamp'] ?? $b['stored_at']);
            return $timeB <=> $timeA;
        });

        return array_slice($memories, 0, $limit);
    }

    public function retrieveByPriority(string $priority, int $limit = 50): array
    {
        $memories = array_filter($this->episodicMemory, function($m) use ($priority) {
            return $m['priority'] === $priority;
        });

        usort($memories, function($a, $b) {
            return strtotime($b['timestamp']) <=> strtotime($a['timestamp']);
        });

        return array_slice($memories, 0, $limit);
    }

    public function retrieveFailures(int $limit = 50): array
    {
        $failures = array_filter($this->episodicMemory, function($m) {
            return isset($m['success']) && $m['success'] === false;
        });

        usort($failures, function($a, $b) {
            return strtotime($b['timestamp']) <=> strtotime($a['timestamp']);
        });

        return array_slice($failures, 0, $limit);
    }

    public function retrieveHighProfit(int $limit = 50): array
    {
        $profits = array_filter($this->episodicMemory, function($m) {
            return isset($m['profit']) && $m['profit'] > 0;
        });

        usort($profits, function($a, $b) {
            return $b['profit'] <=> $a['profit'];
        });

        return array_slice($profits, 0, $limit);
    }

    public function retrieveKnowledge(string $knowledgeId): ?array
    {
        if (!isset($this->semanticMemory[$knowledgeId])) {
            return null;
        }

        $this->semanticMemory[$knowledgeId]['access_count']++;
        $this->semanticMemory[$knowledgeId]['last_accessed'] = Carbon::now()->toDateTimeString();
        $this->updatedAt = Carbon::now();

        return $this->semanticMemory[$knowledgeId];
    }

    public function retrieveKnowledgeByCategory(string $category, int $limit = 100): array
    {
        $knowledge = array_filter($this->semanticMemory, function($k) use ($category) {
            return $k['category'] === $category;
        });

        usort($knowledge, function($a, $b) {
            return $b['access_count'] <=> $a['access_count'];
        });

        return array_slice($knowledge, 0, $limit);
    }

    public function getMemoryStats(): array
    {
        return [
            'memory_id' => $this->memoryId,
            'agent_id' => $this->agentId,
            'episodic_count' => count($this->episodicMemory),
            'semantic_count' => count($this->semanticMemory),
            'total_indexed' => count($this->memoryIndex),
            'priority_breakdown' => [
                'critical' => count(array_filter($this->episodicMemory, fn($m) => $m['priority'] === self::MEMORY_PRIORITY_CRITICAL)),
                'high' => count(array_filter($this->episodicMemory, fn($m) => $m['priority'] === self::MEMORY_PRIORITY_HIGH)),
                'medium' => count(array_filter($this->episodicMemory, fn($m) => $m['priority'] === self::MEMORY_PRIORITY_MEDIUM)),
                'low' => count(array_filter($this->episodicMemory, fn($m) => $m['priority'] === self::MEMORY_PRIORITY_LOW)),
            ],
        ];
    }

    public function getEpisodicMemory(): array
    {
        return $this->episodicMemory;
    }

    public function getSemanticMemory(): array
    {
        return $this->semanticMemory;
    }

    public function toArray(): array
    {
        return [
            'memory_id' => $this->memoryId,
            'agent_id' => $this->agentId,
            'config' => $this->config,
            'stats' => $this->getMemoryStats(),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $stats = $this->getMemoryStats();
        $text = "【Agent Memory】\n";
        $text .= "Memory ID: {$this->memoryId}\n";
        $text .= "Agent ID: {$this->agentId}\n";
        $text .= "Episodic Memories: {$stats['episodic_count']}\n";
        $text .= "Semantic Memories: {$stats['semantic_count']}\n";
        $text .= "Priority Breakdown:\n";
        foreach ($stats['priority_breakdown'] as $priority => $count) {
            $text .= "  - {$priority}: {$count}\n";
        }
        $text .= "🎯 Purpose: All Agent decisions written to long-term memory\n";

        return $text;
    }
}
