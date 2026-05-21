<?php

namespace App\AI\MetaCivilization\Memory;

use Carbon\Carbon;

class CivilizationMemoryGraph extends GlobalMemoryGraph
{
    protected array $civilizationMetrics;

    public function __construct(array $config = [])
    {
        parent::__construct($config);
        $this->civilizationMetrics = [
            'cultural_coherence' => 0.88,
            'economic_stability' => 0.85,
            'resource_resilience' => 0.82,
            'technological_flux' => 0.70,
            'memory_integrity' => 0.90,
        ];
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function ingestCivilizationMemory(array $entry): array
    {
        $nodeId = $entry['node_id'] ?? uniqid('civilization_node_', true);
        $tags = array_merge($entry['tags'] ?? [], ['civilization', 'memory']);
        return $this->addNode($nodeId, $entry['data'] ?? [], $tags);
    }

    public function queryCivilizationMemory(string $topic): array
    {
        return $this->queryByTag($topic);
    }

    public function projectLongTermTrends(): array
    {
        return [
            'culture' => round($this->civilizationMetrics['cultural_coherence'] * 100, 1) . '%',
            'economy' => round($this->civilizationMetrics['economic_stability'] * 100, 1) . '%',
            'resources' => round($this->civilizationMetrics['resource_resilience'] * 100, 1) . '%',
            'technology' => round($this->civilizationMetrics['technological_flux'] * 100, 1) . '%',
            'memory_integrity' => round($this->civilizationMetrics['memory_integrity'] * 100, 1) . '%',
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $base = parent::toText();
        $base .= "\n【Civilization Memory Graph】\n";
        $base .= "Cultural Coherence: " . round($this->civilizationMetrics['cultural_coherence'] * 100, 1) . "%\n";
        $base .= "Economic Stability: " . round($this->civilizationMetrics['economic_stability'] * 100, 1) . "%\n";
        $base .= "Resource Resilience: " . round($this->civilizationMetrics['resource_resilience'] * 100, 1) . "%\n";
        $base .= "Technology Flux: " . round($this->civilizationMetrics['technological_flux'] * 100, 1) . "%\n";
        $base .= "Memory Integrity: " . round($this->civilizationMetrics['memory_integrity'] * 100, 1) . "%\n";
        $base .= "🌌 Purpose: 长周期文明记忆图谱 - 保存、检索与投影宇宙级演化历史\n";

        return $base;
    }
}
