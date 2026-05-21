<?php

namespace App\AI\Browser;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class FlowGraphBuilder
{
    protected string $graphId;
    protected array $nodes;
    protected array $edges;
    protected array $metadata;

    public function __construct()
    {
        $this->graphId = uniqid('flow_graph_', true);
        $this->nodes = [];
        $this->edges = [];
        $this->metadata = [];
    }

    public static function make(): self
    {
        return new self();
    }

    public function getGraphId(): string
    {
        return $this->graphId;
    }

    public function getNodes(): array
    {
        return $this->nodes;
    }

    public function getEdges(): array
    {
        return $this->edges;
    }

    public function getMetadata(): array
    {
        return $this->metadata;
    }

    public function setMetadata(array $metadata): self
    {
        $this->metadata = $metadata;
        return $this;
    }

    public function addMetadata(string $key, mixed $value): self
    {
        $this->metadata[$key] = $value;
        return $this;
    }

    public function build(Collection $commands): array
    {
        $this->graphId = uniqid('flow_graph_', true);
        $this->nodes = [];
        $this->edges = [];

        Log::info("[FlowGraphBuilder] Building flow graph", [
            'graph_id' => $this->graphId,
            'command_count' => $commands->count(),
        ]);

        foreach ($commands as $index => $command) {
            $nodeId = "node_{$index}";
            $prevNodeId = $index > 0 ? "node_" . ($index - 1) : null;

            $this->nodes[$nodeId] = [
                'id' => $nodeId,
                'index' => $index,
                'command' => $command->toArray(),
                'command_type' => $command->getType(),
                'status' => 'pending',
                'created_at' => Carbon::now()->toDateTimeString(),
            ];

            if ($prevNodeId) {
                $this->edges[] = [
                    'from' => $prevNodeId,
                    'to' => $nodeId,
                    'type' => 'sequential',
                    'created_at' => Carbon::now()->toDateTimeString(),
                ];
            }
        }

        $this->metadata['command_count'] = $commands->count();
        $this->metadata['node_count'] = count($this->nodes);
        $this->metadata['edge_count'] = count($this->edges);
        $this->metadata['built_at'] = Carbon::now()->toDateTimeString();

        Log::info("[FlowGraphBuilder] Flow graph built", [
            'graph_id' => $this->graphId,
            'node_count' => count($this->nodes),
            'edge_count' => count($this->edges),
        ]);

        return [
            'graph_id' => $this->graphId,
            'nodes' => $this->nodes,
            'edges' => $this->edges,
            'metadata' => $this->metadata,
        ];
    }

    public function markNodeCompleted(string $nodeId): array
    {
        if (!isset($this->nodes[$nodeId])) {
            throw new \Exception("Node not found: {$nodeId}");
        }

        $this->nodes[$nodeId]['status'] = 'completed';
        $this->nodes[$nodeId]['completed_at'] = Carbon::now()->toDateTimeString();

        Log::info("[FlowGraphBuilder] Node marked completed", [
            'node_id' => $nodeId,
        ]);

        return $this->nodes[$nodeId];
    }

    public function markNodeFailed(string $nodeId, string $error): array
    {
        if (!isset($this->nodes[$nodeId])) {
            throw new \Exception("Node not found: {$nodeId}");
        }

        $this->nodes[$nodeId]['status'] = 'failed';
        $this->nodes[$nodeId]['error'] = $error;
        $this->nodes[$nodeId]['failed_at'] = Carbon::now()->toDateTimeString();

        Log::info("[FlowGraphBuilder] Node marked failed", [
            'node_id' => $nodeId,
            'error' => $error,
        ]);

        return $this->nodes[$nodeId];
    }

    public function getNextPendingNode(): ?array
    {
        foreach ($this->nodes as $nodeId => $node) {
            if (($node['status'] ?? 'pending') === 'pending') {
                return $node;
            }
        }

        return null;
    }

    public function getCompletedNodes(): array
    {
        return array_filter($this->nodes, fn($n) => ($n['status'] ?? 'pending') === 'completed');
    }

    public function getFailedNodes(): array
    {
        return array_filter($this->nodes, fn($n) => ($n['status'] ?? 'pending') === 'failed');
    }

    public function isComplete(): bool
    {
        return empty($this->getNextPendingNode()) && empty($this->getFailedNodes());
    }

    public function hasFailed(): bool
    {
        return !empty($this->getFailedNodes());
    }

    public function getProgress(): float
    {
        $total = count($this->nodes);
        if ($total === 0) {
            return 0;
        }

        $completed = count($this->getCompletedNodes());
        return round(($completed / $total) * 100, 1);
    }

    public function toArray(): array
    {
        return [
            'graph_id' => $this->graphId,
            'nodes' => $this->nodes,
            'edges' => $this->edges,
            'metadata' => $this->metadata,
            'progress' => $this->getProgress(),
            'is_complete' => $this->isComplete(),
            'has_failed' => $this->hasFailed(),
        ];
    }

    public function toText(): string
    {
        $text = "【Flow Graph Builder】\n";
        $text .= "Graph ID: {$this->graphId}\n";
        $text .= "节点数: " . count($this->nodes) . "\n";
        $text .= "边数: " . count($this->edges) . "\n";
        $text .= "进度: {$this->getProgress()}%\n";
        $text .= "已完成: " . count($this->getCompletedNodes()) . "\n";
        $text .= "失败: " . count($this->getFailedNodes()) . "\n";

        if (count($this->nodes) > 0) {
            $text .= "\n节点列表:\n";
            foreach ($this->nodes as $nodeId => $node) {
                $index = $node['index'] ?? '?';
                $type = $node['command_type'] ?? 'unknown';
                $status = $node['status'] ?? 'pending';
                $statusIcon = $status === 'completed' ? '✅' : ($status === 'failed' ? '❌' : '⏳');
                $text .= "  {$statusIcon} [{$index}] {$type} ({$nodeId})\n";
            }
        }

        return $text;
    }
}
