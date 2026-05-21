<?php

namespace App\AI\MetaCivilization\Kernel;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class MetaCivilizationBus
{
    protected string $busId;
    protected array $events;
    protected array $nodes;
    protected array $edges;
    protected array $history;
    protected array $config;

    public function __construct(array $config = [])
    {
        $this->busId = uniqid('meta_civilization_bus_', true);
        $this->config = array_merge([
            'max_event_history' => 200,
            'prune_inactive_edges' => true,
        ], $config);
        $this->events = [];
        $this->nodes = [];
        $this->edges = [];
        $this->history = [];
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function publish(string $topic, array $payload = [], array $metadata = []): array
    {
        $event = [
            'event_id' => uniqid('meta_event_', true),
            'topic' => $topic,
            'payload' => $payload,
            'metadata' => $metadata,
            'source' => $metadata['source'] ?? null,
            'target' => $metadata['target'] ?? null,
            'published_at' => Carbon::now()->toDateTimeString(),
        ];

        Log::info('[MetaCivilizationBus] Publishing event', [
            'bus_id' => $this->busId,
            'event_id' => $event['event_id'],
            'topic' => $topic,
        ]);

        $this->events[] = $event;
        $this->recordNode($event['event_id'], $topic, $payload, $metadata);

        if ($event['source'] && $event['target']) {
            $this->recordEdge($event['source'], $event['target'], $topic);
        }

        $this->history[] = $event;
        $this->pruneHistory();

        return $event;
    }

    public function recordNode(string $nodeId, string $label, array $payload = [], array $metadata = []): self
    {
        $this->nodes[$nodeId] = [
            'node_id' => $nodeId,
            'label' => $label,
            'payload' => $payload,
            'metadata' => $metadata,
            'created_at' => Carbon::now()->toDateTimeString(),
        ];

        return $this;
    }

    public function recordEdge(string $fromNode, string $toNode, string $relation): self
    {
        $edgeId = uniqid('meta_edge_', true);
        $this->edges[$edgeId] = [
            'edge_id' => $edgeId,
            'from' => $fromNode,
            'to' => $toNode,
            'relation' => $relation,
            'created_at' => Carbon::now()->toDateTimeString(),
        ];

        return $this;
    }

    public function getEventHistory(): array
    {
        return $this->history;
    }

    public function getNodes(): array
    {
        return array_values($this->nodes);
    }

    public function getEdges(): array
    {
        return array_values($this->edges);
    }

    public function getGraph(): array
    {
        return [
            'bus_id' => $this->busId,
            'nodes' => $this->getNodes(),
            'edges' => $this->getEdges(),
            'node_count' => count($this->nodes),
            'edge_count' => count($this->edges),
            'event_count' => count($this->history),
        ];
    }

    public function toArray(): array
    {
        return [
            'bus_id' => $this->busId,
            'event_count' => count($this->history),
            'node_count' => count($this->nodes),
            'edge_count' => count($this->edges),
            'history' => $this->history,
        ];
    }

    public function toText(): string
    {
        $text = "【Meta Civilization Bus】\n";
        $text .= "Bus ID: {$this->busId}\n";
        $text .= "Events Published: " . count($this->history) . "\n";
        $text .= "Nodes: " . count($this->nodes) . "\n";
        $text .= "Edges: " . count($this->edges) . "\n";
        $text .= "Purpose: 统一元文明事件总线，建立现实、治理、演化与执行之间的可追踪事件图谱。\n";

        return $text;
    }

    protected function pruneHistory(): void
    {
        if (count($this->history) <= $this->config['max_event_history']) {
            return;
        }

        $this->history = array_slice($this->history, -$this->config['max_event_history']);
    }
}
