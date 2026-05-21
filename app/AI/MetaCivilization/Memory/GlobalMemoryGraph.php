<?php

namespace App\AI\MetaCivilization\Memory;

use Carbon\Carbon;

class GlobalMemoryGraph
{
    protected string $graphId;
    protected array $nodes;
    protected array $edges;
    protected array $tags;
    protected array $metadata;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->graphId = uniqid('global_memory_graph_', true);
        $this->nodes = [];
        $this->edges = [];
        $this->tags = [];
        $this->metadata = $config;
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getGraphId(): string
    {
        return $this->graphId;
    }

    public function addNode(string $nodeId, array $data, array $tags = []): array
    {
        $node = [
            'node_id' => $nodeId,
            'data' => $data,
            'tags' => $tags,
            'created_at' => Carbon::now()->toDateTimeString(),
            'updated_at' => Carbon::now()->toDateTimeString(),
        ];

        $this->nodes[$nodeId] = $node;
        foreach ($tags as $tag) {
            $this->tags[$tag][] = $nodeId;
        }
        $this->updatedAt = Carbon::now();

        return $node;
    }

    public function linkNodes(string $parentId, string $childId, string $relation = 'related'): array
    {
        $edgeId = uniqid('edge_', true);
        $edge = [
            'edge_id' => $edgeId,
            'parent_id' => $parentId,
            'child_id' => $childId,
            'relation' => $relation,
            'created_at' => Carbon::now()->toDateTimeString(),
        ];

        $this->edges[$edgeId] = $edge;
        $this->updatedAt = Carbon::now();

        return $edge;
    }

    public function queryByTag(string $tag): array
    {
        $nodeIds = $this->tags[$tag] ?? [];

        return array_map(fn($id) => $this->nodes[$id] ?? [], $nodeIds);
    }

    public function getNode(string $nodeId): ?array
    {
        return $this->nodes[$nodeId] ?? null;
    }

    public function ingestData(array $entries): array
    {
        $results = [];
        foreach ($entries as $entry) {
            $nodeId = $entry['node_id'] ?? uniqid('node_', true);
            $results[] = $this->addNode($nodeId, $entry['data'] ?? [], $entry['tags'] ?? []);
        }

        return $results;
    }

    public function summarize(): array
    {
        return [
            'graph_id' => $this->graphId,
            'node_count' => count($this->nodes),
            'edge_count' => count($this->edges),
            'tag_count' => count($this->tags),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toArray(): array
    {
        return [
            'graph_id' => $this->graphId,
            'nodes' => $this->nodes,
            'edges' => $this->edges,
            'tags' => array_keys($this->tags),
            'metadata' => $this->metadata,
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $summary = $this->summarize();
        $text = "【Global Memory Graph】\n";
        $text .= "Graph ID: {$this->graphId}\n";
        $text .= "Nodes: {$summary['node_count']}\n";
        $text .= "Edges: {$summary['edge_count']}\n";
        $text .= "Tags: " . implode(', ', array_keys($this->tags)) . "\n";
        $text .= "🌐 Purpose: 全球文明记忆 - 全局语义图谱，用于长期记忆、策略压缩与跨文明抽象\n";

        return $text;
    }
}
