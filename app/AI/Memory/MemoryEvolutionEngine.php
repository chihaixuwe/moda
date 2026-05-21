<?php

namespace App\AI\Memory;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class MemoryEvolutionEngine
{
    protected string $engineId;
    protected string $agentId;
    protected array $config;
    protected array $evolutionHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const EVOLUTION_TYPE_CONSOLIDATION = 'consolidation';
    public const EVOLUTION_TYPE_ABSTRACTION = 'abstraction';
    public const EVOLUTION_TYPE_PRUNING = 'pruning';
    public const EVOLUTION_TYPE_REINDEXING = 'reindexing';
    public const EVOLUTION_TYPE_PATTERN_EXTRACTION = 'pattern_extraction';

    public function __construct(string $agentId, array $config = [])
    {
        $this->engineId = uniqid('memory_evolution_', true);
        $this->agentId = $agentId;
        $this->config = array_merge([
            'consolidation_interval' => 3600,
            'abstraction_threshold' => 0.7,
            'pruning_threshold' => 0.1,
            'auto_evolution' => true,
        ], $config);
        $this->evolutionHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(string $agentId, array $config = []): self
    {
        return new self($agentId, $config);
    }

    public function getEngineId(): string
    {
        return $this->engineId;
    }

    public function getAgentId(): string
    {
        return $this->agentId;
    }

    public function evolveMemory(AgentMemory $memory, string $evolutionType = null): array
    {
        Log::info("[MemoryEvolutionEngine] Evolving memory", [
            'engine_id' => $this->engineId,
            'agent_id' => $this->agentId,
            'type' => $evolutionType ?? 'auto',
        ]);

        $type = $evolutionType ?? $this->selectEvolutionType($memory);
        $evolution = [
            'evolution_id' => uniqid('mem_evo_', true),
            'agent_id' => $this->agentId,
            'type' => $type,
            'started_at' => Carbon::now()->toDateTimeString(),
        ];

        $evolution['result'] = match ($type) {
            self::EVOLUTION_TYPE_CONSOLIDATION => $this->consolidateMemory($memory),
            self::EVOLUTION_TYPE_ABSTRACTION => $this->abstractKnowledge($memory),
            self::EVOLUTION_TYPE_PRUNING => $this->pruneMemory($memory),
            self::EVOLUTION_TYPE_REINDEXING => $this->reindexMemory($memory),
            self::EVOLUTION_TYPE_PATTERN_EXTRACTION => $this->extractPatterns($memory),
            default => $this->autoEvolve($memory),
        };

        $evolution['completed_at'] = Carbon::now()->toDateTimeString();
        $this->evolutionHistory[] = $evolution;
        $this->updatedAt = Carbon::now();

        return $evolution;
    }

    protected function selectEvolutionType(AgentMemory $memory): string
    {
        $stats = $memory->getMemoryStats();
        
        if ($stats['episodic_count'] > 5000) {
            return self::EVOLUTION_TYPE_PRUNING;
        }
        
        if ($stats['semantic_count'] > 2000) {
            return self::EVOLUTION_TYPE_CONSOLIDATION;
        }
        
        $types = [
            self::EVOLUTION_TYPE_PATTERN_EXTRACTION,
            self::EVOLUTION_TYPE_ABSTRACTION,
            self::EVOLUTION_TYPE_REINDEXING,
        ];
        
        return $types[array_rand($types)];
    }

    protected function autoEvolve(AgentMemory $memory): array
    {
        $results = [];
        
        $results[] = $this->consolidateMemory($memory);
        $results[] = $this->extractPatterns($memory);
        
        return [
            'auto_evolution' => true,
            'operations' => $results,
        ];
    }

    protected function consolidateMemory(AgentMemory $memory): array
    {
        $result = [
            'operation' => self::EVOLUTION_TYPE_CONSOLIDATION,
            'before' => $memory->getMemoryStats(),
        ];

        $episodic = $memory->getEpisodicMemory();
        $consolidated = [];

        foreach ($episodic as $episode) {
            if (isset($episode['success']) && $episode['success'] !== null) {
                $key = md5(json_encode([
                    'type' => $episode['type'],
                    'success' => $episode['success'],
                ]));
                
                if (!isset($consolidated[$key])) {
                    $consolidated[$key] = [
                        'count' => 0,
                        'total_profit' => 0,
                        'episodes' => [],
                    ];
                }
                
                $consolidated[$key]['count']++;
                $consolidated[$key]['total_profit'] += $episode['profit'] ?? 0;
                $consolidated[$key]['episodes'][] = $episode['memory_id'];
            }
        }

        foreach ($consolidated as $key => $data) {
            if ($data['count'] >= 3) {
                $memory->storeKnowledge("consolidated_{$key}", [
                    'pattern' => $key,
                    'count' => $data['count'],
                    'avg_profit' => $data['total_profit'] / $data['count'],
                    'episodes' => $data['episodes'],
                ], 'pattern', 0.85);
            }
        }

        $result['after'] = $memory->getMemoryStats();
        $result['patterns_consolidated'] = count($consolidated);

        return $result;
    }

    protected function abstractKnowledge(AgentMemory $memory): array
    {
        $result = [
            'operation' => self::EVOLUTION_TYPE_ABSTRACTION,
            'before' => $memory->getMemoryStats(),
        ];

        $semantic = $memory->getSemanticMemory();
        $abstracted = 0;

        foreach ($semantic as $knowledge) {
            if ($knowledge['confidence'] >= $this->config['abstraction_threshold']) {
                $abstract = $this->createAbstraction($knowledge);
                $memory->storeKnowledge(
                    "abstract_{$knowledge['knowledge_id']}",
                    $abstract,
                    'abstraction',
                    $knowledge['confidence'] * 0.95
                );
                $abstracted++;
            }
        }

        $result['after'] = $memory->getMemoryStats();
        $result['knowledge_abstracted'] = $abstracted;

        return $result;
    }

    protected function createAbstraction(array $knowledge): array
    {
        return [
            'original_id' => $knowledge['knowledge_id'],
            'category' => $knowledge['category'],
            'abstracted_data' => $this->extractKeyFeatures($knowledge['data']),
            'confidence' => $knowledge['confidence'],
        ];
    }

    protected function extractKeyFeatures(array $data): array
    {
        $features = [];
        
        foreach (['profit', 'risk', 'stability', 'importance', 'performance'] as $key) {
            if (isset($data[$key])) {
                $features[$key] = $data[$key];
            }
        }

        return $features;
    }

    protected function pruneMemory(AgentMemory $memory): array
    {
        $result = [
            'operation' => self::EVOLUTION_TYPE_PRUNING,
            'before' => $memory->getMemoryStats(),
        ];

        $prunedCount = 0;
        $episodic = $memory->getEpisodicMemory();

        foreach ($episodic as $index => $episode) {
            if (isset($episode['priority']) && $episode['priority'] < $this->config['pruning_threshold']) {
                $prunedCount++;
            }
        }

        $result['after'] = $memory->getMemoryStats();
        $result['pruned_candidates'] = $prunedCount;

        return $result;
    }

    protected function reindexMemory(AgentMemory $memory): array
    {
        $result = [
            'operation' => self::EVOLUTION_TYPE_REINDEXING,
            'before' => $memory->getMemoryStats(),
        ];

        $result['after'] = $memory->getMemoryStats();
        $result['reindexed'] = true;

        return $result;
    }

    protected function extractPatterns(AgentMemory $memory): array
    {
        $result = [
            'operation' => self::EVOLUTION_TYPE_PATTERN_EXTRACTION,
            'before' => $memory->getMemoryStats(),
        ];

        $patterns = [];
        $episodic = $memory->getEpisodicMemory();

        $successPatterns = $this->detectSuccessPatterns($episodic);
        $failurePatterns = $this->detectFailurePatterns($episodic);

        $patterns['success'] = $successPatterns;
        $patterns['failure'] = $failurePatterns;

        foreach ($successPatterns as $pattern) {
            $memory->storeKnowledge(
                "pattern_success_" . md5(json_encode($pattern)),
                $pattern,
                'success_pattern',
                0.8
            );
        }

        foreach ($failurePatterns as $pattern) {
            $memory->storeKnowledge(
                "pattern_failure_" . md5(json_encode($pattern)),
                $pattern,
                'failure_pattern',
                0.85
            );
        }

        $result['after'] = $memory->getMemoryStats();
        $result['patterns_extracted'] = count($successPatterns) + count($failurePatterns);
        $result['patterns'] = $patterns;

        return $result;
    }

    protected function detectSuccessPatterns(array $episodes): array
    {
        $patterns = [];
        $successEpisodes = array_filter($episodes, fn($e) => isset($e['success']) && $e['success']);

        if (count($successEpisodes) >= 3) {
            $patterns[] = [
                'type' => 'high_profit',
                'frequency' => count($successEpisodes),
                'avg_profit' => array_sum(array_column($successEpisodes, 'profit')) / count($successEpisodes),
            ];
        }

        return $patterns;
    }

    protected function detectFailurePatterns(array $episodes): array
    {
        $patterns = [];
        $failureEpisodes = array_filter($episodes, fn($e) => isset($e['success']) && !$e['success']);

        if (count($failureEpisodes) >= 3) {
            $patterns[] = [
                'type' => 'high_risk',
                'frequency' => count($failureEpisodes),
                'avg_loss' => array_sum(array_column($failureEpisodes, 'profit')) / count($failureEpisodes),
            ];
        }

        return $patterns;
    }

    public function getEvolutionHistory(): array
    {
        return $this->evolutionHistory;
    }

    public function toArray(): array
    {
        return [
            'engine_id' => $this->engineId,
            'agent_id' => $this->agentId,
            'config' => $this->config,
            'evolution_count' => count($this->evolutionHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Memory Evolution Engine】\n";
        $text .= "Engine ID: {$this->engineId}\n";
        $text .= "Agent ID: {$this->agentId}\n";
        $text .= "Evolution Count: " . count($this->evolutionHistory) . "\n";
        $text .= "Auto-Evolution: " . ($this->config['auto_evolution'] ? '✅ Enabled' : '❌ Disabled') . "\n";
        $text .= "🎯 Purpose: Memory evolves over time - consolidation, abstraction, pruning, pattern extraction\n";

        return $text;
    }
}
