<?php

namespace App\AI\MetaCivilization\SelfRewrite;

use Illuminate\Support\Facades\Log;

class RecursiveOptimizationGraph
{
    protected string $graphId;
    protected array $nodes;
    protected array $edges;
    protected array $config;

    public function __construct(array $config = [])
    {
        $this->graphId = uniqid('recursive_optimization_', true);
        $this->config = array_merge([
            'max_depth' => 10,
        ], $config);
        $this->nodes = [];
        $this->edges = [];
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function addNode(string $nodeId, array $metadata = []): void
    {
        $this->nodes[$nodeId] = array_merge(['node_id' => $nodeId], $metadata);
        Log::info('[RecursiveOptimizationGraph] Node added', ['node_id' => $nodeId]);
    }

    public function addEdge(string $source, string $target, array $metadata = []): void
    {
        $edgeId = uniqid('edge_', true);
        $this->edges[$edgeId] = array_merge(['edge_id' => $edgeId, 'source' => $source, 'target' => $target], $metadata);
        Log::info('[RecursiveOptimizationGraph] Edge added', ['edge_id' => $edgeId]);
    }

    public function getGraph(): array
    {
        return [
            'nodes' => array_values($this->nodes),
            'edges' => array_values($this->edges),
        ];
    }
}
