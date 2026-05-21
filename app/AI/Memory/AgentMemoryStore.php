<?php

namespace App\AI\Memory;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class AgentMemoryStore
{
    protected string $storeId;
    protected array $config;
    protected array $experiences;
    protected array $strategicMemory;
    protected array $failureMemory;
    protected array $decisionHistory;
    protected array $knowledgeGraph;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const MEMORY_TYPE_EPISODIC = 'episodic';
    public const MEMORY_TYPE_SEMANTIC = 'semantic';
    public const MEMORY_TYPE_PROCEDURAL = 'procedural';
    public const MEMORY_TYPE_STRATEGIC = 'strategic';

    public const MEMORY_RETENTION_SHORT = 86400;
    public const MEMORY_RETENTION_MEDIUM = 604800;
    public const MEMORY_RETENTION_LONG = 31536000;

    public function __construct(array $config = [])
    {
        $this->storeId = uniqid('agent_memory_', true);
        $this->config = array_merge([
            'max_experiences' => 10000,
            'max_decisions' => 10000,
            'compression_enabled' => true,
            'auto_forget_enabled' => true,
        ], $config);
        $this->experiences = [];
        $this->strategicMemory = [];
        $this->failureMemory = [];
        $this->decisionHistory = [];
        $this->knowledgeGraph = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getStoreId(): string
    {
        return $this->storeId;
    }

    public function storeExperience(string $agentId, array $experience, string $type = self::MEMORY_TYPE_EPISODIC): array
    {
        Log::info("[AgentMemoryStore] Storing experience", [
            'store_id' => $this->storeId,
            'agent_id' => $agentId,
            'type' => $type,
        ]);

        $record = [
            'experience_id' => uniqid('exp_', true),
            'agent_id' => $agentId,
            'type' => $type,
            'experience' => $experience,
            'stored_at' => Carbon::now()->toDateTimeString(),
            'retention_until' => Carbon::now()->addSeconds($this->getRetentionPeriod($type))->toDateTimeString(),
            'importance' => $experience['importance'] ?? 0.5,
        ];

        $this->experiences[] = $record;

        if (isset($experience['success']) && !$experience['success']) {
            $this->failureMemory[] = $record;
        }

        $this->enforceLimits();
        $this->updatedAt = Carbon::now();

        return $record;
    }

    protected function getRetentionPeriod(string $type): int
    {
        return match ($type) {
            self::MEMORY_TYPE_STRATEGIC => self::MEMORY_RETENTION_LONG,
            self::MEMORY_TYPE_SEMANTIC => self::MEMORY_RETENTION_MEDIUM,
            self::MEMORY_TYPE_PROCEDURAL => self::MEMORY_RETENTION_MEDIUM,
            default => self::MEMORY_RETENTION_SHORT,
        };
    }

    public function storeDecision(string $agentId, array $decision, array $outcome = null): array
    {
        Log::info("[AgentMemoryStore] Storing decision", [
            'store_id' => $this->storeId,
            'agent_id' => $agentId,
        ]);

        $record = [
            'decision_id' => uniqid('decision_', true),
            'agent_id' => $agentId,
            'decision' => $decision,
            'outcome' => $outcome,
            'made_at' => Carbon::now()->toDateTimeString(),
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        $this->decisionHistory[] = $record;
        $this->enforceLimits();
        $this->updatedAt = Carbon::now();

        return $record;
    }

    public function storeStrategicMemory(string $agentId, array $strategy, float $performance): array
    {
        Log::info("[AgentMemoryStore] Storing strategic memory", [
            'store_id' => $this->storeId,
            'agent_id' => $agentId,
        ]);

        $record = [
            'strategy_id' => uniqid('strategy_', true),
            'agent_id' => $agentId,
            'strategy' => $strategy,
            'performance' => $performance,
            'stored_at' => Carbon::now()->toDateTimeString(),
        ];

        $this->strategicMemory[] = $record;
        $this->updatedAt = Carbon::now();

        return $record;
    }

    public function retrieveExperiences(string $agentId = null, int $limit = 100): array
    {
        $experiences = $this->experiences;

        if ($agentId) {
            $experiences = array_filter($experiences, fn($e) => $e['agent_id'] === $agentId);
        }

        usort($experiences, fn($a, $b) => strtotime($b['stored_at']) <=> strtotime($a['stored_at']));

        return array_slice($experiences, 0, $limit);
    }

    public function retrieveDecisions(string $agentId = null, int $limit = 100): array
    {
        $decisions = $this->decisionHistory;

        if ($agentId) {
            $decisions = array_filter($decisions, fn($d) => $d['agent_id'] === $agentId);
        }

        usort($decisions, fn($a, $b) => strtotime($b['timestamp']) <=> strtotime($a['timestamp']));

        return array_slice($decisions, 0, $limit);
    }

    public function retrieveFailures(string $agentId = null, int $limit = 50): array
    {
        $failures = $this->failureMemory;

        if ($agentId) {
            $failures = array_filter($failures, fn($f) => $f['agent_id'] === $agentId);
        }

        usort($failures, fn($a, $b) => strtotime($b['stored_at']) <=> strtotime($a['stored_at']));

        return array_slice($failures, 0, $limit);
    }

    public function retrieveBestStrategies(string $agentId = null, int $limit = 10): array
    {
        $strategies = $this->strategicMemory;

        if ($agentId) {
            $strategies = array_filter($strategies, fn($s) => $s['agent_id'] === $agentId);
        }

        usort($strategies, fn($a, $b) => $b['performance'] <=> $a['performance']);

        return array_slice($strategies, 0, $limit);
    }

    protected function enforceLimits(): void
    {
        if (count($this->experiences) > $this->config['max_experiences']) {
            $this->experiences = array_slice($this->experiences, -$this->config['max_experiences']);
        }

        if (count($this->decisionHistory) > $this->config['max_decisions']) {
            $this->decisionHistory = array_slice($this->decisionHistory, -$this->config['max_decisions']);
        }

        if ($this->config['auto_forget_enabled']) {
            $this->autoForget();
        }
    }

    protected function autoForget(): void
    {
        $now = Carbon::now();
        $this->experiences = array_filter(
            $this->experiences,
            fn($e) => strtotime($e['retention_until']) > $now->timestamp || $e['importance'] > 0.7
        );
    }

    public function getExperienceIndex(): array
    {
        return [
            'total_experiences' => count($this->experiences),
            'total_decisions' => count($this->decisionHistory),
            'total_failures' => count($this->failureMemory),
            'total_strategies' => count($this->strategicMemory),
            'total_knowledge_nodes' => count($this->knowledgeGraph),
        ];
    }

    public function toArray(): array
    {
        return [
            'store_id' => $this->storeId,
            'config' => $this->config,
            'index' => $this->getExperienceIndex(),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $index = $this->getExperienceIndex();
        $text = "【Agent Memory Store】\n";
        $text .= "Store ID: {$this->storeId}\n";
        $text .= "Total Experiences: {$index['total_experiences']}\n";
        $text .= "Total Decisions: {$index['total_decisions']}\n";
        $text .= "Total Failures: {$index['total_failures']}\n";
        $text .= "Total Strategies: {$index['total_strategies']}\n";
        $text .= "Max Experiences: {$this->config['max_experiences']}\n";
        $text .= "Max Decisions: {$this->config['max_decisions']}\n";
        $text .= "Compression: " . ($this->config['compression_enabled'] ? '✅ Enabled' : '❌ Disabled') . "\n";
        $text .= "Auto-Forget: " . ($this->config['auto_forget_enabled'] ? '✅ Enabled' : '❌ Disabled') . "\n";
        $text .= "📚 Purpose: All Agents must have long-term memory\n";

        return $text;
    }
}
